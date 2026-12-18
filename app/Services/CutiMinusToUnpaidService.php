<?php

namespace App\Services;

use App\Models\Cuti;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Saldo cuti minus → ubah cuti yang memotong saldo jadi Unpaid Leave (seperti HR dulu manual),
 * bukan menambah Balance HR. Hanya cuti disetujui yang memotong saldo pada periode yang sama,
 * dimulai dari tanggal paling akhir, secukupnya sampai sisa = 0.
 */
class CutiMinusToUnpaidService
{
    public const UNPAID_FULL_ID = 11;
    public const UNPAID_HALF_ID = 21;

    /**
     * Minus (positif) per karyawan untuk periode tertentu dari saldo_cutis_view.
     *
     * @return array<int, float> [karyawan_id => minus]
     */
    public function minusMap(int $periodeId, ?array $karyawanIds = null): array
    {
        return DB::table('saldo_cutis_view')
            ->where('periode_cuti_id', $periodeId)
            ->where('sisa_cuti', '<', 0)
            ->when($karyawanIds, fn ($q) => $q->whereIn('karyawan_id', $karyawanIds))
            ->pluck('sisa_cuti', 'karyawan_id')
            ->map(fn ($s) => round(abs((float) $s), 2))
            ->all();
    }

    /**
     * Rencana perubahan untuk satu karyawan (tanpa menyimpan).
     *
     * @return array{minus: float, target: float, converted: float, changes: list<array>}
     */
    public function plan(int $karyawanId, int $periodeId, float $minus): array
    {
        $rows = PengajuanCuti::with('cuti:id,kategori_cuti,is_half_day,status_saldo')
            ->where('karyawan_id', $karyawanId)
            ->where('periodecuti_id', $periodeId)
            ->where('status', 'approved')
            ->whereHas('cuti', fn ($q) => $q->where('status_saldo', 1))
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->get();

        $items = $rows->map(fn ($r) => [
            'id' => (int) $r->id,
            'start' => Carbon::parse($r->start_date)->toDateString(),
            'end' => Carbon::parse($r->end_date)->toDateString(),
            'half' => (int) ($r->cuti->is_half_day ?? 0) === 1,
            'kategori' => $r->cuti->kategori_cuti ?? 'Cuti',
        ])->all();

        return self::planRows($items, $minus);
    }

    /**
     * Inti perhitungan (tanpa DB, mudah dites). $items urut dari tanggal paling akhir.
     * Granularitas 0,5 hari; minus dibulatkan ke atas ke kelipatan 0,5.
     *
     * Setiap perubahan: ['id', 'kategori', 'unpaid_from', 'unpaid_to', 'unpaid_days', 'split_half_date' (opsional)].
     * - unpaid_from..unpaid_to: tanggal yang seluruhnya jadi Unpaid Leave (penuh / ½ sesuai jenis asal).
     * - split_half_date: satu tanggal cuti penuh yang dipecah ½ tetap cuti + ½ Unpaid Leave.
     */
    public static function planRows(array $items, float $minus): array
    {
        $target = ceil(round($minus, 2) * 2) / 2;
        $remaining = $target;
        $changes = [];

        foreach ($items as $it) {
            if ($remaining <= 0) {
                break;
            }
            $perDay = $it['half'] ? 0.5 : 1.0;
            $days = Carbon::parse($it['start'])->diffInDays(Carbon::parse($it['end'])) + 1;

            if ($days * $perDay <= $remaining) {
                $changes[] = [
                    'id' => $it['id'], 'kategori' => $it['kategori'], 'half' => $it['half'],
                    'unpaid_from' => $it['start'], 'unpaid_to' => $it['end'],
                    'unpaid_days' => $days * $perDay, 'split_half_date' => null,
                ];
                $remaining = round($remaining - $days * $perDay, 2);
                continue;
            }

            // Sebagian: ambil hari-hari terakhir.
            $fullDays = (int) floor($remaining / $perDay);
            $leftover = round($remaining - $fullDays * $perDay, 2); // 0 atau 0.5 (hanya pada cuti penuh)
            $end = Carbon::parse($it['end']);
            $change = [
                'id' => $it['id'], 'kategori' => $it['kategori'], 'half' => $it['half'],
                'unpaid_from' => null, 'unpaid_to' => null, 'unpaid_days' => 0.0, 'split_half_date' => null,
            ];
            if ($fullDays > 0) {
                $change['unpaid_from'] = $end->copy()->subDays($fullDays - 1)->toDateString();
                $change['unpaid_to'] = $end->toDateString();
                $change['unpaid_days'] = $fullDays * $perDay;
            }
            if ($leftover > 0 && !$it['half']) {
                $change['split_half_date'] = $end->copy()->subDays($fullDays)->toDateString();
                $change['unpaid_days'] += 0.5;
            }
            $changes[] = $change;
            $remaining = round($remaining - $change['unpaid_days'], 2);
            break;
        }

        return [
            'minus' => round($minus, 2),
            'target' => $target,
            'converted' => round($target - max(0, $remaining), 2),
            'changes' => $changes,
        ];
    }

    /**
     * Jalankan untuk satu karyawan. Mengembalikan rencana yang diterapkan.
     */
    public function apply(int $karyawanId, int $periodeId, float $minus, ?int $actorId = null, bool $notify = true, ?string $keterangan = null): array
    {
        $plan = DB::transaction(function () use ($karyawanId, $periodeId, $minus, $actorId, $keterangan) {
            $plan = $this->plan($karyawanId, $periodeId, $minus);
            $halfSaldo = Cuti::where('is_half_day', 1)->where('status_saldo', 1)->orderBy('id')->first();
            $stamp = Carbon::now('Asia/Jakarta');
            $note = 'Diubah jadi Unpaid Leave oleh HR (saldo cuti minus) · ' . $stamp->translatedFormat('j M Y')
                . ($keterangan ? ' · ' . $keterangan : '');

            PengajuanCuti::withoutEvents(function () use ($plan, $halfSaldo, $stamp, $note, $actorId) {
                foreach ($plan['changes'] as $ch) {
                    $this->applyChange($ch, $halfSaldo, $stamp, $note, $actorId);
                }
            });

            return $plan;
        });

        if ($notify && $plan['changes']) {
            $this->notifyEmployee($karyawanId, $plan);
        }

        return $plan;
    }

    private function applyChange(array $ch, ?Cuti $halfSaldo, Carbon $stamp, string $note, ?int $actorId): void
    {
        $row = PengajuanCuti::with('cuti:id,is_half_day')->find($ch['id']);
        if (!$row) {
            return;
        }
        $base = collect($row->getAttributes())->except(['id', 'created_at', 'updated_at'])->all();
        $base['referensi_id'] = $row->referensi_id ?: $row->id;
        $start = Carbon::parse($row->start_date)->toDateString();
        $end = Carbon::parse($row->end_date)->toDateString();
        $tahun = $this->periodeYear($row);
        $unpaidId = $ch['half'] ? self::UNPAID_HALF_ID : self::UNPAID_FULL_ID;
        $mark = [
            'unpaid_from_cuti_id' => $row->cuti_id,
            'unpaid_converted_at' => $stamp,
            'note_approval' => trim(($row->note_approval ? $row->note_approval . ' | ' : '') . $note),
            'cuti_dipakai' => null,
            'updated_by_id' => $actorId,
        ];

        // Seluruh baris jadi Unpaid Leave
        if ($ch['unpaid_from'] === $start && $ch['unpaid_to'] === $end && !$ch['split_half_date']) {
            $row->update(array_merge($mark, ['cuti_id' => $unpaidId]));
            return;
        }

        // Pecah: [start .. keepEnd] tetap cuti, [split] ½+½, [unpaid_from .. unpaid_to] Unpaid Leave
        $firstUnpaid = $ch['split_half_date'] ?: $ch['unpaid_from'];
        $keepEnd = Carbon::parse($firstUnpaid)->subDay()->toDateString();
        $perDay = $ch['half'] ? 0.5 : 1.0;

        if ($keepEnd >= $start) {
            $keepDays = (Carbon::parse($start)->diffInDays(Carbon::parse($keepEnd)) + 1) * $perDay;
            $row->update([
                'end_date' => $keepEnd,
                'cuti_dipakai' => $this->fmt($keepDays) . ' hari dari periode ' . $tahun,
                'referensi_id' => $base['referensi_id'],
            ]);
        } else {
            $row->delete();
        }

        if ($ch['split_half_date']) {
            PengajuanCuti::create(array_merge($base, [
                'cuti_id' => $halfSaldo?->id ?? $row->cuti_id,
                'start_date' => $ch['split_half_date'],
                'end_date' => $ch['split_half_date'],
                'cuti_dipakai' => '0.5 hari dari periode ' . $tahun,
            ]));
            PengajuanCuti::create(array_merge($base, $mark, [
                'cuti_id' => self::UNPAID_HALF_ID,
                'start_date' => $ch['split_half_date'],
                'end_date' => $ch['split_half_date'],
            ]));
        }

        if ($ch['unpaid_from']) {
            PengajuanCuti::create(array_merge($base, $mark, [
                'cuti_id' => $unpaidId,
                'start_date' => $ch['unpaid_from'],
                'end_date' => $ch['unpaid_to'],
            ]));
        }
    }

    private function periodeYear(PengajuanCuti $row): string
    {
        if (preg_match('/periode (.+)$/', (string) $row->cuti_dipakai, $m)) {
            return $m[1];
        }

        return (string) (DB::table('periode_cutis')->where('id', $row->periodecuti_id)->value('periode_tahun') ?? '');
    }

    private function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }

    private function notifyEmployee(int $karyawanId, array $plan): void
    {
        try {
            $user = User::where('karyawan_id', $karyawanId)->first();
            if (!$user) {
                return;
            }
            $dates = collect($plan['changes'])->map(function ($c) {
                $parts = [];
                if ($c['split_half_date']) {
                    $parts[] = Carbon::parse($c['split_half_date'])->translatedFormat('j M') . ' (½ hari)';
                }
                if ($c['unpaid_from']) {
                    $parts[] = $c['unpaid_from'] === $c['unpaid_to']
                        ? Carbon::parse($c['unpaid_from'])->translatedFormat('j M Y')
                        : Carbon::parse($c['unpaid_from'])->translatedFormat('j M') . '–' . Carbon::parse($c['unpaid_to'])->translatedFormat('j M Y');
                }
                return implode(', ', $parts);
            })->filter()->implode('; ');

            $user->notify(new HaadhirAppNotification(
                'Cuti diubah jadi Unpaid Leave',
                'Saldo cuti kamu minus ' . $this->fmt($plan['converted']) . " hari, jadi cuti {$dates} diubah HR menjadi Unpaid Leave. Saldo cuti kembali 0.",
                'leave_unpaid',
                ['karyawan_id' => $karyawanId]
            ));
        } catch (\Throwable $e) {
            Log::warning('Notifikasi unpaid leave gagal: ' . $e->getMessage());
        }
    }
}

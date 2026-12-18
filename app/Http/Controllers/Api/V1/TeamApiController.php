<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PeriodeCutiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan tim untuk atasan di app mobile (setara menu "Report Tim" di sidebar web):
 * cuti, sakit, WFH, luar kantor, izin pulang cepat, dan saldo cuti bawahan.
 */
class TeamApiController extends Controller
{
    private const TZ = 'Asia/Jakarta';
    private const TYPES = ['leave', 'sick', 'wfh', 'outside_zone', 'early_leave'];

    public function __construct(private readonly PeriodeCutiService $periodeCutiService)
    {
    }

    /**
     * GET /api/v1/mobile/team/reports?type=leave&month=2026-12
     */
    public function reports(Request $request)
    {
        $request->validate([
            'type' => ['required', 'in:' . implode(',', self::TYPES)],
            'month' => ['nullable', 'date_format:Y-m'],
            'status' => ['nullable', 'in:pending,approved,rejected,all'],
        ]);

        $ids = $this->subordinateIds($request->user());
        if ($ids === null) {
            return $this->forbidden();
        }

        $month = Carbon::createFromFormat('Y-m', $request->query('month', Carbon::now(self::TZ)->format('Y-m')), self::TZ);
        $from = $month->copy()->startOfMonth()->toDateString();
        $to = $month->copy()->endOfMonth()->toDateString();
        $status = (string) $request->query('status', 'all');

        $items = match ($request->query('type')) {
            'leave' => $this->leaveRows($ids, $from, $to, $status),
            'sick' => $this->rangeRows('pengajuan_sakits', $ids, $from, $to, $status, 'rejected', fn ($r) => [
                'note' => $r->catatan_approval ?? null,
                'document_received_at' => $r->tanggal_terima_fisik ?? null,
                'total_hari' => count(\App\Models\PengajuanSakit::datesOf($r->tanggal_efektif ?? null, $r->start_date, $r->end_date)),
            ]),
            'outside_zone' => $this->rangeRows('outside_zones', $ids, $from, $to, $status, 'reject', fn ($r) => [
                'note' => $r->alasan ?? null,
            ]),
            'early_leave' => $this->dayRows('izin_pulang_cepats', $ids, $from, $to, $status, true),
            'wfh' => $this->dayRows('pengajuan_work_from_homes', $ids, $from, $to, 'all', false),
        };

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'type' => $request->query('type'),
                'month' => $month->format('Y-m'),
                'items' => $items->values(),
            ],
        ]);
    }

    /**
     * GET /api/v1/mobile/team/leave-balances
     * Januari–Juni: tahun lalu (rollover) + periode berjalan. Juli–Desember: periode berjalan saja.
     */
    public function leaveBalances(Request $request)
    {
        $ids = $this->subordinateIds($request->user());
        if ($ids === null) {
            return $this->forbidden();
        }

        $now = Carbon::now(self::TZ);
        $aktif = $this->periodeCutiService->getActivePeriod($now);
        // Rollover masih berlaku menurut expired_cuti_end (bisa diperpanjang HR lewat 30 Juni).
        $rollover = $this->periodeCutiService->getRolloverPeriod($now);

        $periodIds = collect([$aktif?->id, $rollover?->id])->filter()->values()->all();
        $saldo = empty($periodIds) || $ids->isEmpty()
            ? collect()
            : DB::table('saldo_cutis_view')
                ->whereIn('periode_cuti_id', $periodIds)
                ->whereIn('karyawan_id', $ids)
                ->get(['karyawan_id', 'periode_cuti_id', 'sisa_cuti'])
                ->groupBy('karyawan_id');

        $names = DB::table('karyawans')->whereIn('id', $ids)->orderBy('nama_lengkap')->get(['id', 'nik', 'nama_lengkap']);

        $items = $names->map(function ($k) use ($saldo, $aktif, $rollover) {
            $rows = collect($saldo->get($k->id, []))->keyBy('periode_cuti_id');
            $sisaAktif = $aktif && $rows->has($aktif->id) ? (float) $rows[$aktif->id]->sisa_cuti : 0.0;
            $sisaRollover = $rollover && $rows->has($rollover->id) ? (float) $rows[$rollover->id]->sisa_cuti : null;

            return [
                'karyawan' => ['id' => $k->id, 'nik' => $k->nik, 'nama_lengkap' => $k->nama_lengkap],
                'rollover' => $sisaRollover,
                'active' => $sisaAktif,
                // Sama dengan web: minus tahun lalu tidak mengurangi total
                'total' => round(max(0.0, (float) ($sisaRollover ?? 0)) + $sisaAktif, 2),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'active_period' => $aktif?->periode_tahun,
                'rollover_period' => $rollover?->periode_tahun,
                'rollover_expires_at' => $rollover?->expired_cuti_end,
                'items' => $items->values(),
            ],
        ]);
    }

    private function leaveRows(Collection $ids, string $from, string $to, string $status): Collection
    {
        $q = DB::table('pengajuan_cutis as pc')
            ->join('karyawans as k', 'k.id', '=', 'pc.karyawan_id')
            ->leftJoin('cutis as c', 'c.id', '=', 'pc.cuti_id')
            ->whereIn('pc.karyawan_id', $ids)
            ->where('pc.start_date', '<=', $to)
            ->where('pc.end_date', '>=', $from)
            ->orderByDesc('pc.start_date');
        if ($status !== 'all') {
            $q->where('pc.status', $status === 'rejected' ? 'reject' : $status);
        }

        return $q->limit(200)->get([
            'pc.id', 'pc.referensi_id', 'pc.start_date', 'pc.end_date', 'pc.status', 'pc.alasan_cuti',
            'c.kategori_cuti', 'c.is_half_day', 'k.id as karyawan_id', 'k.nama_lengkap',
        ])
            ->groupBy(fn ($r) => $r->referensi_id ? 'ref-' . $r->referensi_id : 'id-' . $r->id)
            ->map(function ($group) {
                $first = $group->sortBy('start_date')->first();
                $last = $group->sortBy('end_date')->last();
                $days = $group->sum(fn ($r) => (Carbon::parse($r->start_date)->diffInDays(Carbon::parse($r->end_date)) + 1) * ($r->is_half_day ? 0.5 : 1));

                return [
                    'id' => $first->id,
                    'karyawan' => ['id' => $first->karyawan_id, 'nama_lengkap' => $first->nama_lengkap],
                    'label' => $first->kategori_cuti ?? 'Cuti',
                    'start_date' => $first->start_date,
                    'end_date' => $last->end_date,
                    'total_hari' => round($days, 1),
                    'status' => $this->normalizeStatus($first->status),
                    'note' => $first->alasan_cuti,
                ];
            })
            ->values();
    }

    private function rangeRows(string $table, Collection $ids, string $from, string $to, string $status, string $rejectValue, callable $extra): Collection
    {
        $q = DB::table($table . ' as t')
            ->join('karyawans as k', 'k.id', '=', 't.karyawan_id')
            ->whereIn('t.karyawan_id', $ids)
            ->where('t.start_date', '<=', $to)
            ->where('t.end_date', '>=', $from)
            ->orderByDesc('t.start_date');
        if ($status !== 'all') {
            $q->where('t.status', $status === 'rejected' ? $rejectValue : $status);
        }

        // $extra boleh menimpa nilai dasar (mis. total_hari sakit = hari kerja).
        return $q->limit(200)->get(['t.*', 'k.nama_lengkap'])->map(fn ($r) => $extra($r) + [
            'id' => $r->id,
            'karyawan' => ['id' => $r->karyawan_id, 'nama_lengkap' => $r->nama_lengkap],
            'start_date' => $r->start_date,
            'end_date' => $r->end_date,
            'total_hari' => Carbon::parse($r->start_date)->diffInDays(Carbon::parse($r->end_date)) + 1,
            'status' => $this->normalizeStatus($r->status ?? null),
        ]);
    }

    private function dayRows(string $table, Collection $ids, string $from, string $to, string $status, bool $hasStatus): Collection
    {
        $q = DB::table($table . ' as t')
            ->join('karyawans as k', 'k.id', '=', 't.karyawan_id')
            ->whereIn('t.karyawan_id', $ids)
            ->whereBetween('t.date', [$from, $to])
            ->orderByDesc('t.date');
        if ($hasStatus && $status !== 'all') {
            $q->where('t.status', $status === 'rejected' ? 'reject' : $status);
        }

        return $q->limit(200)->get(['t.*', 'k.nama_lengkap'])->map(fn ($r) => [
            'id' => $r->id,
            'karyawan' => ['id' => $r->karyawan_id, 'nama_lengkap' => $r->nama_lengkap],
            'date' => $r->date,
            'status' => $hasStatus ? $this->normalizeStatus($r->status ?? null) : 'done',
            'note' => $r->alasan ?? null,
        ]);
    }

    private function normalizeStatus(?string $status): string
    {
        return match ($status) {
            'reject', 'rejected' => 'rejected',
            'approved' => 'approved',
            default => 'pending',
        };
    }

    /** null = bukan atasan. */
    private function subordinateIds(User $user): ?Collection
    {
        if (!$user->karyawan_id) {
            return null;
        }
        $ids = DB::table('karyawans')->where('atasan_id', $user->karyawan_id)->pluck('id');

        return $ids->isEmpty() ? null : $ids;
    }

    private function forbidden()
    {
        return response()->json(['success' => false, 'message' => 'Akses khusus atasan yang memiliki tim.'], 403);
    }
}

<?php

namespace App\Console\Commands;

use App\Services\CutiMinusToUnpaidService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Selesaikan saldo cuti minus dengan mengubah cuti jadi Unpaid Leave (pengganti Balance HR).
 * Tanpa --jalankan hanya pratinjau.
 *
 * Contoh staging: php artisan cuti:minus-ke-unpaid --hapus-balance            (pratinjau)
 *                 php artisan cuti:minus-ke-unpaid --hapus-balance --jalankan (eksekusi)
 */
class CutiMinusToUnpaidCommand extends Command
{
    protected $signature = 'cuti:minus-ke-unpaid
        {--periode= : ID periode cuti (default semua periode)}
        {--karyawan= : ID karyawan tertentu}
        {--hapus-balance : Hapus semua catatan Balance HR (positif) yang ada sebelum dihitung ulang}
        {--tanpa-notif : Jangan kirim notifikasi ke karyawan}
        {--jalankan : Simpan perubahan (tanpa ini hanya pratinjau)}';

    protected $description = 'Ubah cuti yang memotong saldo jadi Unpaid Leave sampai saldo minus kembali 0';

    public function handle(CutiMinusToUnpaidService $service): int
    {
        $run = (bool) $this->option('jalankan');
        $periodeId = $this->option('periode') ? (int) $this->option('periode') : null;
        $karyawanId = $this->option('karyawan') ? (int) $this->option('karyawan') : null;
        $hapusBalance = (bool) $this->option('hapus-balance');

        $this->line($run ? '<fg=yellow>MODE JALANKAN — data akan diubah</>' : '<fg=cyan>MODE PRATINJAU — tidak ada data yang diubah</>');

        $balances = DB::table('balance_cutis as b')
            ->leftJoin('karyawans as k', 'k.id', '=', 'b.karyawan_id')
            ->leftJoin('periode_cutis as p', 'p.id', '=', 'b.periodecuti_id')
            ->where('b.balance_amount', '>', 0)
            ->when($periodeId, fn ($q) => $q->where('b.periodecuti_id', $periodeId))
            ->when($karyawanId, fn ($q) => $q->where('b.karyawan_id', $karyawanId))
            ->get(['b.id', 'b.karyawan_id', 'b.periodecuti_id', 'b.balance_amount', 'b.keterangan', 'k.nama_lengkap', 'p.periode_tahun']);

        if ($hapusBalance) {
            $this->info("Balance HR yang akan dihapus: {$balances->count()} catatan, total " . $balances->sum('balance_amount') . ' hari');
            $this->table(['ID', 'Karyawan', 'Periode', 'Balance', 'Keterangan'], $balances->map(fn ($b) => [
                $b->id, $b->nama_lengkap, $b->periode_tahun, $b->balance_amount, $b->keterangan,
            ])->all());
        }

        // Minus dihitung tanpa balance yang akan dihapus.
        $removed = $hapusBalance
            ? $balances->groupBy(fn ($b) => $b->karyawan_id . '-' . $b->periodecuti_id)->map(fn ($g) => (float) $g->sum('balance_amount'))
            : collect();

        $rows = DB::table('saldo_cutis_view as v')
            ->leftJoin('karyawans as k', 'k.id', '=', 'v.karyawan_id')
            ->when($periodeId, fn ($q) => $q->where('v.periode_cuti_id', $periodeId))
            ->when($karyawanId, fn ($q) => $q->where('v.karyawan_id', $karyawanId))
            ->get(['v.karyawan_id', 'v.periode_cuti_id', 'v.periode_tahun', 'v.sisa_cuti', 'k.nama_lengkap'])
            ->map(function ($r) use ($removed) {
                $r->sisa_baru = round((float) $r->sisa_cuti - (float) ($removed[$r->karyawan_id . '-' . $r->periode_cuti_id] ?? 0), 2);
                return $r;
            })
            ->filter(fn ($r) => $r->sisa_baru < 0)
            ->values();

        $out = [];
        foreach ($rows as $r) {
            $plan = $service->plan((int) $r->karyawan_id, (int) $r->periode_cuti_id, abs($r->sisa_baru));
            $out[] = [
                $r->nama_lengkap, $r->periode_tahun, $r->sisa_baru, $plan['converted'],
                collect($plan['changes'])->map(fn ($c) => trim(
                    ($c['split_half_date'] ? Carbon::parse($c['split_half_date'])->format('d/m/Y') . ' (½) ' : '')
                    . ($c['unpaid_from'] ? Carbon::parse($c['unpaid_from'])->format('d/m/Y') . ($c['unpaid_from'] !== $c['unpaid_to'] ? '–' . Carbon::parse($c['unpaid_to'])->format('d/m/Y') : '') : '')
                ))->implode('; ') ?: '(tidak ada cuti disetujui yang bisa diubah)',
            ];
        }
        $this->info('Karyawan minus: ' . count($out));
        $this->table(['Karyawan', 'Periode', 'Sisa', 'Jadi Unpaid (hari)', 'Tanggal'], $out);

        if (!$run) {
            $this->line('Tambahkan --jalankan untuk menyimpan.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($hapusBalance, $balances) {
            if ($hapusBalance && $balances->isNotEmpty()) {
                DB::table('balance_cutis')->whereIn('id', $balances->pluck('id'))->delete();
            }
        });

        $done = 0;
        foreach ($rows as $r) {
            $plan = $service->apply((int) $r->karyawan_id, (int) $r->periode_cuti_id, abs($r->sisa_baru), null, !$this->option('tanpa-notif'));
            if ($plan['converted'] > 0) {
                $done++;
            }
        }
        $this->info("Selesai: {$done} karyawan diubah jadi Unpaid Leave" . ($hapusBalance ? ", {$balances->count()} balance dihapus." : '.'));

        return self::SUCCESS;
    }
}

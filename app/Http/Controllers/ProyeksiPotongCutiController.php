<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Query\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Proyeksi Potong Cuti (v_proyeksi_potong_cuti)
 * Server-side DataTables tanpa package (tidak perlu yajra).
 *
 * Optimasi:
 *  - Paging, search, sort dikerjakan MySQL (bukan ambil semua ke PHP)
 *  - recordsFiltered diambil lewat COUNT(*) OVER() -> 1 query untuk data + total
 *  - recordsTotal = jumlah karyawan (1 baris view = 1 karyawan), di-cache
 */
class ProyeksiPotongCutiController extends Controller
{
    private const VIEW = 'v_proyeksi_potong_cuti';

    /** index kolom DataTables => kolom view (urutan harus sama dengan di blade) */
    private const COLUMNS = [
        0 => null, // nomor urut
        1 => 'nama_lengkap',
        2 => 'cuti_tahunan',
        3 => 'cuti_setengah_hari',
        4 => 'unpaid_setengah_hari',
        5 => 'unpaid_leave',
        6 => 'total_cuti',
        7 => 'jatah_sampai_nov',
        8 => 'sisa_cuti',
    ];

    public function index()
    {
        return view('dashboard.dashboard-admin.proyeksi-potong-cuti.index', [
            'title'  => 'Proyeksi Potong Cuti',
            'siklus' => $this->siklus(),
        ]);
    }

    /** Endpoint AJAX DataTables */
    public function data(Request $request)
    {
        $query = $this->filteredQuery($request);

        // ---- search global (nama) ----
        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $query->where('nama_lengkap', 'like', '%' . $search . '%');
        }

        // ---- sorting (whitelist kolom, aman dari SQL injection) ----
        $orderIdx = (int) $request->input('order.0.column', 8);
        $orderCol = self::COLUMNS[$orderIdx] ?? 'sisa_cuti';
        $orderDir = $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($orderCol, $orderDir)->orderBy('nama_lengkap');

        // ---- paging ----
        $start  = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 25);
        $length = $length === -1 ? 5000 : min(max($length, 1), 500);

        $rows = $query
            ->select([
                'karyawan_id', 'nama_lengkap',
                'cuti_tahunan', 'cuti_setengah_hari', 'unpaid_setengah_hari', 'unpaid_leave',
                'total_cuti', 'jatah_sampai_nov', 'sisa_cuti',
            ])
            ->selectRaw('COUNT(*) OVER() AS __filtered')
            ->offset($start)
            ->limit($length)
            ->get();

        $recordsFiltered = (int) ($rows->first()->__filtered ?? 0);

        // halaman kosong (mis. lompat ke page terakhir setelah filter) -> hitung manual
        if ($rows->isEmpty() && $start > 0) {
            $recordsFiltered = $this->filteredQuery($request)
                ->when($search !== '', fn (Builder $q) => $q->where('nama_lengkap', 'like', '%' . $search . '%'))
                ->count();
        }

        $data = $rows->map(function ($r, $i) use ($start) {
            return [
                'no'                   => $start + $i + 1,
                'karyawan_id'          => $r->karyawan_id,
                'nama_lengkap'         => $r->nama_lengkap,
                'cuti_tahunan'         => (float) $r->cuti_tahunan,
                'cuti_setengah_hari'   => (float) $r->cuti_setengah_hari,
                'unpaid_setengah_hari' => (float) $r->unpaid_setengah_hari,
                'unpaid_leave'         => (float) $r->unpaid_leave,
                'total_cuti'           => (float) $r->total_cuti,
                'jatah_sampai_nov'     => (float) $r->jatah_sampai_nov,
                'sisa_cuti'            => (float) $r->sisa_cuti,
            ];
        });

        return response()->json([
            'draw'            => (int) $request->input('draw'),
            'recordsTotal'    => $this->totalKaryawan(),
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    /** Export CSV sesuai filter + search yang sedang aktif (streaming, hemat memori) */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request)
            ->when(trim((string) $request->input('q')) !== '', fn (Builder $q) =>
                $q->where('nama_lengkap', 'like', '%' . trim($request->input('q')) . '%'))
            ->orderBy('sisa_cuti')
            ->orderBy('nama_lengkap');

        $file = 'proyeksi-potong-cuti-' . $this->siklus()['tahun'] . '-' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM biar Excel baca UTF-8
            fputcsv($out, [
                'No', 'Nama', 'Cuti Tahunan', 'Cuti Setengah Hari',
                'Unpaid Leave 1/2 Hari', 'Unpaid Leave', 'Total Cuti', 'Jatah s/d Nov', 'Balance Cuti',
            ], ';');

            $no = 0;
            $query->cursor()->each(function ($r) use ($out, &$no) {
                fputcsv($out, [
                    ++$no, $r->nama_lengkap, $r->cuti_tahunan, $r->cuti_setengah_hari,
                    $r->unpaid_setengah_hari, $r->unpaid_leave, $r->total_cuti,
                    $r->jatah_sampai_nov, $r->sisa_cuti,
                ], ';');
            });
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ===================================================================

    /** Query dasar + filter dropdown (status & kondisi saldo) */
    private function filteredQuery(Request $request): Builder
    {
        $status = $request->input('status', 'aktif');   // aktif | resign | semua
        $saldo  = $request->input('saldo', 'semua');    // semua | minus | habis | aman | ada_unpaid

        return DB::table(self::VIEW)
            ->when($status === 'aktif',  fn (Builder $q) => $q->where('status_resign', 0))
            ->when($status === 'resign', fn (Builder $q) => $q->where('status_resign', 1))
            ->when($saldo === 'minus',      fn (Builder $q) => $q->where('sisa_cuti', '<', 0))
            ->when($saldo === 'habis',      fn (Builder $q) => $q->where('sisa_cuti', 0))
            ->when($saldo === 'aman',       fn (Builder $q) => $q->where('sisa_cuti', '>', 0))
            ->when($saldo === 'ada_unpaid', fn (Builder $q) => $q->whereRaw('(unpaid_leave + unpaid_setengah_hari) > 0'));
    }

    /** 1 baris view = 1 karyawan, jadi cukup hitung tabel karyawans (jauh lebih ringan) */
    private function totalKaryawan(): int
    {
        return Cache::remember('proyeksi_cuti_total_karyawan', 600, fn () => DB::table('karyawans')->count());
    }

    /** Siklus aktif, sama dengan rumus di view (Des tahun lalu s/d Nov tahun ini) */
    private function siklus(): array
    {
        $now   = now('Asia/Jakarta');
        $tahun = $now->year + ($now->month === 12 ? 1 : 0);

        return [
            'tahun'   => $tahun,
            'mulai'   => \Carbon\Carbon::create($tahun - 1, 12, 1),
            'selesai' => \Carbon\Carbon::create($tahun, 11, 30),
        ];
    }
}

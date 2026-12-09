<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Kesehatan;
use App\Services\ReimbursementFileApiService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Dokumen pribadi karyawan untuk app mobile: bukti potong A1 (dari payroll API, sama dengan
 * menu "A1" di web) dan hasil pemeriksaan kesehatan yang sudah dipublikasikan HR.
 */
class DocumentApiController extends Controller
{
    public function __construct(private readonly ReimbursementFileApiService $files)
    {
    }

    /**
     * GET /api/v1/mobile/documents/a1?year=2026
     */
    public function a1(Request $request)
    {
        $request->validate(['year' => ['nullable', 'integer', 'min:2000', 'max:2100']]);
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => ['years' => [], 'items' => []]]);
        }

        $yearsResult = $this->files->getAvailableYears((int) $user->karyawan_id, true);
        $years = ($yearsResult['success'] ?? false) ? array_values($yearsResult['data']['years'] ?? []) : [];
        $year = (int) $request->query('year', $years[0] ?? now()->year);

        $result = $this->files->getFilesByKaryawan((int) $user->karyawan_id, $year, 50, 1, null, 'created_at', 'desc', false);
        if (!($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Gagal memuat dokumen A1.',
                'data' => ['years' => $years, 'items' => []],
            ], 502);
        }

        $items = collect($result['data'] ?? [])->map(fn ($f) => [
            'id' => $f['id'] ?? null,
            'year' => $f['year'] ?? $year,
            'file_name' => $f['file_name'] ?? null,
            'extension' => strtolower((string) ($f['extension'] ?? '')),
            'file_url' => $f['file_url'] ?? null,
            'created_at' => isset($f['created_at']) ? Carbon::parse($f['created_at'])->timezone('Asia/Jakarta')->toIso8601String() : null,
        ])->values();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => ['year' => $year, 'years' => $years, 'items' => $items],
        ]);
    }

    /**
     * GET /api/v1/mobile/health-checks
     * Hanya data yang sudah dipublikasikan HR (status = 1), terbaru dulu.
     */
    public function healthChecks(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => []]);
        }

        $items = Kesehatan::where('karyawan_id', $user->karyawan_id)
            ->where('status', 1)
            ->orderByDesc('tanggal_periksa')
            ->orderByDesc('id')
            ->limit(24)
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'batch' => $k->batch,
                'periode' => $k->periode,
                'tanggal_periksa' => $k->tanggal_periksa,
                'berat_badan' => $k->berat_badan !== null ? (float) $k->berat_badan : null,
                'tensi_darah' => $k->tensi_darah,
                'gula_darah' => $k->gula_darah,
                'gula_darah_jenis' => $k->option_guladarah,
                'asam_urat' => $k->asam_urat,
                'kolesterol' => $k->kolestrol,
            ]);

        $gol = $user->karyawan?->gol_darah;

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => ['golongan_darah' => $gol, 'items' => $items],
        ]);
    }
}

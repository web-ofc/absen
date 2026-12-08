<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\LeaveRequestUpdated;
use App\Http\Controllers\Controller;
use App\Models\Cuti;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use App\Services\EmployeeDashboardService;
use App\Services\PengajuanCutiService;
use App\Services\PeriodeCutiService;
use App\Services\UserContextCacheService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeaveApiController extends Controller
{
    private const UNPAID_LEAVE_IDS = [11, 21];

    public function __construct(
        private readonly PeriodeCutiService $periodeCutiService,
        private readonly PengajuanCutiService $pengajuanCutiService,
        private readonly EmployeeDashboardService $dashboardService
    ) {
    }

    /**
     * GET /api/v1/mobile/leave/balance
     */
    public function balance(Request $request)
    {
        $user = $request->user();
        $now = Carbon::now('Asia/Jakarta');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->dashboardService->buildCutiSummary(
                $user->karyawan_id ? (int) $user->karyawan_id : null,
                $now,
                true
            ),
        ]);
    }

    /**
     * GET /api/v1/mobile/leave/types
     * Mengembalikan jenis cuti khusus karyawan (tanpa Unpaid Leave cuti_id 11 & 21).
     */
    public function types()
    {
        $types = Cuti::whereNotIn('id', self::UNPAID_LEAVE_IDS)
            ->orderBy('id')
            ->get(['id', 'kategori_cuti', 'status_saldo', 'is_half_day', 'deskripsi']);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $types,
        ]);
    }

    /**
     * GET /api/v1/mobile/leave/requests?status=pending
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => []]);
        }

        $query = PengajuanCuti::with(['cuti:id,kategori_cuti,is_half_day', 'periodecuti:id,periode_tahun'])
            ->where('karyawan_id', $user->karyawan_id)
            ->orderByDesc('created_at');

        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'reject'], true)) {
            $query->where('status', $request->status);
        }

        $rows = $query->limit(100)->get();

        $grouped = $rows->groupBy(fn ($r) => $r->referensi_id ? (string) $r->referensi_id : ('single-' . $r->id))
            ->map(function ($group) {
                $sorted = $group->sortBy('start_date')->values();
                $first = $sorted->first();
                $last = $sorted->last();
                $totalDays = $sorted->sum(function ($item) {
                    $d = $this->pengajuanCutiService->countCalendarDays(
                        Carbon::parse($item->start_date),
                        Carbon::parse($item->end_date)
                    );
                    return ($item->cuti && $item->cuti->is_half_day) ? $d * 0.5 : (float) $d;
                });

                return [
                    'referensi_id' => $first->referensi_id ? (string) $first->referensi_id : ('single-' . $first->id),
                    'primary_id' => $first->id,
                    'kategori_cuti' => $first->cuti->kategori_cuti ?? '-',
                    'cuti_id' => $first->cuti_id,
                    'is_half_day' => (bool) ($first->cuti->is_half_day ?? false),
                    'start_date' => $first->start_date,
                    'end_date' => $last->end_date,
                    'total_hari' => round($totalDays, 1),
                    'status' => $first->status,
                    'alasan_cuti' => $first->alasan_cuti,
                    'is_split' => $sorted->count() > 1,
                    'segments' => $sorted->map(fn ($s) => [
                        'id' => $s->id,
                        'periode_tahun' => $s->periodecuti->periode_tahun ?? null,
                        'start_date' => $s->start_date,
                        'end_date' => $s->end_date,
                        'cuti_dipakai' => $s->cuti_dipakai,
                    ])->all(),
                    'created_at' => optional($first->created_at)->toIso8601String(),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $grouped,
        ]);
    }

    /**
     * POST /api/v1/mobile/leave/requests
     * Pengajuan cuti date-only (Y-m-d) memakai PengajuanCutiService::buildAllocationRecords().
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akun belum terhubung dengan data karyawan.'], 422);
        }

        $validated = $request->validate([
            'cuti_id' => ['required', 'exists:cutis,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'alasan_cuti' => ['required', 'string', 'max:255'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        $cutiId = (int) $validated['cuti_id'];
        if (in_array($cutiId, self::UNPAID_LEAVE_IDS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis Unpaid Leave tidak tersedia untuk pengajuan karyawan. Silakan gunakan Cuti Tahunan.',
            ], 422);
        }

        $karyawan = DB::table('karyawans')->where('id', $user->karyawan_id)->first(['id', 'atasan_id', 'nama_lengkap']);
        $cuti = Cuti::findOrFail($cutiId);
        $start = Carbon::createFromFormat('Y-m-d', $validated['start_date'], 'Asia/Jakarta')->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', $validated['end_date'], 'Asia/Jakarta')->startOfDay();

        $docPath = $request->hasFile('document')
            ? $request->file('document')->store('dokumen-cuti', 'public')
            : null;

        $baseData = [
            'karyawan_id' => $user->karyawan_id,
            'atasan_id' => $karyawan->atasan_id ?? null,
            'cuti_id' => $cutiId,
            'alasan_cuti' => $validated['alasan_cuti'],
            'document' => $docPath,
            'status' => 'pending',
            'created_by_id' => $user->id,
        ];

        try {
            if ((int) $cuti->status_saldo === 1) {
                $recordsToInsert = $this->pengajuanCutiService->buildAllocationRecords(
                    (int) $user->karyawan_id,
                    $start,
                    $end,
                    $cuti,
                    $baseData
                );
            } else {
                $periodeAktif = $this->periodeCutiService->getActivePeriod();
                $recordsToInsert = [
                    array_merge($baseData, [
                        'periodecuti_id' => $periodeAktif?->id,
                        'start_date' => $start->format('Y-m-d'),
                        'end_date' => $end->format('Y-m-d'),
                    ]),
                ];
            }
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $referensiId = null;
        $createdIds = [];

        DB::transaction(function () use ($recordsToInsert, &$referensiId, &$createdIds) {
            $referensiId = ((int) DB::table('pengajuan_cutis')->max('referensi_id')) + 1;
            foreach ($recordsToInsert as $payload) {
                $payload['referensi_id'] = $referensiId;
                $row = PengajuanCuti::create($payload);
                $createdIds[] = $row->id;
            }
        });

        UserContextCacheService::forgetForKaryawan((int) $user->karyawan_id);
        if (!empty($karyawan->atasan_id)) {
            UserContextCacheService::forgetForKaryawan((int) $karyawan->atasan_id);
        }

        try {
            $atasanId = $karyawan->atasan_id ? (int) $karyawan->atasan_id : null;
            LeaveRequestUpdated::dispatch($user->id, $atasanId, [
                'action' => 'submitted',
                'referensi_id' => $referensiId,
                'karyawan_id' => $user->karyawan_id,
                'karyawan_name' => $karyawan->nama_lengkap ?? $user->name,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => 'pending',
            ]);

            if ($atasanId) {
                $atasanUser = User::where('karyawan_id', $atasanId)->first();
                if ($atasanUser) {
                    $atasanUser->notify(new HaadhirAppNotification(
                        'Pengajuan Cuti Baru',
                        ($karyawan->nama_lengkap ?? $user->name) . " mengajukan {$cuti->kategori_cuti} ({$validated['start_date']} s/d {$validated['end_date']}).",
                        'leave_submitted',
                        ['referensi_id' => $referensiId]
                    ));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Leave realtime notify failed', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan cuti berhasil dikirim.',
            'data' => [
                'referensi_id' => (string) $referensiId,
                'ids' => $createdIds,
                'is_split' => count($createdIds) > 1,
            ],
        ], 201);
    }

    /**
     * DELETE /api/v1/mobile/leave/requests/{referensi}
     */
    public function destroy(Request $request, string $referensi)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $query = PengajuanCuti::where('karyawan_id', $user->karyawan_id)
            ->where('status', 'pending');

        if (str_starts_with($referensi, 'single-')) {
            $query->where('id', (int) str_replace('single-', '', $referensi));
        } else {
            $query->where('referensi_id', (int) $referensi);
        }

        $rows = $query->get();
        if ($rows->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan pending tidak ditemukan atau sudah diproses.',
            ], 404);
        }

        $atasanId = $rows->first()->atasan_id;
        PengajuanCuti::whereIn('id', $rows->pluck('id'))->delete();

        UserContextCacheService::forgetForKaryawan((int) $user->karyawan_id);
        if ($atasanId) {
            UserContextCacheService::forgetForKaryawan((int) $atasanId);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan cuti berhasil dibatalkan.',
        ]);
    }
}

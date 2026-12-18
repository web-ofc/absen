<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\LeaveRequestUpdated;
use App\Http\Controllers\Controller;
use App\Models\Cuti;
use App\Models\PengajuanCuti;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Notifications\HaadhirAppNotification;
use App\Services\EmployeeDashboardService;
use App\Services\PengajuanCutiService;
use App\Services\PeriodeCutiService;
use App\Services\UserContextCacheService;
use App\Services\WorkdayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeaveApiController extends Controller
{
    private const UNPAID_LEAVE_IDS = [11, 21];

    /** Sama dengan web: melahirkan & keguguran karyawan otomatis 90 hari kalender. */
    private const FIXED_90_DAYS_IDS = PengajuanCutiService::CALENDAR_DAY_LEAVE_IDS;

    /** Sama dengan web: cuti menikah (7) & menikahkan anak (17) wajib unggah undangan. */
    private const NEEDS_INVITATION_IDS = [7, 17];

    /** Sama dengan web: hanya cuti tahunan (2) & setengah hari (3) yang mengisi alasan sendiri. */
    private const FREE_REASON_IDS = [2, 3];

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
     * GET /api/v1/mobile/leave/form-config
     * Semua yang dibutuhkan form cuti di app, mengikuti aturan form web:
     * jenis cuti + aturannya, saldo periode, batas periode, dan hari libur nasional.
     */
    public function formConfig(Request $request)
    {
        $user = $request->user();
        $now = Carbon::now('Asia/Jakarta');

        $types = Cuti::whereNotIn('id', self::UNPAID_LEAVE_IDS)
            ->orderBy('id')
            ->get(['id', 'kategori_cuti', 'status_saldo', 'is_half_day', 'deskripsi', 'max_hari'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'kategori_cuti' => $c->kategori_cuti,
                'deskripsi' => $c->deskripsi,
                'potong_saldo' => (int) $c->status_saldo === 1,
                'is_half_day' => (bool) $c->is_half_day,
                'needs_reason' => in_array((int) $c->id, self::FREE_REASON_IDS, true),
                'needs_invitation' => in_array((int) $c->id, self::NEEDS_INVITATION_IDS, true),
                'fixed_days' => in_array((int) $c->id, self::FIXED_90_DAYS_IDS, true) ? 90 : null,
                'max_hari' => $c->max_hari ? (int) $c->max_hari : null,
            ])
            ->values();

        $workDays = app(WorkdayService::class)->workDaysFor((int) ($user->karyawan_id ?? 0));
        $rollover = $this->periodeCutiService->getRolloverPeriod($now);
        $aktif = $this->periodeCutiService->getActivePeriod($now);

        $holidays = PublicHoliday::query()
            ->where('is_active', 1)
            ->whereBetween('date', [$now->copy()->subYear()->toDateString(), $now->copy()->addDays(400)->toDateString()])
            ->orderBy('date')
            ->get(['date', 'holiday_name'])
            ->mapWithKeys(fn ($h) => [Carbon::parse($h->date)->toDateString() => $h->holiday_name]);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'types' => $types,
                'balance' => $this->dashboardService->buildCutiSummary(
                    $user->karyawan_id ? (int) $user->karyawan_id : null,
                    $now,
                    true
                ),
                'rollover_end' => $rollover?->expired_cuti_end
                    ? Carbon::parse($rollover->expired_cuti_end)->toDateString()
                    : null,
                'active_end' => $aktif?->expired_cuti_end
                    ? Carbon::parse($aktif->expired_cuti_end)->toDateString()
                    : null,
                'holidays' => $holidays->isEmpty() ? (object) [] : $holidays,
                // Hari kerja karyawan (ISO 1 = Senin ... 7 = Minggu) untuk kalender cuti & sakit.
                'work_days' => $workDays,
                'work_days_label' => WorkSchedule::workDaysLabel($workDays),
                'max_document_kb' => 2048,
            ],
        ]);
    }

    /**
     * GET /api/v1/mobile/leave/requests?status=pending&page=1&per_page=20
     * Tanpa `page`: bentuk lama (array, maks 100) supaya app versi lama tetap jalan.
     * Dengan `page`: {items, meta:{page, per_page, has_more, counts}} — dipotong per pengajuan (referensi).
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $paged = $request->has('page');
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => $paged
                ? ['items' => [], 'meta' => ['page' => 1, 'per_page' => 20, 'has_more' => false, 'counts' => (object) []]]
                : []]);
        }

        $status = in_array($request->status, ['pending', 'approved', 'reject'], true) ? $request->status : null;
        $karyawanId = (int) $user->karyawan_id;

        if (!$paged) {
            $query = PengajuanCuti::with(['cuti:id,kategori_cuti,is_half_day', 'periodecuti:id,periode_tahun'])
                ->where('karyawan_id', $karyawanId)
                ->orderByDesc('created_at');
            if ($status) {
                $query->where('status', $status);
            }

            return response()->json([
                'success' => true,
                'message' => 'OK',
                'data' => $this->groupLeaveRows($query->limit(100)->get()),
            ]);
        }

        $perPage = min(max((int) $request->query('per_page', 20), 5), 50);
        $page = max((int) $request->query('page', 1), 1);

        // Opsional ?month=YYYY-MM: hanya pengajuan yang tanggalnya mengenai bulan tersebut.
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month')) ? Carbon::parse($request->query('month') . '-01') : null;
        $inMonth = fn ($q) => $q
            ->where('start_date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->where('end_date', '>=', $month->toDateString());

        // Satu baris per pengajuan (referensi), terbaru dulu.
        $refQuery = DB::table('pengajuan_cutis')
            ->where('karyawan_id', $karyawanId)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($month, $inMonth)
            ->selectRaw('COALESCE(referensi_id, id) as ref, MAX(created_at) as latest')
            ->groupBy(DB::raw('COALESCE(referensi_id, id)'))
            ->orderByDesc('latest')
            ->orderByDesc('ref');

        $refs = (clone $refQuery)->offset(($page - 1) * $perPage)->limit($perPage + 1)->pluck('ref');
        $hasMore = $refs->count() > $perPage;
        $refs = $refs->take($perPage);

        $rows = $refs->isEmpty() ? collect() : PengajuanCuti::with([
            'cuti:id,kategori_cuti,is_half_day,deskripsi',
            'periodecuti:id,periode_tahun',
            'atasan:id,nama_lengkap',
        ])
            ->where('karyawan_id', $karyawanId)
            ->where(function ($q) use ($refs) {
                $q->whereIn('referensi_id', $refs)
                    ->orWhere(fn ($q2) => $q2->whereNull('referensi_id')->whereIn('id', $refs));
            })
            ->get();

        $order = $refs->flip();
        $items = $this->groupLeaveRows($rows)
            ->sortBy(fn ($g) => $order[(int) str_replace('single-', '', $g['referensi_id'])] ?? PHP_INT_MAX)
            ->values();

        $counts = DB::table('pengajuan_cutis')
            ->where('karyawan_id', $karyawanId)
            ->when($month, $inMonth)
            ->selectRaw('status, COUNT(DISTINCT COALESCE(referensi_id, id)) as n')
            ->groupBy('status')
            ->pluck('n', 'status');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'items' => $items,
                'meta' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'has_more' => $hasMore,
                    'counts' => [
                        'pending' => (int) ($counts['pending'] ?? 0),
                        'approved' => (int) ($counts['approved'] ?? 0),
                        'reject' => (int) ($counts['reject'] ?? 0),
                        'all' => (int) $counts->sum(),
                    ],
                ],
            ],
        ]);
    }

    /** Gabungkan baris cuti yang satu referensi (rollover + periode aktif) jadi satu pengajuan. */
    private function groupLeaveRows($rows)
    {
        return $rows->groupBy(fn ($r) => $r->referensi_id ? (string) $r->referensi_id : ('single-' . $r->id))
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
                    'start_date' => Carbon::parse($first->start_date)->toDateString(),
                    'end_date' => Carbon::parse($last->end_date)->toDateString(),
                    'total_hari' => round($totalDays, 1),
                    'status' => $first->status,
                    'alasan_cuti' => $first->alasan_cuti,
                    'note_approval' => $first->note_approval,
                    'approved_at' => $first->approved_at ? Carbon::parse($first->approved_at)->toIso8601String() : null,
                    'atasan_name' => $first->atasan->nama_lengkap ?? null,
                    'invitation_url' => $first->undangan_nikah ? asset('storage/' . $first->undangan_nikah) : null,
                    'is_split' => $sorted->pluck('periodecuti_id')->unique()->count() > 1,
                    'segments' => $sorted->map(fn ($s) => [
                        'id' => $s->id,
                        'periode_tahun' => $s->periodecuti->periode_tahun ?? null,
                        'start_date' => Carbon::parse($s->start_date)->toDateString(),
                        'end_date' => Carbon::parse($s->end_date)->toDateString(),
                        'cuti_dipakai' => $s->cuti_dipakai,
                    ])->all(),
                    'created_at' => optional($first->created_at)->toIso8601String(),
                ];
            })
            ->values();
    }

    /**
     * POST /api/v1/mobile/leave/requests
     * Aturan sama dengan form web (PengajuanCutiController::store):
     * - Unpaid Leave tidak bisa diajukan karyawan.
     * - Cuti melahirkan (id 1): tanggal selesai otomatis 90 hari dari tanggal mulai.
     * - Cuti menikah (7) & menikahkan anak (17): wajib unggah undangan (pdf/jpg/png, maks 2 MB).
     * - Alasan diisi sendiri hanya untuk cuti tahunan (2) & setengah hari (3); jenis lain = nama kategori.
     * - Cuti potong saldo memakai alokasi rollover/periode aktif dari PengajuanCutiService.
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akun belum terhubung dengan data karyawan.'], 422);
        }

        return $this->saveLeave($request, $user);
    }

    /**
     * POST /api/v1/mobile/leave/requests/{referensi}/update (multipart)
     * Ubah pengajuan cuti yang masih pending: baris lama diganti baru dalam satu transaksi,
     * supaya alokasi saldo (tahun lalu/tahun ini) dihitung ulang dengan aturan yang sama.
     */
    public function update(Request $request, string $referensi)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $old = $this->pendingRows((int) $user->karyawan_id, $referensi);
        if ($old->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan pending tidak ditemukan atau sudah diproses.',
            ], 404);
        }

        DB::beginTransaction();
        try {
            PengajuanCuti::whereIn('id', $old->pluck('id'))->delete();
            $response = $this->saveLeave($request, $user, $old->first()->undangan_nikah, true);
            if ($response->getStatusCode() >= 400) {
                DB::rollBack();

                return $response;
            }
            DB::commit();

            return $response;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function pendingRows(int $karyawanId, string $referensi)
    {
        $query = PengajuanCuti::where('karyawan_id', $karyawanId)->where('status', 'pending');
        if (str_starts_with($referensi, 'single-')) {
            $query->where('id', (int) str_replace('single-', '', $referensi));
        } else {
            $query->where('referensi_id', (int) $referensi);
        }

        return $query->get();
    }

    private function saveLeave(Request $request, $user, ?string $existingInvitation = null, bool $isUpdate = false)
    {
        $cutiId = (int) $request->input('cuti_id');
        $needsInvitation = in_array($cutiId, self::NEEDS_INVITATION_IDS, true);
        $needsReason = in_array($cutiId, self::FREE_REASON_IDS, true);
        $fixedDays = in_array($cutiId, self::FIXED_90_DAYS_IDS, true);

        $validated = $request->validate([
            'cuti_id' => ['required', 'exists:cutis,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => [$fixedDays ? 'nullable' : 'required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'alasan_cuti' => [$needsReason ? 'required' : 'nullable', 'string', 'max:255'],
            // `document` = nama lama dari app 1.0.x; `undangan_nikah` = nama di web.
            'undangan_nikah' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'alasan_cuti.required' => 'Alasan cuti wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        if (in_array($cutiId, self::UNPAID_LEAVE_IDS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis Unpaid Leave tidak tersedia untuk pengajuan karyawan. Silakan gunakan Cuti Tahunan.',
            ], 422);
        }

        $invitation = $request->file('undangan_nikah') ?? $request->file('document');
        if ($needsInvitation && !$invitation && !$existingInvitation) {
            return response()->json([
                'success' => false,
                'code' => 'INVITATION_REQUIRED',
                'message' => 'Undangan nikah wajib diunggah untuk jenis cuti ini.',
                'errors' => ['undangan_nikah' => ['Undangan nikah wajib diunggah.']],
            ], 422);
        }

        $karyawan = DB::table('karyawans')->where('id', $user->karyawan_id)->first(['id', 'atasan_id', 'nama_lengkap']);
        $cuti = Cuti::findOrFail($cutiId);
        $start = Carbon::createFromFormat('Y-m-d', $validated['start_date'], 'Asia/Jakarta')->startOfDay();
        $end = $fixedDays
            ? $start->copy()->addDays(89)
            : Carbon::createFromFormat('Y-m-d', $validated['end_date'], 'Asia/Jakarta')->startOfDay();

        // Hari kerja saja yang dihitung (libur & tanggal merah di tengah rentang dilewati), sama dengan web.
        $plan = $this->pengajuanCutiService->workPlan((int) $user->karyawan_id, $cuti, $start, $end);
        if ($planError = $this->pengajuanCutiService->workPlanError($plan, $cuti, false, $start->toDateString(), $end->toDateString())) {
            return response()->json(['success' => false, 'code' => 'LEAVE_RANGE_INVALID', 'message' => $planError], 422);
        }

        if ($overlap = $this->pengajuanCutiService->findOverlap((int) $user->karyawan_id, $start->format('Y-m-d'), $end->format('Y-m-d'))) {
            return response()->json(['success' => false, 'code' => 'LEAVE_OVERLAP', 'message' => $overlap], 422);
        }

        $baseData = [
            'karyawan_id' => $user->karyawan_id,
            'atasan_id' => $karyawan->atasan_id ?? null,
            'cuti_id' => $cutiId,
            'alasan_cuti' => $needsReason ? $validated['alasan_cuti'] : $cuti->kategori_cuti,
            'status' => 'pending',
            'created_by_id' => $user->id,
        ];

        try {
            if ((int) $cuti->status_saldo === 1) {
                $records = $this->pengajuanCutiService->buildAllocationRecords(
                    (int) $user->karyawan_id,
                    $start,
                    $end,
                    $cuti,
                    $baseData,
                    workDates: $plan['dates'] ?? null
                );
            } else {
                // Sama dengan web: cuti khusus tidak memotong saldo dan tidak terikat periode.
                $records = $this->pengajuanCutiService->nonSaldoRecords(array_merge($baseData, [
                    'start_date' => $start->format('Y-m-d'),
                    'end_date' => $end->format('Y-m-d'),
                ]), $plan);
            }
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        if ($invitation) {
            $path = $invitation->storeAs(
                'undangan_nikah',
                'undangan_nikah_' . time() . '_' . uniqid() . '.' . $invitation->getClientOriginalExtension(),
                'public'
            );
            $records = array_map(fn ($r) => $r + ['undangan_nikah' => $path], $records);
        } elseif ($needsInvitation && $existingInvitation) {
            // Edit tanpa unggah ulang: pakai undangan yang sudah ada.
            $records = array_map(fn ($r) => $r + ['undangan_nikah' => $existingInvitation], $records);
        }

        $created = $this->pengajuanCutiService->createBundle($records);
        $referensiId = $created[0]->referensi_id ?? $created[0]->id;
        // Dipotong dari 2 periode (bukan sekadar terpecah karena hari libur).
        $usesTwoPeriods = collect($created)->pluck('periodecuti_id')->unique()->count() > 1;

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
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'status' => 'pending',
            ]);
            // Notifikasi ke atasan dikirim SubmissionNotificationObserver.
        } catch (\Throwable $e) {
            Log::warning('Leave realtime notify failed', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => $isUpdate
                ? 'Pengajuan cuti berhasil diperbarui.'
                : ($usesTwoPeriods
                    ? 'Pengajuan cuti terkirim. Dipotong dari sisa cuti tahun lalu lalu tahun ini.'
                    : 'Pengajuan cuti berhasil dikirim.'),
            'data' => [
                'referensi_id' => (string) $referensiId,
                'ids' => array_map(fn ($r) => $r->id, $created),
                'is_split' => $usesTwoPeriods,
                'work_days' => $plan === null ? null : count($plan['dates']),
                'end_date' => $end->toDateString(),
            ],
        ], $isUpdate ? 200 : 201);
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

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\IzinPulangCepat;
use App\Models\OutsideZone;
use App\Models\PengajuanSakit;
use App\Models\PengajuanWorkFromHome;
use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use App\Services\UserContextCacheService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubmissionApiController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    /**
     * Daftar berhalaman untuk app baru (`?page=`). Status `reject` mencakup `reject` & `rejected`.
     * @return array{items: mixed, meta: array}
     */
    private function pagedList(Request $request, $baseQuery, string $orderColumn, callable $map, string $startColumn = 'start_date', string $endColumn = 'end_date'): array
    {
        // Opsional ?month=YYYY-MM: hanya pengajuan yang tanggalnya mengenai bulan tersebut.
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month'))) {
            $month = Carbon::parse($request->query('month') . '-01');
            $baseQuery = (clone $baseQuery)
                ->where($startColumn, '<=', $month->copy()->endOfMonth()->toDateString())
                ->where($endColumn, '>=', $month->toDateString());
        }

        $perPage = min(max((int) $request->query('per_page', 20), 5), 50);
        $page = max((int) $request->query('page', 1), 1);
        $status = $request->query('status');

        $counts = (clone $baseQuery)->reorder()
            ->selectRaw('status, COUNT(*) as n')
            ->groupBy('status')
            ->pluck('n', 'status');

        $query = clone $baseQuery;
        if ($status === 'reject') {
            $query->whereIn('status', ['reject', 'rejected']);
        } elseif (in_array($status, ['pending', 'approved'], true)) {
            $query->where('status', $status);
        }

        $rows = $query->orderByDesc($orderColumn)->orderByDesc('id')
            ->offset(($page - 1) * $perPage)->limit($perPage + 1)->get();
        $hasMore = $rows->count() > $perPage;

        return [
            'items' => $rows->take($perPage)->map($map)->values(),
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'has_more' => $hasMore,
                'counts' => [
                    'pending' => (int) ($counts['pending'] ?? 0),
                    'approved' => (int) ($counts['approved'] ?? 0),
                    'reject' => (int) (($counts['reject'] ?? 0) + ($counts['rejected'] ?? 0)),
                    'all' => (int) $counts->sum(),
                ],
            ],
        ];
    }

    private static function dateOnly($v): ?string
    {
        return $v ? Carbon::parse($v)->toDateString() : null;
    }

    private static function iso($v): ?string
    {
        return $v ? Carbon::parse($v)->toIso8601String() : null;
    }

    // ==================== PENGAJUAN SAKIT ====================

    public function listSickLeaves(Request $request)
    {
        $user = $request->user();
        $paged = $request->has('page');
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => $paged ? ['items' => [], 'meta' => ['page' => 1, 'has_more' => false]] : []]);
        }

        $map = fn ($r) => [
            'id' => $r->id,
            'start_date' => self::dateOnly($r->start_date),
            'end_date' => self::dateOnly($r->end_date),
            'total_hari' => count($r->countedDates()),
            'dates' => $r->countedDates(),
            'status' => $r->status,
            'catatan_approval' => $r->catatan_approval,
            'approved_at' => self::iso($r->approved_at),
            'atasan_name' => $r->atasan->nama_lengkap ?? null,
            'upload_url' => $r->upload ? asset('storage/' . $r->upload) : null,
            'tanggal_terima_fisik' => self::dateOnly($r->tanggal_terima_fisik),
            'created_at' => optional($r->created_at)->toIso8601String(),
        ];

        $base = PengajuanSakit::with('atasan:id,nama_lengkap')->where('karyawan_id', $user->karyawan_id);
        if ($paged) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => $this->pagedList($request, $base, 'created_at', $map)]);
        }

        $query = $base->orderByDesc('created_at');
        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $request->status);
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $query->limit(50)->get()->map($map)]);
    }

    public function storeSickLeave(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akun belum terhubung dengan data karyawan.'], 422);
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'upload' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'upload.required' => 'Surat dokter wajib diunggah (foto atau PDF).',
            'upload.max' => 'Ukuran surat dokter maksimal 10 MB.',
        ]);

        if (!app(\App\Services\WorkdayService::class)->planFor((int) $user->karyawan_id, Carbon::parse($validated['start_date']), Carbon::parse($validated['end_date']))['dates']) {
            return response()->json(['success' => false, 'code' => 'SICK_RANGE_INVALID', 'message' => 'Tanggal yang dipilih semuanya hari libur atau tanggal merah. Pilih minimal satu hari kerja.'], 422);
        }
        $overlap = app(\App\Services\PengajuanCutiService::class)
            ->findOverlap((int) $user->karyawan_id, $validated['start_date'], $validated['end_date']);
        if ($overlap) {
            return response()->json(['success' => false, 'code' => 'LEAVE_OVERLAP', 'message' => $overlap], 422);
        }

        $karyawan = DB::table('karyawans')->where('id', $user->karyawan_id)->first(['id', 'atasan_id', 'nama_lengkap']);
        $uploadPath = $request->hasFile('upload')
            ? $request->file('upload')->store('surat-sakit', 'public')
            : null;

        $row = PengajuanSakit::create([
            'karyawan_id' => $user->karyawan_id,
            'atasan_id' => $karyawan->atasan_id ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'status' => 'pending',
            'upload' => $uploadPath,
            'created_by_id' => $user->id,
        ]);

        $this->invalidateAndNotify(
            (int) $user->karyawan_id,
            $karyawan->atasan_id ? (int) $karyawan->atasan_id : null,
            'Pengajuan Sakit Baru',
            ($karyawan->nama_lengkap ?? $user->name) . " mengajukan izin sakit ({$validated['start_date']} s/d {$validated['end_date']}).",
            'sick_submitted',
            ['id' => $row->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan sakit berhasil dikirim.',
            'data' => ['id' => $row->id, 'status' => $row->status],
        ], 201);
    }

    public function destroySickLeave(Request $request, int $id)
    {
        $user = $request->user();
        $row = PengajuanSakit::where('id', $id)
            ->where('karyawan_id', $user->karyawan_id)
            ->where('status', 'pending')
            ->first();

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Pengajuan sakit pending tidak ditemukan.'], 404);
        }

        $atasanId = $row->atasan_id;
        $row->delete();
        UserContextCacheService::forgetForKaryawan((int) $user->karyawan_id);
        if ($atasanId) {
            UserContextCacheService::forgetForKaryawan((int) $atasanId);
        }

        return response()->json(['success' => true, 'message' => 'Pengajuan sakit dibatalkan.']);
    }

    // ==================== IZIN PULANG CEPAT (IPC) ====================

    public function listEarlyLeaves(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => ['has_active_today' => false, 'items' => []]]);
        }

        $today = Carbon::now(self::TZ)->toDateString();
        $map = fn ($r) => [
            'id' => $r->id,
            'date' => self::dateOnly($r->date),
            'alasan' => $r->alasan,
            'status' => $r->status,
            'approved_at' => self::iso($r->approved_at),
            'atasan_name' => $r->atasan->nama_lengkap ?? null,
            'created_at' => optional($r->created_at)->toIso8601String(),
        ];
        $base = IzinPulangCepat::with('atasan:id,nama_lengkap')->where('karyawan_id', $user->karyawan_id);

        $hasActiveToday = IzinPulangCepat::where('karyawan_id', $user->karyawan_id)
            ->where('status', 'approved')
            ->where('date', $today)
            ->exists();

        if ($request->has('page')) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => $this->pagedList($request, $base, 'created_at', $map, 'date', 'date') + ['has_active_today' => $hasActiveToday]]);
        }

        $items = $base->orderByDesc('created_at')->limit(50)->get()->map($map);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'has_active_today' => $hasActiveToday,
                'items' => $items,
            ],
        ]);
    }

    public function storeEarlyLeave(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akun belum terhubung dengan data karyawan.'], 422);
        }

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $karyawan = DB::table('karyawans')->where('id', $user->karyawan_id)->first(['id', 'atasan_id', 'nama_lengkap']);

        $row = IzinPulangCepat::create([
            'karyawan_id' => $user->karyawan_id,
            'atasan_id' => $karyawan->atasan_id ?? null,
            'date' => $validated['date'],
            'alasan' => $validated['alasan'],
            'status' => 'pending',
            'created_by_id' => $user->id,
        ]);

        $this->invalidateAndNotify(
            (int) $user->karyawan_id,
            $karyawan->atasan_id ? (int) $karyawan->atasan_id : null,
            'Pengajuan Izin Pulang Cepat',
            ($karyawan->nama_lengkap ?? $user->name) . " mengajukan IPC untuk tanggal {$validated['date']}.",
            'ipc_submitted',
            ['id' => $row->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan izin pulang cepat berhasil dikirim.',
            'data' => ['id' => $row->id, 'status' => $row->status],
        ], 201);
    }

    public function destroyEarlyLeave(Request $request, int $id)
    {
        $user = $request->user();
        $row = IzinPulangCepat::where('id', $id)
            ->where('karyawan_id', $user->karyawan_id)
            ->where('status', 'pending')
            ->first();

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Pengajuan IPC pending tidak ditemukan.'], 404);
        }

        $atasanId = $row->atasan_id;
        $row->delete();
        UserContextCacheService::forgetForKaryawan((int) $user->karyawan_id);
        if ($atasanId) {
            UserContextCacheService::forgetForKaryawan((int) $atasanId);
        }

        return response()->json(['success' => true, 'message' => 'Pengajuan IPC dibatalkan.']);
    }

    // ==================== LOKASI LUAR KANTOR (OUTSIDE ZONE) ====================

    public function listOutsideZones(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => ['has_active_today' => false, 'items' => []]]);
        }

        $map = fn ($r) => [
            'id' => $r->id,
            'start_date' => self::dateOnly($r->start_date),
            'end_date' => self::dateOnly($r->end_date),
            'total_hari' => Carbon::parse($r->start_date)->diffInDays(Carbon::parse($r->end_date)) + 1,
            'alasan' => $r->alasan,
            'status' => $r->status,
            'approved_at' => self::iso($r->approved_at),
            'atasan_name' => $r->atasan->nama_lengkap ?? null,
            'created_at' => optional($r->created_at)->toIso8601String(),
        ];
        $base = OutsideZone::with('atasan:id,nama_lengkap')->where('karyawan_id', $user->karyawan_id);

        if ($request->has('page')) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => $this->pagedList($request, $base, 'created_at', $map) + ['has_active_today' => $user->hasOutsideZonecheduleToday()]]);
        }

        $items = $base->orderByDesc('created_at')->limit(50)->get()->map($map);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'has_active_today' => $user->hasOutsideZonecheduleToday(),
                'items' => $items,
            ],
        ]);
    }

    public function storeOutsideZone(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akun belum terhubung dengan data karyawan.'], 422);
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $karyawan = DB::table('karyawans')->where('id', $user->karyawan_id)->first(['id', 'atasan_id', 'nama_lengkap']);

        $row = OutsideZone::create([
            'karyawan_id' => $user->karyawan_id,
            'atasan_id' => $karyawan->atasan_id ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'alasan' => $validated['alasan'],
            'status' => 'pending',
            'created_by_id' => $user->id,
        ]);

        $this->invalidateAndNotify(
            (int) $user->karyawan_id,
            $karyawan->atasan_id ? (int) $karyawan->atasan_id : null,
            'Pengajuan Lokasi Luar Kantor',
            ($karyawan->nama_lengkap ?? $user->name) . " mengajukan tugas luar kantor ({$validated['start_date']} s/d {$validated['end_date']}).",
            'outside_zone_submitted',
            ['id' => $row->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan lokasi luar kantor berhasil dikirim.',
            'data' => ['id' => $row->id, 'status' => $row->status],
        ], 201);
    }

    public function destroyOutsideZone(Request $request, int $id)
    {
        $user = $request->user();
        $row = OutsideZone::where('id', $id)
            ->where('karyawan_id', $user->karyawan_id)
            ->where('status', 'pending')
            ->first();

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Pengajuan lokasi luar kantor pending tidak ditemukan.'], 404);
        }

        $atasanId = $row->atasan_id;
        $row->delete();
        UserContextCacheService::forgetForKaryawan((int) $user->karyawan_id);
        if ($atasanId) {
            UserContextCacheService::forgetForKaryawan((int) $atasanId);
        }

        return response()->json(['success' => true, 'message' => 'Pengajuan lokasi luar kantor dibatalkan.']);
    }

    // ==================== WORK FROM HOME (WFH) ====================

    public function listWfh(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json([
                'success' => true,
                'message' => 'OK',
                'data' => ['has_schedule_today' => false, 'active_schedules' => [], 'history' => []],
            ]);
        }

        $history = PengajuanWorkFromHome::where('karyawan_id', $user->karyawan_id)
            ->orderByDesc('date')
            ->limit(50)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'date' => $r->date,
                'alasan' => $r->alasan,
                'upload_url' => $r->upload ? asset('storage/' . $r->upload) : null,
                'created_at' => optional($r->created_at)->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'has_schedule_today' => $user->hasWFHScheduleToday(),
                'active_schedules' => $user->getActiveWFHSchedules(),
                'history' => $history,
            ],
        ]);
    }

    public function storeWfh(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akun belum terhubung dengan data karyawan.'], 422);
        }

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'alasan' => ['required', 'string', 'max:500'],
            'upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        if (!$user->hasWFHScheduleOnDate($validated['date']) && $user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki jadwal WFH pada tanggal ' . $validated['date'] . '.',
            ], 422);
        }

        $already = PengajuanWorkFromHome::where('karyawan_id', $user->karyawan_id)
            ->where('date', $validated['date'])
            ->exists();
        if ($already) {
            return response()->json([
                'success' => false,
                'message' => 'Absen WFH untuk tanggal tersebut sudah tercatat.',
            ], 422);
        }

        $karyawan = DB::table('karyawans')->where('id', $user->karyawan_id)->first(['id', 'atasan_id', 'nama_lengkap']);
        $uploadPath = $request->hasFile('upload')
            ? $request->file('upload')->store('wfh', 'public')
            : null;

        $row = PengajuanWorkFromHome::create([
            'karyawan_id' => $user->karyawan_id,
            'atasan_id' => $karyawan->atasan_id ?? null,
            'date' => $validated['date'],
            'alasan' => $validated['alasan'],
            'upload' => $uploadPath,
        ]);

        UserContextCacheService::forgetForKaryawan((int) $user->karyawan_id);

        return response()->json([
            'success' => true,
            'message' => 'Absen WFH berhasil disimpan.',
            'data' => ['id' => $row->id, 'date' => $row->date],
        ], 201);
    }

    // ==================== EDIT PENGAJUAN PENDING ====================

    /** POST /api/v1/mobile/sick-leaves/{id}/update (multipart; surat dokter opsional saat edit). */
    public function updateSickLeave(Request $request, int $id)
    {
        $user = $request->user();
        $row = $this->pendingOwned(PengajuanSakit::class, $id, $user);
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Pengajuan sakit pending tidak ditemukan atau sudah diproses.'], 404);
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'upload' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'upload.max' => 'Ukuran surat dokter maksimal 10 MB.',
        ]);

        if (!app(\App\Services\WorkdayService::class)->planFor((int) $user->karyawan_id, Carbon::parse($validated['start_date']), Carbon::parse($validated['end_date']))['dates']) {
            return response()->json(['success' => false, 'code' => 'SICK_RANGE_INVALID', 'message' => 'Tanggal yang dipilih semuanya hari libur atau tanggal merah. Pilih minimal satu hari kerja.'], 422);
        }
        $overlap = app(\App\Services\PengajuanCutiService::class)
            ->findOverlap((int) $user->karyawan_id, $validated['start_date'], $validated['end_date'], null, $row->id);
        if ($overlap) {
            return response()->json(['success' => false, 'code' => 'LEAVE_OVERLAP', 'message' => $overlap], 422);
        }

        $data = [
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'updated_by_id' => $user->id,
        ];
        if ($request->hasFile('upload')) {
            $data['upload'] = $request->file('upload')->store('surat-sakit', 'public');
        }
        $row->update($data);

        $this->notifyEdited($row, $user, 'sakit', "{$validated['start_date']} s/d {$validated['end_date']}", 'sick_updated');

        return response()->json(['success' => true, 'message' => 'Pengajuan sakit berhasil diperbarui.', 'data' => ['id' => $row->id]]);
    }

    /** PUT /api/v1/mobile/early-leaves/{id} */
    public function updateEarlyLeave(Request $request, int $id)
    {
        $user = $request->user();
        $row = $this->pendingOwned(IzinPulangCepat::class, $id, $user);
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Pengajuan IPC pending tidak ditemukan atau sudah diproses.'], 404);
        }

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);
        $row->update($validated + ['updated_by_id' => $user->id]);

        $this->notifyEdited($row, $user, 'izin pulang cepat', $validated['date'], 'ipc_updated');

        return response()->json(['success' => true, 'message' => 'Pengajuan izin pulang cepat berhasil diperbarui.', 'data' => ['id' => $row->id]]);
    }

    /** PUT /api/v1/mobile/outside-zones/{id} */
    public function updateOutsideZone(Request $request, int $id)
    {
        $user = $request->user();
        $row = $this->pendingOwned(OutsideZone::class, $id, $user);
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Pengajuan luar kantor pending tidak ditemukan atau sudah diproses.'], 404);
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);
        $row->update($validated + ['updated_by_id' => $user->id]);

        $this->notifyEdited($row, $user, 'tugas luar kantor', "{$validated['start_date']} s/d {$validated['end_date']}", 'outside_zone_updated');

        return response()->json(['success' => true, 'message' => 'Pengajuan luar kantor berhasil diperbarui.', 'data' => ['id' => $row->id]]);
    }

    /** Baris pengajuan milik user yang masih pending (yang sudah diputuskan tidak boleh diubah). */
    private function pendingOwned(string $model, int $id, $user)
    {
        if (!$user->karyawan_id) {
            return null;
        }

        return $model::where('id', $id)
            ->where('karyawan_id', $user->karyawan_id)
            ->where('status', 'pending')
            ->first();
    }

    /** Kabari atasan bahwa pengajuan yang menunggu persetujuannya diubah. */
    private function notifyEdited($row, $user, string $kind, string $period, string $category): void
    {
        UserContextCacheService::forgetForKaryawan((int) $user->karyawan_id);
        if (!$row->atasan_id) {
            return;
        }
        UserContextCacheService::forgetForKaryawan((int) $row->atasan_id);

        $atasan = User::where('karyawan_id', $row->atasan_id)->first();
        if (!$atasan) {
            return;
        }
        $name = DB::table('karyawans')->where('id', $user->karyawan_id)->value('nama_lengkap') ?: $user->name;
        try {
            $atasan->notify(new HaadhirAppNotification(
                'Pengajuan diperbarui',
                "{$name} mengubah pengajuan {$kind} ({$period}). Cek lagi sebelum disetujui, ya.",
                $category,
                ['id' => $row->id]
            ));
        } catch (\Throwable $e) {
            Log::warning('Edited submission notify failed', ['error' => $e->getMessage()]);
        }
    }

    private function invalidateAndNotify(int $karyawanId, ?int $atasanId, string $title, string $body, string $category, array $meta): void
    {
        UserContextCacheService::forgetForKaryawan($karyawanId);
        // Notifikasi ke atasan dikirim SubmissionNotificationObserver saat baris dibuat.
        if ($atasanId) {
            UserContextCacheService::forgetForKaryawan($atasanId);
        }
    }
}

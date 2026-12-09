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

    // ==================== PENGAJUAN SAKIT ====================

    public function listSickLeaves(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => []]);
        }

        $query = PengajuanSakit::where('karyawan_id', $user->karyawan_id)->orderByDesc('created_at');
        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $request->status);
        }

        $items = $query->limit(50)->get()->map(fn ($r) => [
            'id' => $r->id,
            'start_date' => $r->start_date,
            'end_date' => $r->end_date,
            'total_hari' => Carbon::parse($r->start_date)->diffInDays(Carbon::parse($r->end_date)) + 1,
            'status' => $r->status,
            'catatan_approval' => $r->catatan_approval,
            'upload_url' => $r->upload ? asset('storage/' . $r->upload) : null,
            'tanggal_terima_fisik' => $r->tanggal_terima_fisik,
            'created_at' => optional($r->created_at)->toIso8601String(),
        ]);

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $items]);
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
            'upload' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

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
        $items = IzinPulangCepat::where('karyawan_id', $user->karyawan_id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'date' => $r->date,
                'alasan' => $r->alasan,
                'status' => $r->status,
                'approved_at' => $r->approved_at,
                'created_at' => optional($r->created_at)->toIso8601String(),
            ]);

        $hasActiveToday = IzinPulangCepat::where('karyawan_id', $user->karyawan_id)
            ->where('status', 'approved')
            ->where('date', $today)
            ->exists();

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

        $items = OutsideZone::where('karyawan_id', $user->karyawan_id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'start_date' => $r->start_date,
                'end_date' => $r->end_date,
                'alasan' => $r->alasan,
                'status' => $r->status,
                'approved_at' => $r->approved_at,
                'created_at' => optional($r->created_at)->toIso8601String(),
            ]);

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

    private function invalidateAndNotify(int $karyawanId, ?int $atasanId, string $title, string $body, string $category, array $meta): void
    {
        UserContextCacheService::forgetForKaryawan($karyawanId);
        // Notifikasi ke atasan dikirim SubmissionNotificationObserver saat baris dibuat.
        if ($atasanId) {
            UserContextCacheService::forgetForKaryawan($atasanId);
        }
    }
}

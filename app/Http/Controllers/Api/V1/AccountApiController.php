<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserDevice;
use App\Services\PayrollApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AccountApiController extends Controller
{
    public function __construct(private readonly PayrollApiService $payrollApi)
    {
    }

    /**
     * GET /api/v1/mobile/profile
     */
    public function profile(Request $request)
    {
        $user = $request->user();
        $karyawan = $user->karyawan_id
            ? DB::table('karyawans')->where('id', $user->karyawan_id)->first([
                'id', 'nik', 'nama_lengkap', 'email_pribadi', 'telp_pribadi', 'join_date', 'start_date_cuti', 'atasan_id',
            ])
            : null;

        $atasanNama = ($karyawan && $karyawan->atasan_id)
            ? DB::table('karyawans')->where('id', $karyawan->atasan_id)->value('nama_lengkap')
            : null;

        $kontrak = $user->karyawan_id
            ? DB::table('v_kontrak_karyawan_terakhir as vk')
                ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
                ->where('vk.karyawan_id', $user->karyawan_id)
                ->select('vk.*', 'jk.nama_kontrak', 'jk.kode_kontrak')
                ->first()
            : null;

        $statusKontrak = null;
        if ($kontrak) {
            if (!empty($kontrak->status_kontrak)) {
                $statusKontrak = $kontrak->status_kontrak;
            } elseif (empty($kontrak->end_date_kontrak)) {
                $statusKontrak = 'Aktif';
            } else {
                $endDate = \Carbon\Carbon::parse($kontrak->end_date_kontrak, 'Asia/Jakarta');
                $statusKontrak = ($endDate->isFuture() || $endDate->isToday()) ? 'Aktif' : 'Expired';
            }
        }

        $jabatanPerusahaan = $user->karyawan_id
            ? DB::table('v_karyawan_jabatan_and_perusahaan_new')
                ->where('id', $user->karyawan_id)
                ->first()
            : null;

        $workSchedule = $user->work_schedule_id
            ? DB::table('work_schedules')->where('id', $user->work_schedule_id)->first(['id', 'name', 'start_time', 'end_time'])
            : null;

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'initials' => $user->initials,
                    'photo_url' => $user->photo_url,
                    'can_anytime' => (bool) $user->can_anytime,
                    'can_attend_anywhere' => (bool) $user->can_attend_anywhere,
                    'has_mobile_face_descriptor' => !empty($user->face_descriptor_mobile),
                    'active_devices_count' => UserDevice::where('user_id', $user->id)->count(),
                ],
                'karyawan' => $karyawan ? [
                    'id' => $karyawan->id,
                    'nik' => $karyawan->nik,
                    'nama_lengkap' => $karyawan->nama_lengkap,
                    'email_pribadi' => $karyawan->email_pribadi,
                    'telp_pribadi' => $karyawan->telp_pribadi,
                    'join_date' => $karyawan->join_date,
                    'start_date_cuti' => $karyawan->start_date_cuti,
                    'atasan_nama' => $atasanNama,
                    'jabatan' => $jabatanPerusahaan->nama_jabatan_terbaru ?? ($jabatanPerusahaan->nama_jabatan ?? null),
                    'perusahaan' => $jabatanPerusahaan->company_name_terbaru ?? ($jabatanPerusahaan->company_name ?? null),
                ] : null,
                'kontrak' => $kontrak ? [
                    'kode' => $kontrak->kode_kontrak ?? null,
                    'nama' => $kontrak->nama_kontrak ?? null,
                    'no_kontrak' => $kontrak->no_kontrak ?? null,
                    'start_date' => $kontrak->start_date_kontrak ?? null,
                    'end_date' => $kontrak->end_date_kontrak ?? null,
                    'status' => $statusKontrak,
                ] : null,
                'work_schedule' => $workSchedule ? [
                    'name' => $workSchedule->name,
                    'start_time' => $workSchedule->start_time ? substr($workSchedule->start_time, 0, 5) : null,
                    'end_time' => $workSchedule->end_time ? substr($workSchedule->end_time, 0, 5) : null,
                ] : null,
            ],
        ]);
    }

    /**
     * PUT /api/v1/mobile/profile/password
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini tidak sesuai.',
            ], 422);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        // Revoke token perangkat lain (pertahankan sesi perangkat yang sedang dipakai)
        $currentTokenId = $user->currentAccessToken()?->id;
        if ($currentTokenId) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    /**
     * GET /api/v1/mobile/payrolls?per_page=24
     * Strict ownership: selalu scoped ke karyawan_id user yang login.
     */
    public function payrolls(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => []]);
        }

        $perPage = min(max((int) $request->query('per_page', 24), 1), 100);
        $result = $this->payrollApi->getPayrollsByKaryawan($user->karyawan_id, $perPage, true);

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'message' => $result['message'] ?? (($result['success'] ?? false) ? 'OK' : 'Gagal memuat data slip gaji.'),
            'data' => $result['data'] ?? [],
        ], ($result['success'] ?? false) ? 200 : 502);
    }

    /**
     * GET /api/v1/mobile/payrolls/{id}
     */
    public function payrollDetail(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $result = $this->payrollApi->getPayroll($id, false);
        if (!($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Slip gaji tidak ditemukan.',
            ], 404);
        }

        $ownerKaryawanId = data_get($result, 'data.karyawan_id');
        if ($ownerKaryawanId && (int) $ownerKaryawanId !== (int) $user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $result['data'] ?? null,
        ]);
    }
}

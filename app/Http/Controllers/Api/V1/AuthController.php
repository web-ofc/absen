<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\UserContextCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly UserContextCacheService $contextCache)
    {
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:150'],
            'device_id' => ['nullable', 'string', 'max:120'],
            'platform' => ['nullable', 'in:android,ios'],
            'fcm_token' => ['nullable', 'string', 'max:512'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi salah.',
            ], 401);
        }

        if (isset($user->is_active) && !$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif. Silakan hubungi HR.',
            ], 403);
        }

        if ($user->karyawan_id) {
            $resigned = DB::table('karyawans')
                ->where('id', $user->karyawan_id)
                ->value('status_resign');
            if ($resigned) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status karyawan tidak aktif.',
                ], 403);
            }
        }

        $deviceName = $validated['device_name'] ?? 'Haadhir Mobile';
        $token = $user->createToken($deviceName, ['mobile'], now()->addDays(30))->plainTextToken;

        if (!empty($validated['device_id'])) {
            UserDevice::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'device_id' => $validated['device_id'],
                ],
                [
                    'device_name' => $deviceName,
                    'platform' => $validated['platform'] ?? 'android',
                    'fcm_token' => $validated['fcm_token'] ?? null,
                    'app_version' => $validated['app_version'] ?? null,
                    'last_active_at' => now(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in_days' => 30,
                'user' => $this->formatUserProfile($user),
            ],
        ]);
    }

    public function me(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->formatUserProfile($request->user()),
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($request->filled('device_id')) {
            UserDevice::where('user_id', $user->id)
                ->where('device_id', $request->string('device_id'))
                ->update(['fcm_token' => null]);
        }

        $user->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    public function registerDevice(Request $request)
    {
        // App lama/baru mengirim `token`; kontrak awal memakai `fcm_token`. Terima keduanya.
        if (!$request->filled('fcm_token') && $request->filled('token')) {
            $request->merge(['fcm_token' => $request->input('token')]);
        }

        $validated = $request->validate([
            'device_id' => ['nullable', 'string', 'max:120'],
            'device_name' => ['nullable', 'string', 'max:150'],
            'platform' => ['required', 'in:android,ios'],
            'fcm_token' => ['required', 'string', 'max:512'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $userId = $request->user()->id;
        $token = $validated['fcm_token'];
        // Tanpa device_id: pakai baris yang token-nya sama, kalau tidak ada buat id dari token.
        $deviceId = $validated['device_id']
            ?? UserDevice::where('user_id', $userId)->where('fcm_token', $token)->value('device_id')
            ?? 'fcm-' . substr(hash('sha256', $token), 0, 40);

        // Satu HP dipakai login akun lain: token lama jangan ikut mengirim ke akun sebelumnya.
        UserDevice::where('fcm_token', $token)->where('user_id', '!=', $userId)->update(['fcm_token' => null]);

        $device = UserDevice::updateOrCreate(
            [
                'user_id' => $userId,
                'device_id' => $deviceId,
            ],
            [
                'device_name' => $validated['device_name'] ?? 'Mobile Device',
                'platform' => $validated['platform'],
                'fcm_token' => $token,
                'app_version' => $validated['app_version'] ?? null,
                'last_active_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Device FCM token terdaftar.',
            'data' => [
                'id' => $device->id,
                'device_id' => $device->device_id,
                'platform' => $device->platform,
            ],
        ]);
    }

    private function formatUserProfile(User $user): array
    {
        $ctx = $this->contextCache->forUser($user);
        $karyawan = $user->karyawan_id
            ? DB::table('karyawans')->where('id', $user->karyawan_id)->first([
                'id', 'nik', 'nama_lengkap', 'join_date', 'start_date_cuti', 'atasan_id',
            ])
            : null;

        $kontrak = $user->karyawan_id
            ? DB::table('v_kontrak_karyawan_terakhir as vk')
                ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
                ->where('vk.karyawan_id', $user->karyawan_id)
                ->first(['vk.no_kontrak', 'vk.start_date_kontrak', 'vk.end_date_kontrak', 'vk.status_kontrak', 'jk.nama_kontrak', 'jk.kode_kontrak'])
            : null;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'initials' => $user->initials,
            'photo_url' => $user->photo_url,
            'karyawan_id' => $user->karyawan_id,
            'can_anytime' => (bool) $user->can_anytime,
            'can_attend_anywhere' => (bool) $user->can_attend_anywhere,
            ...app(\App\Services\FaceMobileService::class)->status($user),
            'is_atasan' => (bool) ($ctx['is_atasan'] ?? false),
            'show_fitur_cuti' => (bool) ($ctx['show_fitur_cuti'] ?? true),
            'karyawan' => $karyawan ? [
                'id' => $karyawan->id,
                'nik' => $karyawan->nik,
                'nama_lengkap' => $karyawan->nama_lengkap,
                'join_date' => $karyawan->join_date,
                'start_date_cuti' => $karyawan->start_date_cuti,
                'atasan_id' => $karyawan->atasan_id,
            ] : null,
            'kontrak' => $kontrak ? [
                'kode' => $kontrak->kode_kontrak,
                'nama' => $kontrak->nama_kontrak,
                'no_kontrak' => $kontrak->no_kontrak,
                'start_date' => $kontrak->start_date_kontrak,
                'end_date' => $kontrak->end_date_kontrak,
                'status' => $kontrak->status_kontrak,
            ] : null,
        ];
    }
}

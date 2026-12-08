<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Cache konteks navigasi & status harian user (Web Layout + Mobile API).
 *
 * Menggantikan 40+ query inline di sidebar & mobile-bottom-nav menjadi 1 cache hit
 * (TTL singkat 45 detik + invalidasi manual saat mutasi absen/cuti/approval).
 */
class UserContextCacheService
{
    private const TTL_SECONDS = 45;

    /** @var array<string, array<string, mixed>> Per-request memoization */
    private static array $runtimeCache = [];

    public function forUser(User $user): array
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $cacheKey = self::cacheKey($user->id, $today);

        if (isset(self::$runtimeCache[$cacheKey])) {
            return self::$runtimeCache[$cacheKey];
        }

        $data = Cache::remember($cacheKey, self::TTL_SECONDS, function () use ($user, $today) {
            return $this->computeForUser($user, $today);
        });

        self::$runtimeCache[$cacheKey] = $data;

        return $data;
    }

    public static function forgetForUser(int $userId): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $key = self::cacheKey($userId, $today);
        unset(self::$runtimeCache[$key]);
        Cache::forget($key);
    }

    public static function forgetForKaryawan(?int $karyawanId): void
    {
        if (!$karyawanId) {
            return;
        }

        $userIds = DB::table('users')->where('karyawan_id', $karyawanId)->pluck('id');
        foreach ($userIds as $uid) {
            self::forgetForUser((int) $uid);
        }
    }

    /** Dipanggil setiap ada perubahan data: semua badge menu dihitung ulang. */
    public static function forgetAll(): void
    {
        self::$runtimeCache = [];
        Cache::forever('user_nav_ctx:version', (string) microtime(true));
    }

    private static function cacheKey(int $userId, string $today): string
    {
        $version = Cache::get('user_nav_ctx:version', '0');

        return "user_nav_ctx:v1:{$version}:{$userId}:{$today}";
    }

    private function computeForUser(User $user, string $today): array
    {
        $karyawanId = $user->karyawan_id ? (int) $user->karyawan_id : null;
        $isAdmin = $user->role === 'admin';

        $logTodayType = null;
        $hasPendingCheckout = false;
        $isHalfDayCuti = false;
        $hasWfhToday = false;
        $hasWfhHistory = false;
        $hasOutsideZoneToday = false;
        $hasActiveIpc = false;
        $showFiturCuti = true;
        $isAtasan = false;

        $pendingCuti = 0;
        $pendingSakit = 0;
        $pendingIpc = 0;
        $pendingOutside = 0;
        $pendingAtasan = 0;
        $adminPendingFisikSakit = 0;
        $adminPendingHalfDay = 0;

        if ($karyawanId) {
            $logToday = DB::table('v_daily_attendance_log')
                ->where('karyawan_id', $karyawanId)
                ->where('tanggal', $today)
                ->first(['tipe_log']);
            $logTodayType = $logToday->tipe_log ?? null;

            $hasPendingCheckout = DB::table('attendances')
                ->where('user_id', $user->id)
                ->whereNull('time_out')
                ->exists();

            $isHalfDayCuti = DB::table('pengajuan_cutis as pc')
                ->join('cutis as c', 'pc.cuti_id', '=', 'c.id')
                ->where('pc.karyawan_id', $karyawanId)
                ->where('pc.status', 'approved')
                ->where('c.is_half_day', 1)
                ->where('pc.start_date', '<=', $today)
                ->where('pc.end_date', '>=', $today)
                ->exists();

            $hasWfhToday = DB::table('pengajuan_work_from_home_planners')
                ->where('karyawan_id', $karyawanId)
                ->where('start_date', '<=', $today)
                ->where('end_date', '>=', $today)
                ->exists();

            $hasWfhHistory = DB::table('pengajuan_work_from_homes')
                ->where('karyawan_id', $karyawanId)
                ->exists();

            $hasOutsideZoneToday = DB::table('outside_zones')
                ->where('karyawan_id', $karyawanId)
                ->where('status', 'approved')
                ->where('start_date', '<=', $today)
                ->where('end_date', '>=', $today)
                ->exists();

            $hasActiveIpc = DB::table('izin_pulang_cepats')
                ->where('karyawan_id', $karyawanId)
                ->where('status', 'approved')
                ->where('date', $today)
                ->exists();

            $kontrak = DB::table('v_kontrak_karyawan_terakhir as vk')
                ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
                ->where('vk.karyawan_id', $karyawanId)
                ->first(['jk.hidden_fitur_cuti']);
            $showFiturCuti = !($kontrak->hidden_fitur_cuti ?? false);

            $isAtasan = DB::table('karyawans')
                ->where('atasan_id', $karyawanId)
                ->exists();

            if ($isAtasan) {
                $pendingAtasan =
                    DB::table('pengajuan_cutis')->where('atasan_id', $karyawanId)->where('status', 'pending')->count()
                    + DB::table('outside_zones')->where('atasan_id', $karyawanId)->where('status', 'pending')->count()
                    + DB::table('izin_pulang_cepats')->where('atasan_id', $karyawanId)->where('status', 'pending')->count();
            }
        }

        if ($isAdmin) {
            $pendingCuti = DB::table('pengajuan_cutis')->where('status', 'pending')->count();
            $pendingSakit = DB::table('pengajuan_sakits')->where('status', 'pending')->count();
            $pendingIpc = DB::table('izin_pulang_cepats')->where('status', 'pending')->count();
            $pendingOutside = DB::table('outside_zones')->where('status', 'pending')->count();
            $adminPendingFisikSakit = DB::table('pengajuan_sakits')
                ->where('status', 'approved')
                ->whereNull('tanggal_terima_fisik')
                ->count();
            $adminPendingHalfDay = DB::table('absensi_cuti_setengah_haris')
                ->where('done', false)
                ->count();
        } elseif ($karyawanId) {
            $pendingCuti = $showFiturCuti
                ? DB::table('pengajuan_cutis')->where('karyawan_id', $karyawanId)->where('status', 'pending')->count()
                : 0;
            $pendingSakit = DB::table('pengajuan_sakits')->where('karyawan_id', $karyawanId)->where('status', 'pending')->count();
            $pendingIpc = DB::table('izin_pulang_cepats')->where('karyawan_id', $karyawanId)->where('status', 'pending')->count();
            $pendingOutside = DB::table('outside_zones')->where('karyawan_id', $karyawanId)->where('status', 'pending')->count();
        }

        return [
            'today' => $today,
            'log_today_type' => $logTodayType,
            'has_pending_checkout' => $hasPendingCheckout,
            'is_half_day_cuti' => $isHalfDayCuti,
            'has_wfh_today' => $hasWfhToday,
            'has_wfh_history' => $hasWfhHistory,
            'has_outside_zone_today' => $hasOutsideZoneToday,
            'has_active_ipc' => $hasActiveIpc,
            'show_fitur_cuti' => $showFiturCuti,
            'is_atasan' => $isAtasan,
            'pending_cuti' => $pendingCuti,
            'pending_sakit' => $pendingSakit,
            'pending_ipc' => $pendingIpc,
            'pending_outside' => $pendingOutside,
            'pending_atasan' => $pendingAtasan,
            'admin_pending_fisik_sakit' => $adminPendingFisikSakit,
            'admin_pending_half_day' => $adminPendingHalfDay,
        ];
    }
}

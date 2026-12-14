<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Minimal jam kerja sebelum boleh absen pulang.
 *
 * Normalnya `daily_work_hours` milik user (default 9 jam). Saat ada
 * schedule override aktif (mis. Ramadhan) yang punya jam masuk & jam pulang,
 * minimalnya ikut durasi jam override (contoh 08:00–14:00 = 6 jam), tidak
 * lebih dari jam kerja harian normal. Dipakai web & app supaya aturannya sama.
 */
final class WorkHours
{
    private const TZ = 'Asia/Jakarta';

    public static function daily(User $user): float
    {
        $h = (float) ($user->daily_work_hours ?: 9.0);

        return $h > 0 ? $h : 9.0;
    }

    /** Minimal jam kerja untuk absen masuk pada waktu $timeIn. */
    public static function required(User $user, Carbon $timeIn): float
    {
        $daily = self::daily($user);
        $override = self::activeOverride($user, $timeIn->copy()->timezone(self::TZ)->toDateString());
        if (!$override || !$override->override_start_time || !$override->override_end_time) {
            return $daily;
        }

        $start = Carbon::parse('2000-01-01 ' . $override->override_start_time, self::TZ);
        $end = Carbon::parse('2000-01-01 ' . $override->override_end_time, self::TZ);
        if ($end->lte($start)) {
            $end->addDay();
        }
        $hours = $start->floatDiffInHours($end);

        return $hours > 0 ? min($daily, round($hours, 2)) : $daily;
    }

    public static function activeOverride(User $user, string $date): ?object
    {
        if (!$user->work_schedule_id || $user->can_anytime) {
            return null;
        }

        return DB::table('schedule_overrides')
            ->where('work_schedule_id', $user->work_schedule_id)
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->where('is_active', true)
            ->first();
    }
}

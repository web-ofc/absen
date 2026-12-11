<?php

namespace App\Console\Commands;

use App\Jobs\SendFcmPushJob;
use App\Models\Attendance;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Services\AttendanceMobileService;
use App\Support\NotificationGroups;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Jalan tiap menit (scheduler), push saja (grup "Pengingat absen", bisa dibisukan):
 *  - Masuk: 10 menit sebelum jam masuk shift, bila belum absen hari itu. Dilewati saat
 *    tanggal merah, Sabtu/Minggu (kecuali jadwal shift), atau cuti/sakit/WFH (blockedToday).
 *  - Pulang: 5 menit sebelum perkiraan jam pulang, bila sesi absen masih terbuka.
 */
class AttendanceReminderCommand extends Command
{
    protected $signature = 'attendance:remind {--at= : Simulasi jam WIB "Y-m-d H:i"} {--dry : Tampilkan saja, jangan kirim}';

    protected $description = 'Push pengingat absen masuk & pulang';

    private const TZ = 'Asia/Jakarta';
    private const CHECKIN_LEAD = 10;
    private const CHECKOUT_LEAD = 5;

    public function handle(AttendanceMobileService $attendance): int
    {
        $now = $this->option('at')
            ? Carbon::createFromFormat('Y-m-d H:i', (string) $this->option('at'), self::TZ)
            : Carbon::now(self::TZ);
        $now->second(0);
        $minute = $now->format('Y-m-d H:i');
        $date = $now->toDateString();

        $holiday = PublicHoliday::where('is_active', 1)->whereDate('date', $date)->exists();

        // Sesi terbuka (belum pulang) dalam 36 jam terakhir, satu per user (terbaru).
        $open = Attendance::whereNull('time_out')
            ->where('time_in', '>=', $now->copy()->subHours(36)->format('Y-m-d H:i:s'))
            ->orderBy('time_in')
            ->get(['user_id', 'time_in'])
            ->keyBy('user_id');
        $attendedToday = Attendance::whereDate('time_in', $date)->pluck('user_id')->flip();

        $sent = 0;
        User::query()
            ->with('workSchedule')
            ->whereNotNull('karyawan_id')
            ->where(fn ($q) => $q->whereNull('is_active')->orWhere('is_active', true))
            ->whereIn('id', fn ($q) => $q->select('user_id')->from('user_devices')->whereNotNull('fcm_token'))
            ->chunkById(100, function ($users) use ($attendance, $now, $minute, $date, $holiday, $open, $attendedToday, &$sent) {
                foreach ($users as $user) {
                    if (NotificationGroups::isMuted($user, 'reminder_checkin')) {
                        continue;
                    }

                    if ($row = $open->get($user->id)) {
                        $expected = $attendance->estimatedCheckout($user, Carbon::parse($row->time_in, self::TZ));
                        if ($expected->copy()->subMinutes(self::CHECKOUT_LEAD)->format('Y-m-d H:i') === $minute) {
                            $sent += $this->push($user, 'reminder_checkout', '5 menit lagi jam pulang',
                                "Perkiraan jam pulangmu {$expected->format('H:i')}. Jangan lupa absen pulang, ya.");
                        }
                        continue;
                    }

                    if ($holiday || isset($attendedToday[$user->id])) {
                        continue;
                    }
                    $start = $attendance->shiftStartFor($user, $date);
                    if (!$start || $start->copy()->subMinutes(self::CHECKIN_LEAD)->format('Y-m-d H:i') !== $minute) {
                        continue;
                    }
                    if ($start->isWeekend() && empty($user->workSchedule?->is_shift)) {
                        continue;
                    }
                    if ($attendance->blockedToday($user, $date)) {
                        continue;
                    }
                    $sent += $this->push($user, 'reminder_checkin', '10 menit lagi jam masuk',
                        "Jam masukmu {$start->format('H:i')}. Yuk siap-siap absen.");
                }
            });

        $this->info("Pengingat absen {$minute}: {$sent} terkirim.");

        return self::SUCCESS;
    }

    private function push(User $user, string $category, string $title, string $body): int
    {
        if ($this->option('dry')) {
            $this->line("{$user->name}: {$title}");
        } else {
            SendFcmPushJob::dispatch($user->id, $title, $body, ['category' => $category]);
        }

        return 1;
    }
}

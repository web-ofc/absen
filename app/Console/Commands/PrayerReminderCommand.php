<?php

namespace App\Console\Commands;

use App\Jobs\SendFcmPushJob;
use App\Models\User;
use App\Services\PrayerTimeService;
use App\Support\NotificationGroups;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Jalan tiap menit (scheduler): kirim push 5 menit sebelum waktu sholat ke karyawan
 * beragama Islam yang punya perangkat terdaftar. Push saja (tidak disimpan ke daftar
 * notifikasi) dan bisa dibisukan lewat grup "Pengingat sholat".
 */
class PrayerReminderCommand extends Command
{
    protected $signature = 'prayer:remind {--at= : Simulasi jam WIB "Y-m-d H:i"} {--dry : Tampilkan saja, jangan kirim}';

    protected $description = 'Push pengingat 5 menit sebelum waktu sholat';

    private const LEAD_MINUTES = 5;
    private const PRAYERS = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];

    public function handle(PrayerTimeService $prayer): int
    {
        $now = $this->option('at')
            ? Carbon::createFromFormat('Y-m-d H:i', (string) $this->option('at'), 'Asia/Jakarta')
            : Carbon::now('Asia/Jakarta');
        $target = $now->copy()->addMinutes(self::LEAD_MINUTES)->format('H:i');

        $sent = 0;
        User::query()
            ->whereNotNull('karyawan_id')
            ->where(fn ($q) => $q->whereNull('is_active')->orWhere('is_active', true))
            ->whereIn('karyawan_id', fn ($q) => $q->select('id')->from('karyawans')->whereRaw('LOWER(TRIM(agama)) = ?', ['islam']))
            ->whereIn('id', fn ($q) => $q->select('user_id')->from('user_devices')->whereNotNull('fcm_token'))
            ->chunkById(100, function ($users) use ($prayer, $now, $target, &$sent) {
                foreach ($users as $user) {
                    if (NotificationGroups::isMuted($user, 'reminder_prayer')) {
                        continue;
                    }
                    $loc = $prayer->locationFor($user);
                    $times = $prayer->times($now, $loc['lat'], $loc['lng']);
                    foreach (self::PRAYERS as $key) {
                        if ($times[$key] !== $target) {
                            continue;
                        }
                        $label = PrayerTimeService::NAMES[$key];
                        $title = "5 menit lagi waktu {$label}";
                        $body = "Waktu {$label} {$times[$key]} WIB di sekitar {$loc['name']}. Yuk siap-siap sholat.";
                        if ($this->option('dry')) {
                            $this->line("{$user->name}: {$title}");
                        } else {
                            SendFcmPushJob::dispatch($user->id, $title, $body, ['category' => 'reminder_prayer', 'prayer' => $key]);
                        }
                        $sent++;
                    }
                }
            });

        $this->info("Pengingat sholat untuk {$target}: {$sent} karyawan.");

        return self::SUCCESS;
    }
}

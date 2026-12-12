<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Tujuan halaman web untuk tiap kategori notifikasi (tabel `notifications`, sama dengan app).
 * Route yang tidak ada / tidak boleh diakses role tsb jatuh ke daftar notifikasi.
 */
final class NotificationLinks
{
    /** @var array<string, array<int, string>> kategori → kandidat nama route (pertama yang ada dipakai) */
    private const MAP = [
        'leave_submitted' => ['approvalcuti.index'],
        'ipc_updated' => ['approvalipulcep.index'],
        'outside_zone_updated' => ['approvaloutsidezones.index'],
        'leave_' => ['manage-pengajuancuti.index'],
        'team_sick_' => ['reportsakitatasan.index'],
        'sick_' => ['manage-pengajuansakit.index'],
        'ipc_submitted' => ['approvalipulcep.index'],
        'ipc_' => ['manage-izinpulcep.index'],
        'outside_zone_submitted' => ['approvaloutsidezones.index'],
        'outside_zone_' => ['manage-outsidezones.index'],
        'team_wfh' => ['reportwfhatasan.index'],
        'wfh_' => ['manage-pengajuanwfh.index'],
        'face_' => ['face-enrollment.index'],
        'payroll_' => ['payroll.my-payroll'],
        'employee_contract' => ['user.profile', 'dashboard.user'],
        'employee_mutation' => ['user.profile', 'dashboard.user'],
        'announcement' => ['dashboard.user'],
    ];

    public static function urlFor(string $category): string
    {
        $c = strtolower(trim($category));
        foreach (self::MAP as $prefix => $routes) {
            if ($c === $prefix || (str_ends_with($prefix, '_') && str_starts_with($c, $prefix))) {
                foreach ($routes as $name) {
                    if (Route::has($name)) {
                        return route($name);
                    }
                }
            }
        }

        return route('notifications.index');
    }

    /** Ikon Keenicons per kategori. */
    public static function icon(string $category): string
    {
        $c = strtolower($category);

        return match (true) {
            str_starts_with($c, 'payroll_') => 'ki-wallet',
            str_starts_with($c, 'leave_') => 'ki-calendar',
            str_starts_with($c, 'sick_'), str_starts_with($c, 'team_sick') => 'ki-pulse',
            str_starts_with($c, 'ipc_') => 'ki-time',
            str_starts_with($c, 'outside_zone_') => 'ki-geolocation',
            str_starts_with($c, 'wfh_'), str_starts_with($c, 'team_wfh') => 'ki-home-2',
            str_starts_with($c, 'face_') => 'ki-scan-barcode',
            str_starts_with($c, 'employee_') => 'ki-briefcase',
            $c === 'announcement' => 'ki-notification-on',
            default => 'ki-notification',
        };
    }
}

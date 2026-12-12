<?php

namespace App\Support;

/**
 * Cek "di dalam area absen" dengan memperhitungkan akurasi lokasi.
 *
 * Laptop tidak punya GPS: lokasinya ditebak dari WiFi/IP dan titiknya bisa meleset
 * puluhan sampai ratusan meter walau orangnya di dalam kantor. Karena itu jarak
 * dikurangi akurasi yang dilaporkan browser, dengan batas toleransi TOLERANCE_MAX
 * supaya lokasi yang sangat tidak akurat tetap ditolak (akurasi > 300 m sudah
 * ditolak terpisah di controller).
 */
final class Geofence
{
    /** Toleransi maksimal dari akurasi lokasi (meter). */
    public const TOLERANCE_MAX = 100;

    public static function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function tolerance(mixed $accuracy): float
    {
        return is_numeric($accuracy) && (float) $accuracy > 0
            ? min((float) $accuracy, self::TOLERANCE_MAX)
            : 0.0;
    }

    public static function inside(float $lat, float $lng, object $zone, mixed $accuracy = null): bool
    {
        $d = self::distance($lat, $lng, (float) $zone->latitude, (float) $zone->longitude);

        return $d - self::tolerance($accuracy) <= (float) $zone->radius;
    }
}

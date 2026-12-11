<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal sholat harian dihitung di server (tanpa layanan luar), parameter Kemenag RI:
 * Subuh 20°, Isya 18°, Ashar mazhab Syafi'i, ihtiyat +2 menit (Terbit −2 menit).
 * Lokasi: titik terakhir yang disinkronkan app (GPS menyala); belum ada → Jakarta.
 * Zona waktu ikut HP saat sinkron (WIB/WITA/WIT), cadangan dari garis bujur.
 */
class PrayerTimeService
{
    private const WIB = 420;
    private const FAJR_ANGLE = 20.0;
    private const ISHA_ANGLE = 18.0;
    private const IHTIYAT_MIN = 2;
    private const FALLBACK = ['name' => 'Jakarta', 'lat' => -6.2088, 'lng' => 106.8456];
    private const TZ_LABELS = [420 => 'WIB', 480 => 'WITA', 540 => 'WIT'];

    public const NAMES = [
        'subuh' => 'Subuh',
        'terbit' => 'Terbit',
        'dzuhur' => 'Dzuhur',
        'ashar' => 'Ashar',
        'maghrib' => 'Maghrib',
        'isya' => 'Isya',
    ];

    /** Fitur sholat hanya untuk karyawan beragama Islam (kolom karyawans.agama). */
    public function isMuslim(User $user): bool
    {
        if (!$user->karyawan_id) {
            return false;
        }

        $agama = DB::table('karyawans')->where('id', $user->karyawan_id)->value('agama');

        return strcasecmp(trim((string) $agama), 'islam') === 0;
    }

    /**
     * Lokasi jadwal sholat karyawan.
     *
     * @return array{name: string, lat: float, lng: float, tz: int, tz_label: string, updated_at: ?string, fallback: bool}
     */
    public function locationFor(User $user): array
    {
        if (is_numeric($user->prayer_lat) && is_numeric($user->prayer_lng)) {
            $lat = (float) $user->prayer_lat;
            $lng = (float) $user->prayer_lng;
            $tz = $this->normalizeTz($user->prayer_tz_offset, $lng);

            return [
                'name' => trim((string) $user->prayer_city) !== '' ? (string) $user->prayer_city : sprintf('%.3f, %.3f', $lat, $lng),
                'lat' => $lat,
                'lng' => $lng,
                'tz' => $tz,
                'tz_label' => $this->tzLabel($tz),
                'updated_at' => $user->prayer_location_at ? Carbon::parse($user->prayer_location_at)->toIso8601String() : null,
                'fallback' => false,
            ];
        }

        return self::FALLBACK + ['tz' => self::WIB, 'tz_label' => 'WIB', 'updated_at' => null, 'fallback' => true];
    }

    /** Simpan lokasi terakhir dari app. */
    public function saveLocation(User $user, float $lat, float $lng, ?string $city, ?int $tzOffset): void
    {
        $user->forceFill([
            'prayer_lat' => round($lat, 7),
            'prayer_lng' => round($lng, 7),
            'prayer_city' => $city !== null && trim($city) !== '' ? mb_substr(trim($city), 0, 100) : null,
            'prayer_tz_offset' => $this->normalizeTz($tzOffset, $lng),
            'prayer_location_at' => now(),
        ])->save();
    }

    /** Zona waktu Indonesia: pakai offset HP bila WIB/WITA/WIT, selain itu tebak dari bujur. */
    public function normalizeTz(mixed $offset, float $lng): int
    {
        if (is_numeric($offset) && isset(self::TZ_LABELS[(int) $offset])) {
            return (int) $offset;
        }

        return $lng >= 126.0 ? 540 : ($lng >= 115.0 ? 480 : self::WIB);
    }

    public function tzLabel(int $offset): string
    {
        return self::TZ_LABELS[$offset] ?? sprintf('GMT%+d', intdiv($offset, 60));
    }

    /**
     * Jadwal untuk tanggal (lokal) & koordinat, dibulatkan ke menit. Di-cache per lokasi & tanggal.
     *
     * @return array<string, string> kunci NAMES → "HH:MM" (jam lokal sesuai zona waktu)
     */
    public function times(Carbon $date, float $lat, float $lng, int $tzOffset = self::WIB): array
    {
        $key = sprintf('prayer:%s:%.3f:%.3f:%d', $date->toDateString(), $lat, $lng, $tzOffset);

        return Cache::remember($key, now()->addDay(), fn () => $this->compute($date, $lat, $lng, $tzOffset / 60.0));
    }

    /** @return array<string, string> */
    private function compute(Carbon $date, float $lat, float $lng, float $tzHours): array
    {
        $jd = $this->julian((int) $date->year, (int) $date->month, (int) $date->day) - $lng / 360.0;

        $raw = [
            'subuh' => $this->sunAngleTime($jd, self::FAJR_ANGLE, 5 / 24, $lat, true),
            'terbit' => $this->sunAngleTime($jd, 0.833, 6 / 24, $lat, true),
            'dzuhur' => $this->midDay($jd, 12 / 24),
            'ashar' => $this->asrTime($jd, 13 / 24, $lat),
            'maghrib' => $this->sunAngleTime($jd, 0.833, 18 / 24, $lat, false),
            'isya' => $this->sunAngleTime($jd, self::ISHA_ANGLE, 18 / 24, $lat, false),
        ];

        $out = [];
        foreach ($raw as $name => $hours) {
            $local = $hours + $tzHours - $lng / 15.0;
            $minutes = (int) round($local * 60) + ($name === 'terbit' ? -self::IHTIYAT_MIN : self::IHTIYAT_MIN);
            $minutes = (($minutes % 1440) + 1440) % 1440;
            $out[$name] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }

        return $out;
    }

    // ---- Astronomi (rumus PrayTimes) ----

    private function julian(int $y, int $m, int $d): float
    {
        if ($m <= 2) {
            $y--;
            $m += 12;
        }
        $a = floor($y / 100);
        $b = 2 - $a + floor($a / 4);

        return floor(365.25 * ($y + 4716)) + floor(30.6001 * ($m + 1)) + $d + $b - 1524.5;
    }

    /** @return array{0: float, 1: float} [deklinasi (derajat), equation of time (jam)] */
    private function sunPosition(float $jd): array
    {
        $d = $jd - 2451545.0;
        $g = $this->fix($d * 0.98560028 + 357.529, 360);
        $q = $this->fix($d * 0.98564736 + 280.459, 360);
        $l = $this->fix($q + 1.915 * $this->sin($g) + 0.020 * $this->sin(2 * $g), 360);
        $e = 23.439 - 0.00000036 * $d;
        $ra = $this->fix($this->atan2($this->cos($e) * $this->sin($l), $this->cos($l)) / 15.0, 24);
        $decl = $this->asin($this->sin($e) * $this->sin($l));
        $eqt = $q / 15.0 - $ra;

        return [$decl, $eqt];
    }

    private function midDay(float $jd, float $t): float
    {
        [, $eqt] = $this->sunPosition($jd + $t);

        return $this->fix(12 - $eqt, 24);
    }

    private function sunAngleTime(float $jd, float $angle, float $t, float $lat, bool $beforeNoon): float
    {
        [$decl] = $this->sunPosition($jd + $t);
        $noon = $this->midDay($jd, $t);
        $cos = (-$this->sin($angle) - $this->sin($decl) * $this->sin($lat)) / ($this->cos($decl) * $this->cos($lat));
        $span = $this->acos(max(-1.0, min(1.0, $cos))) / 15.0;

        return $noon + ($beforeNoon ? -$span : $span);
    }

    private function asrTime(float $jd, float $t, float $lat): float
    {
        [$decl] = $this->sunPosition($jd + $t);
        $angle = -$this->acot(1 + $this->tan(abs($lat - $decl)));

        return $this->sunAngleTime($jd, $angle, $t, $lat, false);
    }

    private function fix(float $a, float $b): float
    {
        $a = $a - $b * floor($a / $b);

        return $a < 0 ? $a + $b : $a;
    }

    private function sin(float $d): float { return sin(deg2rad($d)); }
    private function cos(float $d): float { return cos(deg2rad($d)); }
    private function tan(float $d): float { return tan(deg2rad($d)); }
    private function asin(float $x): float { return rad2deg(asin($x)); }
    private function acos(float $x): float { return rad2deg(acos($x)); }
    private function atan2(float $y, float $x): float { return rad2deg(atan2($y, $x)); }
    private function acot(float $x): float { return rad2deg(atan(1 / $x)); }
}

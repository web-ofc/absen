<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal sholat harian dihitung di server (tanpa layanan luar), parameter Kemenag RI:
 * Subuh 20°, Isya 18°, Ashar mazhab Syafi'i, ihtiyat +2 menit (Terbit −2 menit).
 * Lokasi: area kantor (geozone) pertama karyawan, cadangan Jakarta.
 */
class PrayerTimeService
{
    private const TZ = 'Asia/Jakarta';
    private const TZ_OFFSET = 7.0;
    private const FAJR_ANGLE = 20.0;
    private const ISHA_ANGLE = 18.0;
    private const IHTIYAT_MIN = 2;
    private const FALLBACK = ['name' => 'Jakarta', 'lat' => -6.2088, 'lng' => 106.8456];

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

    /** @return array{name: string, lat: float, lng: float} */
    public function locationFor(User $user): array
    {
        $zone = $user->geozones()->where('is_active', true)->orderBy('geozones.id')
            ->first(['geozones.name', 'geozones.latitude', 'geozones.longitude']);

        if ($zone && is_numeric($zone->latitude) && is_numeric($zone->longitude)) {
            return ['name' => (string) $zone->name, 'lat' => (float) $zone->latitude, 'lng' => (float) $zone->longitude];
        }

        return self::FALLBACK;
    }

    /**
     * Jadwal untuk tanggal & koordinat, dibulatkan ke menit. Di-cache per lokasi & tanggal.
     *
     * @return array<string, string> kunci NAMES → "HH:MM" (WIB)
     */
    public function times(Carbon $date, float $lat, float $lng): array
    {
        $key = sprintf('prayer:%s:%.3f:%.3f', $date->toDateString(), $lat, $lng);

        return Cache::remember($key, now()->addDay(), fn () => $this->compute($date, $lat, $lng));
    }

    /** @return array<string, string> */
    private function compute(Carbon $date, float $lat, float $lng): array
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
            $local = $hours + self::TZ_OFFSET - $lng / 15.0;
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

<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Jadwal sholat harian dari api.myquran.com (data Kemenag RI per kab/kota), dicocokkan
 * dari nama kota hasil geocoder HP & di-cache per bulan. Bila kota tak ditemukan atau
 * layanan gagal, jadwal dihitung sendiri dengan parameter Kemenag RI:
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
    private const FALLBACK = ['name' => 'Jakarta', 'region' => 'Kota Jakarta', 'lat' => -6.2088, 'lng' => 106.8456];
    private const MYQURAN = 'https://api.myquran.com/v2/sholat';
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
                'name' => trim((string) $user->prayer_city) !== ''
                    ? $this->displayCity((string) $user->prayer_city)
                    : sprintf('%.3f, %.3f', $lat, $lng),
                'region' => trim((string) $user->prayer_city) ?: null,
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

    /** "Kota Bandung" → "Bandung", "Kabupaten Badung" → "Badung". */
    public function displayCity(string $name): string
    {
        $v = preg_replace('/^(kota\s+administrasi|kota\s+adm\.?|kota|kabupaten|kab\.?)\s+/i', '', trim($name));

        return $v !== '' ? $v : trim($name);
    }

    /** Jadwal hari itu untuk lokasi dari [locationFor]. @return array<string, string> */
    public function timesFor(array $loc, Carbon $date): array
    {
        return $this->schedule($loc, $date)['times'];
    }

    /**
     * @return array{times: array<string, string>, source: string} jam lokal "HH:MM" per kunci NAMES
     */
    public function schedule(array $loc, Carbon $date): array
    {
        $cityId = !empty($loc['region']) ? $this->cityId((string) $loc['region']) : null;
        if ($cityId) {
            $month = $this->monthFromMyQuran($cityId, (int) $date->year, (int) $date->month);
            if ($month && isset($month[$date->toDateString()])) {
                return ['times' => $month[$date->toDateString()], 'source' => 'Kemenag RI (api.myquran.com)'];
            }
        }

        return [
            'times' => $this->times($date, $loc['lat'], $loc['lng'], $loc['tz'] ?? self::WIB),
            'source' => 'Perhitungan parameter Kemenag RI (Subuh 20°, Isya 18°)',
        ];
    }

    /**
     * Waktu sholat wajib berikutnya untuk kartu beranda (Terbit dilewati). Lewat Isya →
     * Subuh besok. `at` ISO-8601 dengan offset zona lokasi supaya app bisa hitung mundur.
     *
     * @return array{key: string, name: string, time: string, at: string, tz_label: string, location: string}
     */
    public function nextPrayer(User $user, ?Carbon $now = null): array
    {
        $loc = $this->locationFor($user);
        $tz = sprintf('%+03d:%02d', intdiv($loc['tz'], 60), abs($loc['tz']) % 60);
        $local = ($now ? $now->copy() : Carbon::now())->setTimezone($tz);

        foreach ([0, 1] as $addDays) {
            $date = $local->copy()->startOfDay()->addDays($addDays);
            $times = $this->timesFor($loc, $date);
            foreach (array_keys(self::NAMES) as $key) {
                if ($key === 'terbit' || empty($times[$key])) {
                    continue;
                }
                $at = Carbon::createFromFormat('Y-m-d H:i', $date->toDateString() . ' ' . $times[$key], $tz)->second(0);
                if ($at->gt($local)) {
                    return [
                        'key' => $key,
                        'name' => self::NAMES[$key],
                        'time' => $times[$key],
                        'at' => $at->toIso8601String(),
                        'tz_label' => $loc['tz_label'],
                        'location' => $loc['name'],
                    ];
                }
            }
        }

        throw new \RuntimeException('Jadwal sholat tidak tersedia.');
    }

    /** ID kab/kota myquran dari nama kota (cache selamanya; tidak ketemu → cache 1 hari). */
    private function cityId(string $name): ?string
    {
        $norm = strtoupper(trim(preg_replace('/\s+/', ' ', $name)));
        $key = 'prayer:city:' . md5($norm);
        $hit = Cache::get($key);
        if ($hit !== null) {
            return $hit ?: null;
        }

        $kind = preg_match('/^(KAB\.?|KABUPATEN)\s/', $norm) ? 'KAB.' : (str_starts_with($norm, 'KOTA ') ? 'KOTA' : null);
        $words = explode(' ', strtoupper($this->displayCity($norm)));

        $found = null;
        $failed = false;
        // "Jakarta Selatan" tidak ada → coba "Jakarta".
        while ($words && !$found) {
            $base = implode(' ', $words);
            try {
                $res = Http::timeout(8)->get(self::MYQURAN . '/kota/cari/' . rawurlencode(strtolower($base)));
                if (!$res->successful()) {
                    $failed = true;
                    break;
                }
                $list = collect($res->json('data') ?? []);
            } catch (\Throwable $e) {
                Log::warning('myquran kota gagal', ['error' => $e->getMessage()]);
                $failed = true;
                break;
            }
            $exact = fn ($k) => $list->first(fn ($c) => strtoupper((string) ($c['lokasi'] ?? '')) === "{$k} {$base}");
            $pick = ($kind ? $exact($kind) : null)
                ?? $exact('KOTA')
                ?? $exact('KAB.')
                ?? $list->first(fn ($c) => str_ends_with(strtoupper((string) ($c['lokasi'] ?? '')), " {$base}"))
                ?? $list->first();
            $found = $pick['id'] ?? null;
            array_pop($words);
        }

        if ($failed && !$found) {
            return null; // gangguan jaringan: jangan di-cache, coba lagi nanti
        }
        $found ? Cache::forever($key, (string) $found) : Cache::put($key, '', now()->addDay());

        return $found ? (string) $found : null;
    }

    /** @return array<string, array<string, string>>|null tanggal → jadwal */
    private function monthFromMyQuran(string $cityId, int $year, int $month): ?array
    {
        $key = sprintf('prayer:myquran:%s:%04d-%02d', $cityId, $year, $month);
        $hit = Cache::get($key);
        if ($hit !== null) {
            return $hit ?: null;
        }

        try {
            $res = Http::timeout(10)->get(sprintf('%s/jadwal/%s/%04d/%02d', self::MYQURAN, $cityId, $year, $month));
            $rows = $res->successful() ? ($res->json('data.jadwal') ?? []) : [];
        } catch (\Throwable $e) {
            Log::warning('myquran jadwal gagal', ['error' => $e->getMessage()]);
            $rows = [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (empty($row['date'])) {
                continue;
            }
            $day = [];
            foreach (array_keys(self::NAMES) as $k) {
                $day[$k] = substr((string) ($row[$k] ?? ''), 0, 5);
            }
            if (!in_array('', $day, true)) {
                $out[$row['date']] = $day;
            }
        }

        // Gagal → tandai 10 menit supaya scheduler per menit tidak membanjiri layanan.
        $out ? Cache::put($key, $out, now()->addDays(40)) : Cache::put($key, [], now()->addMinutes(10));

        return $out ?: null;
    }

    /**
     * Jadwal hitungan sendiri (cadangan), dibulatkan ke menit. Di-cache per lokasi & tanggal.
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

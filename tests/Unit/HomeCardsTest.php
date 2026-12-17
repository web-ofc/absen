<?php

namespace Tests\Unit;

use App\Models\Attendance;
use App\Models\User;
use App\Services\EmployeeDashboardService;
use App\Services\PrayerTimeService;
use Carbon\Carbon;
use Tests\TestCase;

/** Kartu beranda app: waktu sholat berikutnya & sesi kemarin yang belum pulang. */
class HomeCardsTest extends TestCase
{
    private function user(int $tz = 420, float $lng = 106.8456): User
    {
        // Tanpa nama kota → jadwal dihitung sendiri (tanpa panggilan ke myquran).
        return (new User())->forceFill([
            'id' => 1,
            'prayer_lat' => -6.2088,
            'prayer_lng' => $lng,
            'prayer_city' => null,
            'prayer_tz_offset' => $tz,
        ]);
    }

    private function next(string $wib, int $tz = 420, float $lng = 106.8456): array
    {
        return app(PrayerTimeService::class)
            ->nextPrayer($this->user($tz, $lng), Carbon::parse($wib, 'Asia/Jakarta'));
    }

    public function test_next_prayer_after_dzuhur_is_ashar(): void
    {
        $p = $this->next('2026-12-17 12:30');
        $this->assertSame('ashar', $p['key']);
        $this->assertSame('Ashar', $p['name']);
        $this->assertSame('WIB', $p['tz_label']);
        $this->assertStringStartsWith('2026-12-17T', $p['at']);
        $this->assertStringEndsWith('+07:00', $p['at']);
    }

    public function test_after_isya_next_is_tomorrow_subuh(): void
    {
        $p = $this->next('2026-12-17 21:00');
        $this->assertSame('subuh', $p['key']);
        $this->assertStringStartsWith('2026-12-18T', $p['at']);
    }

    public function test_terbit_is_skipped(): void
    {
        $p = $this->next('2026-12-17 05:00'); // setelah Subuh, sebelum/sesudah Terbit
        $this->assertSame('dzuhur', $p['key']);
    }

    public function test_wita_location_uses_local_clock(): void
    {
        // 23:30 WIB = 00:30 WITA tanggal 18 → Subuh tanggal 18 (WITA).
        $p = $this->next('2026-12-17 23:30', 480, 115.2);
        $this->assertSame('subuh', $p['key']);
        $this->assertSame('WITA', $p['tz_label']);
        $this->assertStringStartsWith('2026-12-18T', $p['at']);
        $this->assertStringEndsWith('+08:00', $p['at']);
    }

    public function test_previous_open_session_rules(): void
    {
        $svc = app(EmployeeDashboardService::class);
        $now = Carbon::parse('2026-12-17 09:00', 'Asia/Jakarta');
        $user = $this->user();
        $att = fn (?string $in, ?string $out = null) => (new Attendance())->forceFill(['time_in' => $in, 'time_out' => $out]);

        $this->assertNull($svc->previousOpenSession($user, null, $now));
        // Sudah pulang.
        $this->assertNull($svc->previousOpenSession($user, $att('2026-12-16 08:00', '2026-12-16 17:00'), $now));
        // Sesi hari ini bukan "kemarin".
        $this->assertNull($svc->previousOpenSession($user, $att('2026-12-17 08:00'), $now));
        // Lebih dari 36 jam lalu sudah tidak ditampilkan.
        $this->assertNull($svc->previousOpenSession($user, $att('2026-12-15 08:00'), $now));
    }
}

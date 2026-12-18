<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PrayerTimeService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Jadwal sholat & sinkron lokasi (khusus karyawan beragama Islam). */
class PrayerApiController extends Controller
{
    public function __construct(private readonly PrayerTimeService $prayer)
    {
    }

    /**
     * GET /api/v1/mobile/prayer-times — jadwal hari ini (tanggal lokal sesuai zona waktu).
     * `upcoming` = 10 hari ke depan, dipakai app untuk memasang pengingat di HP.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$this->prayer->isMuslim($user)) {
            return $this->forbidden();
        }

        return $this->payload($user);
    }

    /**
     * POST /api/v1/mobile/prayer-location — app mengirim lokasi terakhir (GPS menyala).
     * Body: latitude, longitude, city?, tz_offset? (menit dari UTC, mis. 420).
     */
    public function syncLocation(Request $request)
    {
        $user = $request->user();
        if (!$this->prayer->isMuslim($user)) {
            return $this->forbidden();
        }

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'city' => ['nullable', 'string', 'max:100'],
            'tz_offset' => ['nullable', 'integer', 'between:-720,840'],
            'is_mocked' => ['nullable', 'boolean'],
        ]);

        if (!empty($data['is_mocked'])) {
            return response()->json([
                'success' => false,
                'message' => 'Lokasi palsu terdeteksi. Matikan aplikasi pengubah lokasi lalu coba lagi.',
                'error_code' => 'MOCK_LOCATION',
            ], 422);
        }

        $this->prayer->saveLocation(
            $user,
            (float) $data['latitude'],
            (float) $data['longitude'],
            $data['city'] ?? null,
            isset($data['tz_offset']) ? (int) $data['tz_offset'] : null,
        );

        return $this->payload($user->refresh(), 'Lokasi jadwal sholat diperbarui.');
    }

    private function payload($user, string $message = 'OK')
    {
        $loc = $this->prayer->locationFor($user);
        $now = Carbon::now('UTC')->addMinutes($loc['tz']);
        $schedule = $this->prayer->schedule($loc, $now);
        $times = $schedule['times'];

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'date' => $now->toDateString(),
                'local_time' => $now->format('H:i:s'),
                'location' => $loc['name'],
                'tz_offset' => $loc['tz'],
                'tz_label' => $loc['tz_label'],
                'location_updated_at' => $loc['updated_at'],
                'is_fallback' => $loc['fallback'],
                'method' => $schedule['source'],
                'times' => collect(PrayerTimeService::NAMES)
                    ->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'time' => $times[$key]])
                    ->values(),
                'upcoming' => collect(range(0, 9))->map(function ($i) use ($loc, $now) {
                    $date = $now->copy()->startOfDay()->addDays($i);

                    return ['date' => $date->toDateString(), 'times' => $this->prayer->timesFor($loc, $date)];
                }),
            ],
        ]);
    }

    private function forbidden()
    {
        return response()->json(['success' => false, 'message' => 'Fitur waktu sholat tidak tersedia untuk akun ini.'], 403);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PrayerTimeService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PrayerApiController extends Controller
{
    public function __construct(private readonly PrayerTimeService $prayer)
    {
    }

    /**
     * GET /api/v1/mobile/prayer-times?date=2026-12-11
     * Hanya untuk karyawan beragama Islam.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$this->prayer->isMuslim($user)) {
            return response()->json(['success' => false, 'message' => 'Fitur waktu sholat tidak tersedia untuk akun ini.'], 403);
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', (string) $request->query('date', Carbon::now('Asia/Jakarta')->toDateString()), 'Asia/Jakarta');
        } catch (\Throwable) {
            $date = Carbon::now('Asia/Jakarta');
        }

        $loc = $this->prayer->locationFor($user);
        $times = $this->prayer->times($date, $loc['lat'], $loc['lng']);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'date' => $date->toDateString(),
                'location' => $loc['name'],
                'method' => 'Kemenag RI (Subuh 20°, Isya 18°, ihtiyat 2 menit)',
                'times' => collect(PrayerTimeService::NAMES)
                    ->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'time' => $times[$key]])
                    ->values(),
            ],
        ]);
    }
}

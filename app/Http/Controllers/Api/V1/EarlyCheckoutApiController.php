<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AttendanceMobileService;
use Illuminate\Http\Request;

/**
 * Checkout lebih awal dengan wajah: izin pulang cepat (IPC) atau cuti setengah hari
 * yang sudah disetujui untuk hari ini. Setara menu "Checkout Izin Pulang Cepat" dan
 * "Checkout Cuti 1/2 Hari" di web.
 */
class EarlyCheckoutApiController extends Controller
{
    public function __construct(private readonly AttendanceMobileService $attendanceService)
    {
    }

    /**
     * POST /api/v1/mobile/attendance/early-checkout
     */
    public function store(Request $request)
    {
        $request->validate([
            'kind' => ['required', 'in:early_leave,half_day'],
            'attendance_token' => ['required', 'string'],
            'face_descriptor' => ['required', 'array', 'min:' . config('face.mobile_min_dimensions'), 'max:' . config('face.mobile_max_dimensions')],
            'face_descriptor.*' => ['required', 'numeric'],
            'liveness_verified' => ['required', 'boolean'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'accuracy' => ['nullable', 'numeric'],
            'photo_file' => ['nullable', 'image', 'max:4096'],
            'photo' => ['nullable', 'string'],
        ]);

        $result = $this->attendanceService->submitEarlyCheckout(
            $request->user(),
            (string) $request->input('kind'),
            $request->only(['attendance_token', 'face_descriptor', 'liveness_verified', 'latitude', 'longitude', 'accuracy', 'photo', 'is_mocked']),
            $request->file('photo_file')
        );

        $status = $result['http_status'] ?? 200;
        unset($result['http_status']);

        return response()->json($result, $status);
    }
}

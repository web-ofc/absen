<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\AttendanceMobileService;
use App\Services\FaceMobileService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceApiController extends Controller
{
    public function __construct(
        private readonly AttendanceMobileService $attendanceService,
        private readonly FaceMobileService $faceService
    )
    {
    }

    /**
     * GET /api/v1/mobile/attendance/config
     */
    public function config(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->attendanceService->getConfig($request->user()),
        ]);
    }

    /**
     * POST /api/v1/mobile/attendance/face-enrollment
     * Disimpan sebagai pending; wajah aktif baru berubah setelah HR menyetujui di web.
     */
    public function enrollFace(Request $request)
    {
        $min = (int) config('face.mobile_min_dimensions');
        $max = (int) config('face.mobile_max_dimensions');
        $validated = $request->validate([
            'descriptor' => ['required', 'array', "min:{$min}", "max:{$max}"],
            'descriptor.*' => ['required', 'numeric'],
            'photo_file' => ['required', 'image', 'max:4096'],
        ]);

        $data = $this->faceService->enroll($request->user(), $validated['descriptor'], $request->file('photo_file'));

        return response()->json([
            'success' => true,
            'message' => $data['face_mobile_status'] === 'approved'
                ? 'Wajah berhasil didaftarkan. Anda sudah bisa absen dari aplikasi.'
                : 'Data wajah terkirim dan menunggu persetujuan HR.',
            'data' => $data,
        ]);
    }

    /**
     * POST /api/v1/mobile/attendance/token
     */
    public function issueToken(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Token verifikasi diterbitkan.',
            'data' => $this->attendanceService->issueToken($request->user()),
        ]);
    }

    /**
     * POST /api/v1/mobile/attendance/submit
     */
    public function submit(Request $request)
    {
        $request->validate([
            'type' => ['required', 'in:in,out'],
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

        $result = $this->attendanceService->submit(
            $request->user(),
            $request->only(['type', 'attendance_token', 'face_descriptor', 'liveness_verified', 'latitude', 'longitude', 'accuracy', 'photo']),
            $request->file('photo_file')
        );

        $status = $result['http_status'] ?? 200;
        unset($result['http_status']);

        return response()->json($result, $status);
    }

    /**
     * GET /api/v1/mobile/attendance/history?month=2026-12&filter=semua
     */
    public function history(Request $request)
    {
        $user = $request->user();
        $tz = 'Asia/Jakarta';
        $monthParam = (string) $request->query('month', Carbon::now($tz)->format('Y-m'));
        $filter = (string) $request->query('filter', 'semua');

        try {
            $baseMonth = Carbon::createFromFormat('Y-m', $monthParam, $tz)->startOfMonth();
        } catch (\Throwable $e) {
            $baseMonth = Carbon::now($tz)->startOfMonth();
        }

        $startDt = $baseMonth->copy()->startOfDay();
        $endDt = $baseMonth->copy()->endOfMonth()->endOfDay();
        $startDate = $baseMonth->toDateString();
        $endDate = $baseMonth->copy()->endOfMonth()->toDateString();

        $workSchedule = $user->work_schedule_id
            ? DB::table('work_schedules')->where('id', $user->work_schedule_id)->first(['start_time', 'end_time'])
            : null;

        $attendances = Attendance::where('user_id', $user->id)
            ->whereBetween('time_in', [$startDt, $endDt])
            ->orderByDesc('time_in')
            ->get(['id', 'time_in', 'time_out', 'check_in_lat', 'check_in_lng']);

        $items = [];
        $lateCount = 0;

        foreach ($attendances as $att) {
            $in = Carbon::parse($att->time_in, $tz);
            $out = $att->time_out ? Carbon::parse($att->time_out, $tz) : null;
            $isLate = false;
            $minutesLate = 0;

            if ($workSchedule && !$user->can_anytime && $workSchedule->start_time) {
                $schedStart = Carbon::parse($in->toDateString() . ' ' . $workSchedule->start_time, $tz);
                if ($in->gt($schedStart)) {
                    $isLate = true;
                    $minutesLate = $in->diffInMinutes($schedStart);
                    $lateCount++;
                }
            }

            $status = !$out ? 'berjalan' : ($isLate ? 'terlambat' : 'tepat_waktu');

            $items[] = [
                'date' => $in->toDateString(),
                'type' => 'attendance',
                'time_in' => $in->format('H:i'),
                'time_out' => $out ? $out->format('H:i') : null,
                'status' => $status,
                'minutes_late' => $minutesLate,
                'label' => !$out ? 'Berjalan' : ($isLate ? "Telat {$minutesLate} menit" : 'Tepat Waktu'),
            ];
        }

        $cutiCount = 0;
        $sakitCount = 0;
        if ($user->karyawan_id) {
            $cutis = DB::table('pengajuan_cutis as pc')
                ->leftJoin('cutis as c', 'c.id', '=', 'pc.cuti_id')
                ->where('pc.karyawan_id', $user->karyawan_id)
                ->where('pc.status', 'approved')
                ->where('pc.start_date', '<=', $endDate)
                ->where('pc.end_date', '>=', $startDate)
                ->get(['pc.start_date', 'pc.end_date', 'c.kategori_cuti']);

            foreach ($cutis as $c) {
                $cutiCount += Carbon::parse($c->start_date)->diffInDays(Carbon::parse($c->end_date)) + 1;
                $items[] = [
                    'date' => $c->start_date,
                    'end_date' => $c->end_date,
                    'type' => 'cuti',
                    'time_in' => null,
                    'time_out' => null,
                    'status' => 'cuti',
                    'minutes_late' => 0,
                    'label' => $c->kategori_cuti ?? 'Cuti',
                ];
            }

            $sakits = DB::table('pengajuan_sakits')
                ->where('karyawan_id', $user->karyawan_id)
                ->where('status', 'approved')
                ->where('start_date', '<=', $endDate)
                ->where('end_date', '>=', $startDate)
                ->get(['start_date', 'end_date']);

            foreach ($sakits as $s) {
                $sakitCount += Carbon::parse($s->start_date)->diffInDays(Carbon::parse($s->end_date)) + 1;
                $items[] = [
                    'date' => $s->start_date,
                    'end_date' => $s->end_date,
                    'type' => 'sakit',
                    'time_in' => null,
                    'time_out' => null,
                    'status' => 'sakit',
                    'minutes_late' => 0,
                    'label' => 'Izin Sakit',
                ];
            }
        }

        usort($items, fn ($a, $b) => strcmp($b['date'], $a['date']));

        if ($filter === 'hadir') {
            $items = array_values(array_filter($items, fn ($i) => $i['type'] === 'attendance'));
        } elseif ($filter === 'terlambat') {
            $items = array_values(array_filter($items, fn ($i) => $i['status'] === 'terlambat'));
        } elseif ($filter === 'cuti_sakit') {
            $items = array_values(array_filter($items, fn ($i) => in_array($i['type'], ['cuti', 'sakit'], true)));
        }

        $lupaOutCount = (int) DB::table('v_lupa_checkout')
            ->where('user_id', $user->id)
            ->where('bulan', $baseMonth->month)
            ->where('tahun', $baseMonth->year)
            ->where('is_lupa_checkout', 1)
            ->count();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'month' => $baseMonth->format('Y-m'),
                'summary' => [
                    'hadir' => $attendances->count(),
                    'sakit' => $sakitCount,
                    'cuti' => $cutiCount,
                    'late' => $lateCount,
                    'lupa_checkout' => $lupaOutCount,
                ],
                'items' => $items,
            ],
        ]);
    }
}

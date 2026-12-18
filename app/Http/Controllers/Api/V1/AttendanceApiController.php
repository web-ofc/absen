<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\AttendanceMobileService;
use App\Services\FaceMobileService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
            $request->only(['type', 'attendance_token', 'face_descriptor', 'liveness_verified', 'latitude', 'longitude', 'accuracy', 'photo', 'is_mocked']),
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
        // App >= 1.0.17 minta baris WFH; app lama tidak mengenal tipe ini.
        $withWfh = $request->boolean('with_wfh');
        $fileUrl = fn (?string $p) => $p
            ? (str_starts_with($p, 'http') ? $p : Storage::disk('public')->url(ltrim($p, '/')))
            : null;
        $point = fn ($lat, $lng) => is_numeric($lat) && is_numeric($lng)
            ? ['lat' => (float) $lat, 'lng' => (float) $lng]
            : null;
        $atasanNames = [];
        $atasanName = function ($id) use (&$atasanNames) {
            if (!$id) {
                return null;
            }
            return $atasanNames[$id] ??= DB::table('karyawans')->where('id', $id)->value('nama_lengkap');
        };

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
        // Jadwal khusus (Ramadan, dll.) yang berlaku di bulan ini, sama dengan aturan saat absen.
        $overrides = $user->work_schedule_id
            ? DB::table('schedule_overrides')
                ->where('work_schedule_id', $user->work_schedule_id)
                ->where('is_active', true)
                ->where('start_date', '<=', $endDate)
                ->where('end_date', '>=', $startDate)
                ->get(['start_date', 'end_date', 'override_start_time', 'override_end_time'])
            : collect();
        $scheduleOn = function (string $date) use ($workSchedule, $overrides) {
            $o = $overrides->first(fn ($x) => $x->start_date <= $date && $x->end_date >= $date);
            return [
                $o && $o->override_start_time ? $o->override_start_time : ($workSchedule->start_time ?? null),
                $o && $o->override_end_time ? $o->override_end_time : ($workSchedule->end_time ?? null),
            ];
        };

        $attendances = Attendance::where('user_id', $user->id)
            ->whereBetween('time_in', [$startDt, $endDt])
            ->orderByDesc('time_in')
            ->get(['id', 'time_in', 'time_out', 'photo_in', 'photo_out', 'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng', 'note_late']);

        $items = [];
        $lateCount = 0;

        foreach ($attendances as $att) {
            $in = Carbon::parse($att->time_in, $tz);
            $out = $att->time_out ? Carbon::parse($att->time_out, $tz) : null;
            $isLate = false;
            $minutesLate = 0;

            [$dayStart, $dayEnd] = $scheduleOn($in->toDateString());
            if ($workSchedule && !$user->can_anytime && $dayStart) {
                $schedStart = Carbon::parse($in->toDateString() . ' ' . $dayStart, $tz);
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
                // Detail (tambahan 10 Des 2026, untuk lembar detail di app)
                'id' => $att->id,
                'photo_in_url' => $fileUrl($att->photo_in),
                'photo_out_url' => $fileUrl($att->photo_out),
                'location_in' => $point($att->check_in_lat, $att->check_in_lng),
                'location_out' => $point($att->check_out_lat, $att->check_out_lng),
                'worked_minutes' => $out ? (int) $in->diffInMinutes($out) : null,
                'schedule' => $workSchedule && $dayStart
                    ? substr($dayStart, 0, 5) . ($dayEnd ? '–' . substr($dayEnd, 0, 5) : '')
                    : null,
                'note' => $att->note_late ?: null,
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
                ->get(['pc.id', 'pc.start_date', 'pc.end_date', 'c.kategori_cuti', 'c.is_half_day', 'pc.alasan_cuti', 'pc.atasan_id', 'pc.approved_at', 'pc.note_approval']);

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
                    'id' => $c->id,
                    'days' => Carbon::parse($c->start_date)->diffInDays(Carbon::parse($c->end_date)) + 1,
                    'is_half_day' => (bool) $c->is_half_day,
                    'reason' => $c->alasan_cuti,
                    'approver' => $atasanName($c->atasan_id),
                    'approved_at' => $c->approved_at,
                    'note' => $c->note_approval,
                ];
            }

            $sakits = DB::table('pengajuan_sakits')
                ->where('karyawan_id', $user->karyawan_id)
                ->where('status', 'approved')
                ->where('start_date', '<=', $endDate)
                ->where('end_date', '>=', $startDate)
                ->get(['id', 'start_date', 'end_date', 'tanggal_efektif', 'upload', 'atasan_id', 'approved_at', 'catatan_approval']);

            foreach ($sakits as $s) {
                $sakitDays = count(\App\Models\PengajuanSakit::datesOf($s->tanggal_efektif, $s->start_date, $s->end_date));
                $sakitCount += $sakitDays;
                $items[] = [
                    'date' => $s->start_date,
                    'end_date' => $s->end_date,
                    'type' => 'sakit',
                    'time_in' => null,
                    'time_out' => null,
                    'status' => 'sakit',
                    'minutes_late' => 0,
                    'label' => 'Izin Sakit',
                    'id' => $s->id,
                    'days' => $sakitDays,
                    'document_url' => $fileUrl($s->upload),
                    'approver' => $atasanName($s->atasan_id),
                    'approved_at' => $s->approved_at,
                    'note' => $s->catatan_approval,
                ];
            }
        }

        $wfhCount = 0;
        if ($withWfh && $user->karyawan_id) {
            $wfhs = DB::table('pengajuan_work_from_homes')
                ->where('karyawan_id', $user->karyawan_id)
                ->whereBetween('date', [$startDate, $endDate])
                ->get(['id', 'date', 'alasan', 'upload', 'created_at']);
            foreach ($wfhs as $w) {
                $wfhCount++;
                $date = Carbon::parse($w->date, $tz);
                $items[] = [
                    'date' => $date->toDateString(),
                    'type' => 'wfh',
                    'time_in' => $w->created_at ? Carbon::parse($w->created_at)->setTimezone($tz)->format('H:i') : null,
                    'time_out' => null,
                    'status' => 'wfh',
                    'minutes_late' => 0,
                    'label' => 'Kerja dari rumah',
                    'id' => $w->id,
                    'reason' => $w->alasan,
                    'document_url' => $fileUrl($w->upload),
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
        } elseif ($filter === 'wfh') {
            $items = array_values(array_filter($items, fn ($i) => $i['type'] === 'wfh'));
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
                    'wfh' => $wfhCount,
                ],
                'items' => $items,
            ],
        ]);
    }
}

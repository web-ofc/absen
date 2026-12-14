<?php

namespace App\Http\Controllers;

use App\Support\WorkHours;
use App\Models\Attendance;
use App\Models\Geozone;
use App\Models\User;
use App\Services\FaceRecognitionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class AttendanceController extends Controller
{
    /**
     * 🔐 Berapa lama token verifikasi wajah berlaku (detik).
     * Frontend memakai durasi lock sedikit di bawah ini (55 detik).
     */
    private const TOKEN_TTL_SECONDS = 60;

    /**
     * 📍 Akurasi GPS maksimal yang diterima (meter).
     * Catatan: laptop/PC tanpa GPS (lokasi dari WiFi/IP) akurasinya bisa ratusan
     * sampai ribuan meter. Kalau karyawan absen pakai laptop, naikkan angka ini.
     */
    private const MAX_GPS_ACCURACY_METERS = 300;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-attendances')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }

    public function profile()
    {
        $user = Auth::user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'can_attend_anywhere' => $user->can_attend_anywhere,
            // 🔐 Hanya descriptor milik user sendiri (menggantikan /api/users yang mengirim descriptor semua karyawan)
            'face_descriptor' => $user->face_descriptor,
            'geozones' => $user->can_attend_anywhere
                ? Geozone::where('is_active', true)->get()
                : $user->geozones()->where('is_active', true)->get(),
        ]);
    }

    /**
     * 🔐 Terbitkan token sekali pakai saat wajah user berhasil di-lock.
     * Token berlaku TOKEN_TTL_SECONDS detik dan hanya bisa dipakai satu kali.
     */
    public function issueToken(Request $request)
    {
        $user = $request->user();
        $token = Str::random(40);

        // Satu user hanya punya satu token aktif; token lama otomatis tertimpa
        Cache::put(
            $this->tokenCacheKey($user->id),
            $token,
            now()->addSeconds(self::TOKEN_TTL_SECONDS)
        );

        return response()->json([
            'token' => $token,
            'expires_in' => self::TOKEN_TTL_SECONDS,
        ]);
    }

    /**
     * Boleh absen di mana saja HARI INI kalau salah satu terpenuhi:
     * - flag can_attend_anywhere di akun, atau
     * - punya jadwal WFH yang berlaku hari ini, atau
     * - punya pengajuan luar zona (outside_zones) yang sudah approved untuk hari ini.
     */
    private function canAttendAnywhereToday(User $user): bool
    {
        return (bool) $user->can_attend_anywhere
            || $user->hasWFHScheduleToday()
            || $user->hasOutsideZonecheduleToday();
    }

    private function tokenCacheKey($userId): string
    {
        return "attendance_token:{$userId}";
    }

    /**
     * 🔐 Validasi bahwa submit ini "segar":
     * - token sekali pakai masih berlaku (lock wajah tidak ditahan lama)
     * - GPS wajib dikirim untuk user non-anywhere, dengan akurasi wajar
     *
     * Return null kalau lolos, atau JsonResponse kalau gagal.
     */
    private function validateFreshSubmission(Request $request, User $user, bool $skipLocationCheck = false)
    {
        // pull() = ambil sekaligus hapus → token tidak bisa dipakai ulang
        $cachedToken = Cache::pull($this->tokenCacheKey($user->id));

        if (!$cachedToken || !hash_equals($cachedToken, (string) $request->input('attendance_token'))) {
            \Log::warning('Attendance token invalid/expired', [
                'user_id' => $user->id,
                'has_cached_token' => (bool) $cachedToken,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'message' => 'Sesi verifikasi wajah sudah kedaluwarsa. Silakan scan wajah ulang.',
                'error_code' => 'TOKEN_EXPIRED',
            ], 422);
        }

        if (!$skipLocationCheck && !$user->can_attend_anywhere) {
            // GPS WAJIB, tidak bisa dilewati dengan menghapus latitude/longitude
            if (!is_numeric($request->input('latitude')) || !is_numeric($request->input('longitude'))) {
                return response()->json([
                    'message' => 'Lokasi GPS wajib diaktifkan untuk absen.',
                    'error_code' => 'GPS_REQUIRED',
                ], 422);
            }

            // Tolak lokasi yang terlalu kasar
            $accuracy = is_numeric($request->input('accuracy'))
                ? (float) $request->input('accuracy')
                : INF;

            if ($accuracy > self::MAX_GPS_ACCURACY_METERS) {
                \Log::info('Attendance rejected: GPS accuracy too low', [
                    'user_id' => $user->id,
                    'accuracy' => $request->input('accuracy'),
                ]);

                return response()->json([
                    'message' => is_finite($accuracy)
                        ? 'Akurasi lokasi terlalu rendah (±' . round($accuracy) . ' m, batas ' . self::MAX_GPS_ACCURACY_METERS . ' m). '
                            . 'Di laptop pastikan WiFi menyala; di HP aktifkan GPS akurasi tinggi, lalu coba lagi.'
                        : 'Akurasi GPS tidak terbaca. Aktifkan GPS lalu coba lagi.',
                    'error_code' => 'GPS_INACCURATE',
                ], 422);
            }
        }

        return null;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
    }

    public function mapsTracking(Request $request)
    {
        $date = $request->get('date', Carbon::today()->format('Y-m-d'));

        // Ambil data attendance hari ini yang sudah check in
        $attendances = Attendance::with('user')
            ->whereDate('time_in', $date)
            ->whereNotNull('time_in')
            ->whereNotNull('check_in_lat')
            ->whereNotNull('check_in_lng')
            ->get()
            ->map(function ($attendance) {
                return [
                    'id' => $attendance->id,
                    'user_name' => $attendance->user->name,
                    'user_email' => $attendance->user->email,
                    'time_in' => Carbon::parse($attendance->time_in)->format('H:i'),
                    'time_out' => $attendance->time_out ? Carbon::parse($attendance->time_out)->format('H:i') : '-',
                    'lat' => $attendance->check_in_lat,
                    'lng' => $attendance->check_in_lng,
                    'photo_in' => $attendance->photo_in ? asset('storage/' . $attendance->photo_in) : null,
                ];
            });

        return view('dashboard.dashboard-admin.maps-tracking.check-in', compact('attendances', 'date'));
    }

    public function createAnywhere()
    {
        // Load user dengan work schedule
        $user = Auth::user()->load('workSchedule');

        // Ambil attendance hari ini
        $today = Carbon::today('Asia/Jakarta');
        $lastAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('time_in', $today)
            ->latest('time_in')
            ->first();

        $predictedTimeOut = null;
        $requiredHours = WorkHours::required(
            $user,
            $lastAttendance ? Carbon::parse($lastAttendance->time_in, 'Asia/Jakarta') : Carbon::now('Asia/Jakarta')
        );

        if ($lastAttendance && is_null($lastAttendance->time_out)) {
            $timeIn = Carbon::parse($lastAttendance->time_in, 'Asia/Jakarta');
            $todayStr = $timeIn->toDateString(); // pakai tanggal time_in, bukan hari ini

            $hours = floor($requiredHours);
            $minutes = ($requiredHours - $hours) * 60;

            $predictedCheckout = $timeIn->copy()
                ->addHours($hours)
                ->addMinutes($minutes);

            // Cek override untuk end_time
            $activeOverride = $user->work_schedule_id
                ? DB::table('schedule_overrides')
                    ->where('work_schedule_id', $user->work_schedule_id)
                    ->where('start_date', '<=', $todayStr)
                    ->where('end_date', '>=', $todayStr)
                    ->where('is_active', true)
                    ->first()
                : null;

            if ($user->workSchedule) {
                $schedule = $user->workSchedule;

                $effectiveEndTime = ($activeOverride && $activeOverride->override_end_time)
                    ? $activeOverride->override_end_time
                    : $schedule->end_time;

                $scheduleEndTime = Carbon::parse(
                    $todayStr . ' ' . $effectiveEndTime,
                    'Asia/Jakarta'
                );

                if ($schedule->cross_midnight && $schedule->end_time_next_day > 0) {
                    $scheduleEndTime->addDays($schedule->end_time_next_day);
                }

                if ($scheduleEndTime->gt($predictedCheckout)) {
                    $predictedCheckout = $scheduleEndTime;
                }
            }

            $predictedTimeOut = $predictedCheckout->format('H:i');

            if ($predictedCheckout->isNextDay($timeIn)) {
                $predictedTimeOut .= ' (besok)';
            }
        }

        return view('pages.recognition.recognition-can-anyware', compact(
            'lastAttendance',
            'predictedTimeOut',
            'requiredHours'
        ));
    }

    public function storeAnywhere(Request $request)
    {
        $authenticatedUser = $request->user();
        $serverTime = Carbon::now('Asia/Jakarta');
        $today = $serverTime->toDateString();
        $image = $request->photo;
        $userLat = $request->latitude ?? null;
        $userLon = $request->longitude ?? null;

        // Validasi nama dengan user yang login
        $detectedUserName = $request->name;

        \Log::info('Anywhere Attendance submission debug', [
            'authenticated_user' => $authenticatedUser->name,
            'detected_name_from_client' => $detectedUserName,
            'confidence' => $request->confidence ?? 'not_provided',
            'timestamp' => $serverTime
        ]);

        if ($detectedUserName !== $authenticatedUser->name) {
            \Log::warning('Security Alert: User attempting to use different face', [
                'authenticated_user_id' => $authenticatedUser->id,
                'authenticated_user_name' => $authenticatedUser->name,
                'detected_face_name' => $detectedUserName,
                'ip_address' => $request->ip(),
                'timestamp' => $serverTime
            ]);

            return response()->json([
                'message' => 'Security Error: Face detected does not match your account.',
                'error_code' => 'FACE_MISMATCH'
            ], 403);
        }

        $targetUser = User::where('name', $detectedUserName)->first();

        if (!$targetUser || $targetUser->id !== $authenticatedUser->id) {
            return response()->json([
                'message' => 'Critical security error. This incident has been logged.',
                'error_code' => 'CRITICAL_MISMATCH'
            ], 403);
        }

        if (!$authenticatedUser->face_descriptor) {
            return response()->json([
                'message' => 'Your face is not registered. Please contact administrator.',
                'error_code' => 'FACE_NOT_REGISTERED'
            ], 400);
        }

        // 🔐 Endpoint ini melewati cek zona, jadi HANYA boleh dipakai user dengan izin absen di mana saja.
        // Tanpa ini, user biasa bisa menghindari geozone dengan mengirim absen ke /store-anywhere.
        if (!$this->canAttendAnywhereToday($authenticatedUser)) {
            \Log::warning('Security Alert: non-anywhere user hit storeAnywhere', [
                'user_id' => $authenticatedUser->id,
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'message' => 'Anda tidak memiliki izin absen di luar kantor hari ini (tidak ada jadwal WFH atau pengajuan luar zona yang disetujui). Gunakan halaman absen biasa.',
                'error_code' => 'ANYWHERE_NOT_ALLOWED'
            ], 403);
        }

        // 🔐 Token sekali pakai (lock wajah tidak bisa ditahan lama).
        // Cek GPS & akurasi dilewati karena user punya izin absen di mana saja hari ini.
        if ($error = $this->validateFreshSubmission($request, $authenticatedUser, true)) {
            return $error;
        }

        $attendanceToday = Attendance::where('user_id', $authenticatedUser->id)
            ->whereDate('time_in', $today)
            ->first();

        $lastAttendance = Attendance::where('user_id', $authenticatedUser->id)
            ->latest()
            ->first();

        $decodeBase64 = function ($image) {
            $image = preg_replace('/^data:image\/\w+;base64,/', '', $image);
            $image = str_replace(' ', '+', $image);
            return base64_decode($image);
        };

        // ======== ABSEN MASUK ========
        if ($request->type === 'in') {
            if ($lastAttendance && !$lastAttendance->time_out) {
                return response()->json([
                    'message' => 'Anda belum checkout dari absen sebelumnya.',
                    'error_code' => 'PENDING_CHECKOUT'
                ], 422);
            }

            if ($attendanceToday) {
                return response()->json([
                    'message' => 'Anda sudah melakukan absen masuk hari ini.',
                    'error_code' => 'ALREADY_CHECKED_IN'
                ], 422);
            }

            $actualTimeIn = $serverTime;
            $status = 'on_time';
            $minutesLate = 0;

            $activeOverride = null;
            if ($authenticatedUser->work_schedule_id) {
                $activeOverride = DB::table('schedule_overrides')
                    ->where('work_schedule_id', $authenticatedUser->work_schedule_id)
                    ->where('start_date', '<=', $today)
                    ->where('end_date', '>=', $today)
                    ->where('is_active', true)
                    ->first();
            }

            if ($authenticatedUser->workSchedule) {
                $schedule = $authenticatedUser->workSchedule;
                $effectiveStartTime = $activeOverride
                    ? $activeOverride->override_start_time
                    : $schedule->start_time;

                $scheduleStart = Carbon::parse($today . ' ' . $effectiveStartTime, 'Asia/Jakarta');

                if ($serverTime->lt($scheduleStart)) {
                    $actualTimeIn = $scheduleStart;
                    $status = 'early';

                    \Log::info('Early check-in adjusted to schedule start (anywhere)', [
                        'user_id' => $authenticatedUser->id,
                        'actual_time' => $serverTime->format('H:i:s'),
                        'adjusted_to' => $scheduleStart->format('H:i:s'),
                        'schedule_name' => $schedule->name
                    ]);
                } else {
                    $actualTimeIn = $serverTime;
                    $minutesLate = $serverTime->diffInMinutes($scheduleStart);
                    $status = 'late';

                    \Log::info('Late check-in recorded (anywhere)', [
                        'user_id' => $authenticatedUser->id,
                        'scheduled_time' => $scheduleStart->format('H:i:s'),
                        'actual_time' => $serverTime->format('H:i:s'),
                        'minutes_late' => $minutesLate,
                        'schedule_name' => $schedule->name
                    ]);
                }
            } else {
                \Log::info('Check-in without schedule (anywhere)', [
                    'user_id' => $authenticatedUser->id,
                    'actual_time' => $serverTime->format('H:i:s')
                ]);
            }

            try {
                $imageName = 'attendance/in/' . uniqid() . '.jpg';
                Storage::disk('public')->put($imageName, $decodeBase64($image));

                $attendance = Attendance::create([
                    'user_id'      => $authenticatedUser->id,
                    'time_in'      => $actualTimeIn,
                    'photo_in'     => $imageName,
                    'check_in_lat' => $userLat,
                    'check_in_lng' => $userLon,
                ]);

                \App\Services\UserContextCacheService::forgetForUser($authenticatedUser->id);
                $this->broadcastAttendanceEvent($authenticatedUser, 'in', $attendance, $status, (int) $minutesLate, 'anywhere');

                \Log::info('Successful check-in (anywhere)', [
                    'user_id' => $authenticatedUser->id,
                    'user_name' => $authenticatedUser->name,
                    'attendance_id' => $attendance->id,
                    'status' => $status,
                    'minutes_late' => $minutesLate,
                    'recorded_time' => $actualTimeIn->format('Y-m-d H:i:s'),
                    'actual_scan_time' => $serverTime->format('Y-m-d H:i:s'),
                    'location' => $userLat && $userLon ? "$userLat,$userLon" : 'No GPS'
                ]);

                $message = 'Berhasil absen masuk!';
                $additionalInfo = [];

                if ($status === 'early') {
                    $additionalInfo['note'] = 'Anda datang lebih awal. Absen dicatat pada jam kerja: ' . $actualTimeIn->format('H:i');
                } elseif ($status === 'late') {
                    $additionalInfo['note'] = 'Anda terlambat ' . $minutesLate . ' menit';
                    $additionalInfo['minutes_late'] = $minutesLate;
                }

                return response()->json([
                    'message' => $message,
                    'attendance' => $attendance,
                    'user' => $authenticatedUser->name,
                    'status' => $status,
                    'recorded_time' => $actualTimeIn->format('H:i:s'),
                    ...$additionalInfo
                ]);
            } catch (\Exception $e) {
                \Log::error('Check-in failed (anywhere)', [
                    'user_id' => $authenticatedUser->id,
                    'error' => $e->getMessage(),
                    'timestamp' => $serverTime
                ]);

                return response()->json([
                    'message' => 'Failed to save attendance. Please try again.',
                    'error_code' => 'SAVE_FAILED'
                ], 500);
            }
        }

        // ======== ABSEN PULANG ========
        if ($request->type === 'out') {
            if (!$lastAttendance) {
                return response()->json([
                    'message' => 'Belum ada absen masuk',
                    'error_code' => 'NO_CHECK_IN'
                ], 422);
            }

            if ($lastAttendance->time_out) {
                return response()->json([
                    'message' => 'Sudah absen pulang',
                    'error_code' => 'ALREADY_CHECKED_OUT'
                ], 422);
            }

            $jamKerja = Carbon::parse($lastAttendance->time_in, 'Asia/Jakarta')
                ->floatDiffInHours($serverTime);

            $requiredHours = WorkHours::required(
                $authenticatedUser,
                Carbon::parse($lastAttendance->time_in, 'Asia/Jakarta')
            );

            // Toleransi 0.01 jam (36 detik) untuk menghindari masalah pembulatan
            if ($jamKerja < ($requiredHours - 0.01)) {
                $remainingHours = $requiredHours - $jamKerja;

                \Log::info('Early checkout attempt blocked (anywhere)', [
                    'user_id' => $authenticatedUser->id,
                    'worked_hours' => $jamKerja,
                    'required_hours' => $requiredHours,
                    'remaining_hours' => $remainingHours
                ]);

                return response()->json([
                    'message' => "Anda baru bekerja " . number_format($jamKerja, 1) . " jam. Minimal {$requiredHours} jam untuk checkout.",
                    'error_code' => 'CHECKOUT_TOO_EARLY',
                    'worked_hours' => round($jamKerja, 2),
                    'required_hours' => $requiredHours,
                    'remaining_hours' => round($remainingHours, 2)
                ], 422);
            }

            try {
                DB::beginTransaction();

                $imageName = 'attendance/out/' . uniqid() . '.jpg';
                Storage::disk('public')->put($imageName, $decodeBase64($image));

                $lastAttendance->update([
                    'time_out'      => $serverTime,
                    'photo_out'     => $imageName,
                    'check_out_lat' => $userLat,
                    'check_out_lng' => $userLon,
                ]);

                $lastAttendance->refresh();

                if (!$lastAttendance->time_out) {
                    throw new \Exception('Checkout verification failed - time_out is null');
                }

                DB::commit();

                \App\Services\UserContextCacheService::forgetForUser($authenticatedUser->id);
                $this->broadcastAttendanceEvent($authenticatedUser, 'out', $lastAttendance, 'checked_out', 0, 'anywhere');

                \Log::info('Successful check-out (anywhere)', [
                    'user_id' => $authenticatedUser->id,
                    'user_name' => $authenticatedUser->name,
                    'attendance_id' => $lastAttendance->id,
                    'time_out' => $serverTime,
                    'worked_hours' => round($jamKerja, 2),
                    'required_hours' => $requiredHours,
                    'timestamp' => $serverTime,
                    'location' => $userLat && $userLon ? "$userLat,$userLon" : 'No GPS'
                ]);

                return response()->json([
                    'message' => 'Berhasil absen pulang!',
                    'attendance' => $lastAttendance,
                    'user' => $authenticatedUser->name,
                    'worked_hours' => round($jamKerja, 2),
                    'verified_checkout' => true
                ]);
            } catch (\Exception $e) {
                DB::rollBack();

                \Log::error('Check-out failed (anywhere)', [
                    'user_id' => $authenticatedUser->id,
                    'error' => $e->getMessage(),
                    'timestamp' => $serverTime,
                    'attendance_id' => $lastAttendance->id ?? 'unknown'
                ]);

                return response()->json([
                    'message' => 'Failed to save checkout. Please try again. Error: ' . $e->getMessage(),
                    'error_code' => 'SAVE_FAILED'
                ], 500);
            }
        }

        return response()->json([
            'message' => 'Invalid attendance type',
            'error_code' => 'INVALID_TYPE'
        ], 400);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = Auth::user()->load('workSchedule');

        $lastAttendance = Attendance::where('user_id', $user->id)
            ->latest()
            ->first();

        $predictedTimeOut = null;
        $checkoutNote = null;
        $requiredHours = WorkHours::required(
            $user,
            $lastAttendance && $lastAttendance->time_in
                ? Carbon::parse($lastAttendance->time_in, 'Asia/Jakarta')
                : Carbon::now('Asia/Jakarta')
        );

        if ($lastAttendance && $lastAttendance->time_in && !$lastAttendance->time_out) {
            $timeIn = Carbon::parse($lastAttendance->time_in, 'Asia/Jakarta');

            $hours = floor($requiredHours);
            $minutes = ($requiredHours - $hours) * 60;

            $predictedCheckout = $timeIn->copy()
                ->addHours($hours)
                ->addMinutes($minutes);

            $hoursDisplay = $requiredHours == floor($requiredHours)
                ? (int) $requiredHours
                : number_format($requiredHours, 1);

            if ($user->workSchedule && !$user->can_anytime) {
                $schedule = $user->workSchedule;
                $today = $timeIn->toDateString();

                $activeOverride = DB::table('schedule_overrides')
                    ->where('work_schedule_id', $user->work_schedule_id)
                    ->where('start_date', '<=', $today)
                    ->where('end_date', '>=', $today)
                    ->where('is_active', true)
                    ->first();

                $effectiveEndTime = ($activeOverride && $activeOverride->override_end_time)
                    ? $activeOverride->override_end_time
                    : $schedule->end_time;

                $scheduleEndTime = Carbon::parse(
                    $today . ' ' . $effectiveEndTime,
                    'Asia/Jakarta'
                );

                if ($schedule->cross_midnight && $schedule->end_time_next_day > 0) {
                    $scheduleEndTime->addDays($schedule->end_time_next_day);
                }

                // Ambil yang PALING LAMA antara minimal jam kerja dan end_time jadwal
                if ($scheduleEndTime->gt($predictedCheckout)) {
                    $predictedCheckout = $scheduleEndTime;
                    $checkoutNote = 'Sesuai jadwal kerja';
                } else {
                    $checkoutNote = "Minimal {$hoursDisplay} jam kerja";
                }
            } else {
                $checkoutNote = "Minimal {$hoursDisplay} jam kerja";
            }

            $predictedTimeOut = $predictedCheckout->format('H:i');

            if ($predictedCheckout->isNextDay($timeIn)) {
                $predictedTimeOut .= ' (besok)';
            }
        }

        return view('pages.recognition.recognition', compact(
            'lastAttendance',
            'predictedTimeOut',
            'checkoutNote',
            'requiredHours'
        ));
    }

    /**
     * Hitung jarak dua titik koordinat (meter) dengan rumus haversine.
     */
    private function distance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // meter
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    public function store(Request $request)
    {
        $authenticatedUser = $request->user();
        $serverTime = Carbon::now('Asia/Jakarta');
        $today = $serverTime->toDateString();
        $image = $request->photo;
        $userLat = $request->latitude ?? null;
        $userLon = $request->longitude ?? null;

        // Validasi nama dengan user yang login
        $detectedUserName = $request->name;

        \Log::info('Attendance submission debug', [
            'authenticated_user' => $authenticatedUser->name,
            'detected_name_from_client' => $detectedUserName,
            'confidence' => $request->confidence ?? 'not_provided',
            'accuracy' => $request->accuracy ?? 'not_provided',
            'timestamp' => $serverTime
        ]);

        if ($detectedUserName !== $authenticatedUser->name) {
            \Log::warning('Security Alert: User attempting to use different face', [
                'authenticated_user_id' => $authenticatedUser->id,
                'authenticated_user_name' => $authenticatedUser->name,
                'detected_face_name' => $detectedUserName,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => $serverTime
            ]);

            return response()->json([
                'message' => 'Security Error: Face detected does not match your account. Please use your own face for attendance.',
                'error_code' => 'FACE_MISMATCH'
            ], 403);
        }

        $targetUser = User::where('name', $detectedUserName)->first();

        if (!$targetUser) {
            return response()->json([
                'message' => 'User not found in system',
                'error_code' => 'USER_NOT_FOUND'
            ], 400);
        }

        if ($targetUser->id !== $authenticatedUser->id) {
            \Log::critical('Critical Security Alert: ID mismatch detected', [
                'authenticated_user_id' => $authenticatedUser->id,
                'target_user_id' => $targetUser->id,
                'detected_name' => $detectedUserName,
                'ip_address' => $request->ip(),
                'timestamp' => $serverTime
            ]);

            return response()->json([
                'message' => 'Critical security error. This incident has been logged.',
                'error_code' => 'CRITICAL_MISMATCH'
            ], 403);
        }

        if (!$authenticatedUser->face_descriptor) {
            return response()->json([
                'message' => 'Your face is not registered. Please contact administrator to register your face first.',
                'error_code' => 'FACE_NOT_REGISTERED'
            ], 400);
        }

        // 🔐 Token sekali pakai + GPS wajib + cek akurasi
        if ($error = $this->validateFreshSubmission($request, $authenticatedUser)) {
            return $error;
        }

        // === Validasi lokasi: SELALU untuk user non-anywhere (tidak bisa di-skip lagi) ===
        if (!$authenticatedUser->can_attend_anywhere) {
            $geozones = $authenticatedUser->geozones()->where('is_active', true)->get();

            if ($geozones->isEmpty()) {
                return response()->json([
                    'message' => 'No authorized zones found for your account. Please contact administrator.',
                    'error_code' => 'NO_GEOZONES'
                ], 400);
            }

            $canAttend = false;
            foreach ($geozones as $zone) {
                // Akurasi lokasi ikut dihitung (laptop tanpa GPS), toleransi maks 100 m.
                if (\App\Support\Geofence::inside((float) $userLat, (float) $userLon, $zone, $request->input('accuracy'))) {
                    $canAttend = true;
                    break;
                }
            }

            if (!$canAttend) {
                \Log::warning('Attendance rejected: outside geozone', [
                    'user_id' => $authenticatedUser->id,
                    'location' => "$userLat,$userLon",
                    'accuracy' => $request->accuracy,
                    'ip_address' => $request->ip(),
                ]);

                return response()->json([
                    'message' => 'Anda berada di luar area absen yang diizinkan.',
                    'error_code' => 'OUTSIDE_GEOZONE'
                ], 422);
            }
        }

        $attendanceToday = Attendance::where('user_id', $authenticatedUser->id)
            ->whereDate('time_in', $today)
            ->first();

        $lastAttendance = Attendance::where('user_id', $authenticatedUser->id)
            ->latest()
            ->first();

        $decodeBase64 = function ($image) {
            $image = preg_replace('/^data:image\/\w+;base64,/', '', $image);
            $image = str_replace(' ', '+', $image);
            return base64_decode($image);
        };

        // ======== ABSEN MASUK ========
        if ($request->type === 'in') {
            if ($lastAttendance && !$lastAttendance->time_out) {
                return response()->json([
                    'message' => 'Anda belum checkout dari absen sebelumnya.',
                    'error_code' => 'PENDING_CHECKOUT'
                ], 422);
            }

            if ($attendanceToday) {
                return response()->json([
                    'message' => 'Anda sudah melakukan absen masuk hari ini.',
                    'error_code' => 'ALREADY_CHECKED_IN'
                ], 422);
            }

            $actualTimeIn = $serverTime;
            $status = 'on_time';
            $minutesLate = 0;

            // Cek override aktif (Ramadhan, dll) untuk tanggal hari ini
            $activeOverride = null;
            if ($authenticatedUser->work_schedule_id) {
                $activeOverride = DB::table('schedule_overrides')
                    ->where('work_schedule_id', $authenticatedUser->work_schedule_id)
                    ->where('start_date', '<=', $today)
                    ->where('end_date', '>=', $today)
                    ->where('is_active', true)
                    ->first();
            }

            if ($authenticatedUser->workSchedule) {
                $schedule = $authenticatedUser->workSchedule;
                $effectiveStartTime = $activeOverride ? $activeOverride->override_start_time : $schedule->start_time;
                $scheduleStart = Carbon::parse($today . ' ' . $effectiveStartTime, 'Asia/Jakarta');

                if ($serverTime->lt($scheduleStart)) {
                    $actualTimeIn = $scheduleStart;
                    $status = 'early';

                    \Log::info('Early check-in adjusted to schedule start', [
                        'user_id' => $authenticatedUser->id,
                        'actual_time' => $serverTime->format('H:i:s'),
                        'adjusted_to' => $scheduleStart->format('H:i:s'),
                        'schedule_name' => $schedule->name
                    ]);
                } else {
                    $actualTimeIn = $serverTime;
                    $minutesLate = $serverTime->diffInMinutes($scheduleStart);
                    $status = 'late';

                    \Log::info('Late check-in recorded', [
                        'user_id' => $authenticatedUser->id,
                        'scheduled_time' => $scheduleStart->format('H:i:s'),
                        'actual_time' => $serverTime->format('H:i:s'),
                        'minutes_late' => $minutesLate,
                        'schedule_name' => $schedule->name
                    ]);
                }
            } else {
                \Log::info('Check-in without schedule', [
                    'user_id' => $authenticatedUser->id,
                    'actual_time' => $serverTime->format('H:i:s')
                ]);
            }

            try {
                $imageName = 'attendance/in/' . uniqid() . '.jpg';
                Storage::disk('public')->put($imageName, $decodeBase64($image));

                $attendance = Attendance::create([
                    'user_id'      => $authenticatedUser->id,
                    'time_in'      => $actualTimeIn,
                    'photo_in'     => $imageName,
                    'check_in_lat' => $userLat,
                    'check_in_lng' => $userLon,
                ]);

                \App\Services\UserContextCacheService::forgetForUser($authenticatedUser->id);
                $this->broadcastAttendanceEvent($authenticatedUser, 'in', $attendance, $status, (int) $minutesLate, 'web');

                \Log::info('Successful check-in', [
                    'user_id' => $authenticatedUser->id,
                    'user_name' => $authenticatedUser->name,
                    'attendance_id' => $attendance->id,
                    'status' => $status,
                    'minutes_late' => $minutesLate,
                    'recorded_time' => $actualTimeIn->format('Y-m-d H:i:s'),
                    'actual_scan_time' => $serverTime->format('Y-m-d H:i:s'),
                    'location' => $userLat && $userLon ? "$userLat,$userLon" : 'No GPS',
                    'accuracy' => $request->accuracy,
                ]);

                $message = 'Berhasil absen masuk!';
                $additionalInfo = [];

                if ($status === 'early') {
                    $additionalInfo['note'] = 'Anda datang lebih awal. Absen dicatat pada jam kerja: ' . $actualTimeIn->format('H:i');
                } elseif ($status === 'late') {
                    $additionalInfo['note'] = 'Anda terlambat ' . $minutesLate . ' menit';
                    $additionalInfo['minutes_late'] = $minutesLate;
                }

                return response()->json([
                    'message' => $message,
                    'attendance' => $attendance,
                    'user' => $authenticatedUser->name,
                    'status' => $status,
                    'recorded_time' => $actualTimeIn->format('H:i:s'),
                    ...$additionalInfo
                ]);
            } catch (\Exception $e) {
                \Log::error('Check-in failed', [
                    'user_id' => $authenticatedUser->id,
                    'error' => $e->getMessage(),
                    'timestamp' => $serverTime
                ]);

                return response()->json([
                    'message' => 'Failed to save attendance. Please try again.',
                    'error_code' => 'SAVE_FAILED'
                ], 500);
            }
        }

        // ======== ABSEN PULANG ========
        if ($request->type === 'out') {
            if (!$lastAttendance) {
                return response()->json([
                    'message' => 'Belum ada absen masuk',
                    'error_code' => 'NO_CHECK_IN'
                ], 422);
            }

            if ($lastAttendance->time_out) {
                return response()->json([
                    'message' => 'Sudah absen pulang',
                    'error_code' => 'ALREADY_CHECKED_OUT'
                ], 422);
            }

            $jamKerja = Carbon::parse($lastAttendance->time_in, 'Asia/Jakarta')
                ->floatDiffInHours($serverTime);

            $requiredHours = WorkHours::required(
                $authenticatedUser,
                Carbon::parse($lastAttendance->time_in, 'Asia/Jakarta')
            );

            if ($jamKerja < ($requiredHours - 0.01)) {
                $remainingHours = $requiredHours - $jamKerja;

                \Log::info('Early checkout attempt blocked', [
                    'user_id' => $authenticatedUser->id,
                    'worked_hours' => $jamKerja,
                    'required_hours' => $requiredHours,
                    'remaining_hours' => $remainingHours
                ]);

                return response()->json([
                    'message' => "Anda baru bekerja " . number_format($jamKerja, 1) . " jam. Minimal {$requiredHours} jam untuk checkout.",
                    'error_code' => 'CHECKOUT_TOO_EARLY',
                    'worked_hours' => round($jamKerja, 2),
                    'required_hours' => $requiredHours,
                    'remaining_hours' => round($remainingHours, 2)
                ], 422);
            }

            try {
                DB::beginTransaction();

                $imageName = 'attendance/out/' . uniqid() . '.jpg';
                Storage::disk('public')->put($imageName, $decodeBase64($image));

                $lastAttendance->update([
                    'time_out'      => $serverTime,
                    'photo_out'     => $imageName,
                    'check_out_lat' => $userLat,
                    'check_out_lng' => $userLon,
                ]);

                $lastAttendance->refresh();

                if (!$lastAttendance->time_out) {
                    throw new \Exception('Checkout verification failed - time_out is null');
                }

                DB::commit();

                \App\Services\UserContextCacheService::forgetForUser($authenticatedUser->id);
                $this->broadcastAttendanceEvent($authenticatedUser, 'out', $lastAttendance, 'checked_out', 0, 'web');

                \Log::info('Successful check-out', [
                    'user_id' => $authenticatedUser->id,
                    'user_name' => $authenticatedUser->name,
                    'attendance_id' => $lastAttendance->id,
                    'time_out' => $serverTime,
                    'timestamp' => $serverTime,
                    'location' => $userLat && $userLon ? "$userLat,$userLon" : 'No GPS',
                    'accuracy' => $request->accuracy,
                ]);

                return response()->json([
                    'message' => 'Berhasil absen pulang!',
                    'attendance' => $lastAttendance,
                    'user' => $authenticatedUser->name,
                    'verified_checkout' => true
                ]);
            } catch (\Exception $e) {
                DB::rollBack();

                \Log::error('Check-out failed', [
                    'user_id' => $authenticatedUser->id,
                    'error' => $e->getMessage(),
                    'timestamp' => $serverTime,
                    'attendance_id' => $lastAttendance->id ?? 'unknown'
                ]);

                return response()->json([
                    'message' => 'Failed to save checkout. Please try again. Error: ' . $e->getMessage(),
                    'error_code' => 'SAVE_FAILED'
                ], 500);
            }
        }

        return response()->json([
            'message' => 'Invalid attendance type',
            'error_code' => 'INVALID_TYPE'
        ], 400);
    }

    private function broadcastAttendanceEvent(User $user, string $action, Attendance $attendance, string $status, int $minutesLate, string $channel): void
    {
        try {
            $atasanId = $user->karyawan_id
                ? DB::table('karyawans')->where('id', $user->karyawan_id)->value('atasan_id')
                : null;

            \App\Events\AttendanceRecorded::dispatch($user->id, $atasanId ? (int) $atasanId : null, [
                'user_id' => $user->id,
                'karyawan_id' => $user->karyawan_id,
                'user_name' => $user->name,
                'action' => $action,
                'status' => $status,
                'minutes_late' => $minutesLate,
                'attendance_id' => $attendance->id,
                'time_in' => $attendance->time_in ? Carbon::parse($attendance->time_in, 'Asia/Jakarta')->toIso8601String() : null,
                'time_out' => $attendance->time_out ? Carbon::parse($attendance->time_out, 'Asia/Jakarta')->toIso8601String() : null,
                'channel' => $channel,
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Broadcast AttendanceRecorded failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
    }
}
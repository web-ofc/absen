<?php

namespace App\Http\Controllers;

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
use Illuminate\Support\Facades\Schema;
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
     * 📍 Akurasi lokasi maksimal yang diterima (meter).
     * - HP dengan GPS biasanya 5–30 m
     * - Laptop (lokasi dari WiFi) biasanya 50–250 m, naik-turun
     * - Lokasi dari IP saja bisa ribuan meter → tetap ditolak
     * Catatan: geozone tetap dicek dari TITIK lokasi, jadi angka ini tidak memperlebar zona.
     */
    private const MAX_GPS_ACCURACY_METERS = 300;

    /**
     * 🕘 Jendela check-in untuk user yang terikat work_schedule.
     *
     * Check-in hanya bisa dilakukan dari (jam masuk - CHECKIN_OPEN_BEFORE_MINUTES)
     * sampai jam pulang shift tersebut. Contoh jadwal 09:00–18:00 dengan nilai 120:
     *   - 06:59 → ditolak (belum dibuka)
     *   - 07:00–08:59 → diterima, dicatat 09:00 (early)
     *   - 09:00–18:00 → diterima, dicatat jam sebenarnya (late kalau lewat 09:00)
     *   - 18:01 → ditolak (sudah ditutup)
     *
     * Bisa di-override per jadwal lewat kolom work_schedules.checkin_open_before_minutes
     * (opsional, lihat migration yang disertakan).
     */
    private const CHECKIN_OPEN_BEFORE_MINUTES = 120;

    /** Dipakai kalau jadwal tidak punya end_time. */
    private const CHECKIN_FALLBACK_SHIFT_HOURS = 9;

    /**
     * 🌙 Lupa check-out.
     * Absen terbuka dianggap "lupa check-out" kalau scan berikutnya terjadi lebih dari
     * sekian jam setelah jam pulang seharusnya. Contoh jadwal 09:00–18:00:
     *   - scan 21:30 → check-out biasa (lembur), dicatat 21:30
     *   - scan besok 08:00 → lupa check-out, dicatat besok 08:00 (jam scan) + ditandai
     *     forgot_checkout, lalu user diminta scan sekali lagi untuk check-in hari ini
     */
    private const MISSED_CHECKOUT_GRACE_HOURS = 6;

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
    private function validateFreshSubmission(Request $request, User $user)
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

        if (!$user->can_attend_anywhere) {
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

    // ================== JENDELA CHECK-IN ==================

    private function activeOverride($workScheduleId, string $date)
    {
        if (!$workScheduleId) {
            return null;
        }

        return DB::table('schedule_overrides')
            ->where('work_schedule_id', $workScheduleId)
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Hitung jam masuk, jam pulang, dan jendela check-in untuk shift yang DIMULAI pada $date.
     */
    private function shiftWindow($schedule, string $date): array
    {
        $override = $this->activeOverride($schedule->id, $date);

        $startTime = ($override && $override->override_start_time) ? $override->override_start_time : $schedule->start_time;
        $endTime = ($override && $override->override_end_time) ? $override->override_end_time : $schedule->end_time;

        $start = Carbon::parse($date . ' ' . $startTime, 'Asia/Jakarta');

        if ($endTime) {
            $end = Carbon::parse($date . ' ' . $endTime, 'Asia/Jakarta');

            if ($schedule->cross_midnight && $schedule->end_time_next_day > 0) {
                $end->addDays($schedule->end_time_next_day);
            } elseif ($end->lte($start)) {
                $end->addDay(); // jaga-jaga shift malam yang flag cross_midnight-nya belum di-set
            }
        } else {
            $end = $start->copy()->addHours(self::CHECKIN_FALLBACK_SHIFT_HOURS);
        }

        $openBefore = (int) ($schedule->checkin_open_before_minutes ?? self::CHECKIN_OPEN_BEFORE_MINUTES);

        return [
            'start' => $start,
            'end' => $end,
            'open' => $start->copy()->subMinutes($openBefore),
            'close' => $end->copy(),
        ];
    }

    /**
     * Tentukan apakah check-in sekarang diizinkan, dan jam berapa yang dicatat.
     */
    private function resolveCheckIn(User $user, Carbon $now): array
    {
        $schedule = $user->workSchedule;

        // Tanpa jadwal / boleh absen kapan saja → catat jam sebenarnya
        if (!$schedule || $user->can_anytime) {
            return [
                'allowed' => true,
                'time_in' => $now->copy(),
                'status' => 'on_time',
                'minutes_late' => 0,
            ];
        }

        // Shift hari ini; untuk shift malam, cek juga shift yang dimulai kemarin
        // (mis. jadwal 22:00–06:00 lalu check-in jam 00:30 → masih shift kemarin)
        $candidates = [$this->shiftWindow($schedule, $now->toDateString())];
        if ($schedule->cross_midnight) {
            $candidates[] = $this->shiftWindow($schedule, $now->copy()->subDay()->toDateString());
        }

        foreach ($candidates as $window) {
            if (!$now->between($window['open'], $window['close'], true)) {
                continue;
            }

            if ($now->lt($window['start'])) {
                // Datang lebih awal (masih di dalam jendela) → dicatat di jam masuk
                return [
                    'allowed' => true,
                    'time_in' => $window['start']->copy(),
                    'status' => 'early',
                    'minutes_late' => 0,
                ];
            }

            $minutesLate = (int) floor(abs($window['start']->diffInSeconds($now)) / 60);

            return [
                'allowed' => true,
                'time_in' => $now->copy(),
                'status' => $minutesLate > 0 ? 'late' : 'on_time',
                'minutes_late' => $minutesLate,
            ];
        }

        // Di luar semua jendela → tolak
        $today = $candidates[0];
        $tooEarly = $now->lt($today['open']);

        return [
            'allowed' => false,
            'error_code' => $tooEarly ? 'CHECKIN_NOT_OPEN' : 'CHECKIN_CLOSED',
            'window_open' => $today['open']->format('H:i'),
            'window_close' => $today['close']->format('H:i'),
            'message' => $tooEarly
                ? 'Check-in belum dibuka. Jadwal masuk Anda pukul ' . $today['start']->format('H:i')
                    . ', check-in bisa dilakukan mulai pukul ' . $today['open']->format('H:i') . '.'
                : 'Waktu check-in untuk jadwal hari ini sudah ditutup (pukul ' . $today['close']->format('H:i')
                    . '). Silakan hubungi atasan/HR.',
        ];
    }

    /**
     * Data jendela check-in untuk frontend (null kalau bebas waktu).
     * Frontend memakai ini untuk menampilkan status & mengunci tombol Check In secara live.
     */
    private function checkinWindowsForView($user): ?array
    {
        $schedule = $user->workSchedule;
        if (!$schedule || $user->can_anytime) {
            return null;
        }

        $now = Carbon::now('Asia/Jakarta');
        $dates = [$now->toDateString()];
        if ($schedule->cross_midnight) {
            $dates[] = $now->copy()->subDay()->toDateString();
        }

        return array_map(function ($date) use ($schedule) {
            $w = $this->shiftWindow($schedule, $date);
            return [
                'open' => $w['open']->toIso8601String(),
                'start' => $w['start']->toIso8601String(),
                'close' => $w['close']->toIso8601String(),
            ];
        }, $dates);
    }

    /**
     * Teks jendela check-in hari ini untuk ditampilkan di halaman absen (null kalau bebas waktu).
     */
    private function checkinWindowText($user): ?string
    {
        $schedule = $user->workSchedule;
        if (!$schedule || $user->can_anytime) {
            return null;
        }

        $window = $this->shiftWindow($schedule, Carbon::now('Asia/Jakarta')->toDateString());

        return $window['open']->format('H:i') . ' – ' . $window['close']->format('H:i');
    }

    // ================== ABSEN OTOMATIS (CHECK-IN / CHECK-OUT) ==================

    private function requiredHours($user): float
    {
        $hours = (float) ($user->daily_work_hours ?: 9.0);
        return $hours > 0 ? $hours : 9.0;
    }

    /**
     * Jam pulang seharusnya untuk absen yang check-in pada $timeIn:
     * yang paling lama antara (time_in + jam kerja wajib) dan jam pulang jadwal.
     */
    private function expectedCheckout($user, Carbon $timeIn): array
    {
        $byHours = $timeIn->copy()->addMinutes((int) round($this->requiredHours($user) * 60));

        $schedule = $user->workSchedule;
        if (!$schedule || $user->can_anytime) {
            return ['time' => $byHours, 'by_schedule' => false];
        }

        // Cari shift tempat time_in berada (shift malam bisa dimulai kemarin)
        $dates = [$timeIn->toDateString()];
        if ($schedule->cross_midnight) {
            $dates[] = $timeIn->copy()->subDay()->toDateString();
        }

        $shiftEnd = null;
        foreach ($dates as $date) {
            $window = $this->shiftWindow($schedule, $date);
            if ($timeIn->between($window['open'], $window['close'], true)) {
                $shiftEnd = $window['end'];
                break;
            }
        }
        $shiftEnd = $shiftEnd ?? $this->shiftWindow($schedule, $timeIn->toDateString())['end'];

        return $shiftEnd->gt($byHours)
            ? ['time' => $shiftEnd->copy(), 'by_schedule' => true]
            : ['time' => $byHours, 'by_schedule' => false];
    }

    private function isMissedCheckout(Carbon $expectedCheckout, Carbon $now): bool
    {
        return $now->gt($expectedCheckout->copy()->addHours(self::MISSED_CHECKOUT_GRACE_HOURS));
    }

    private function latestAttendance($user)
    {
        return Attendance::where('user_id', $user->id)->latest('time_in')->first();
    }

    /**
     * Aksi berikutnya untuk ditampilkan di halaman absen:
     *   'in' | 'out' | 'missed_out' (lupa check-out, scan pertama menutup absen lama) | 'done'
     */
    private function attendanceState($user, Carbon $now): array
    {
        $last = $this->latestAttendance($user);

        if ($last && !$last->time_out) {
            $timeIn = Carbon::parse($last->time_in, 'Asia/Jakarta');
            $expected = $this->expectedCheckout($user, $timeIn)['time'];
            $missed = $this->isMissedCheckout($expected, $now);

            return [
                'next_action' => $missed ? 'missed_out' : 'out',
                'missed_date' => $missed ? $timeIn->format('d/m/Y') : null,
            ];
        }

        if ($last && $last->time_out && Carbon::parse($last->time_in, 'Asia/Jakarta')->isSameDay($now)) {
            return ['next_action' => 'done', 'missed_date' => null];
        }

        return ['next_action' => 'in', 'missed_date' => null];
    }

    /** Kolom tambahan lupa check-out sudah dimigrasi? (aman kalau migration belum dijalankan) */
    private function hasMissedCheckoutColumns(): bool
    {
        static $has = null;

        if ($has === null) {
            $table = (new Attendance)->getTable();
            $has = Schema::hasColumn($table, 'forgot_checkout') && Schema::hasColumn($table, 'checkout_scanned_at');
        }

        return $has;
    }

    private function storePhoto(?string $base64, string $folder): string
    {
        $data = preg_replace('/^data:image\/\w+;base64,/', '', (string) $base64);
        $data = str_replace(' ', '+', $data);

        $path = $folder . '/' . uniqid() . '.jpg';
        Storage::disk('public')->put($path, base64_decode($data));

        return $path;
    }

    /**
     * Satu pintu untuk absen. Server menentukan sendiri:
     *   - ada absen terbuka (belum check-out) → CHECK-OUT (atau "lupa check-out" kalau sudah kelewatan)
     *   - tidak ada absen terbuka              → CHECK-IN
     */
    private function processAttendance(Request $request, User $user, Carbon $serverTime, string $channel)
    {
        if (!$request->filled('photo')) {
            return response()->json([
                'message' => 'Foto absen tidak ditemukan. Silakan scan ulang.',
                'error_code' => 'PHOTO_REQUIRED',
            ], 422);
        }

        $last = $this->latestAttendance($user);

        if ($last && !$last->time_out) {
            return $this->doCheckOut($request, $user, $last, $serverTime, $channel);
        }

        return $this->doCheckIn($request, $user, $serverTime, $channel);
    }

    private function doCheckIn(Request $request, User $user, Carbon $serverTime, string $channel)
    {
        $suffix = $channel ? " ($channel)" : '';
        $userLat = $request->latitude ?? null;
        $userLon = $request->longitude ?? null;

        // 🕘 Jendela check-in sesuai work schedule
        $checkIn = $this->resolveCheckIn($user, $serverTime);

        if (!$checkIn['allowed']) {
            \Log::warning('Check-in rejected: outside check-in window' . $suffix, [
                'user_id' => $user->id,
                'scan_time' => $serverTime->format('Y-m-d H:i:s'),
                'error_code' => $checkIn['error_code'],
            ]);

            return response()->json([
                'message' => $checkIn['message'],
                'error_code' => $checkIn['error_code'],
                'window_open' => $checkIn['window_open'],
                'window_close' => $checkIn['window_close'],
                'next_action' => 'in',
            ], 422);
        }

        $actualTimeIn = $checkIn['time_in'];

        // Sudah absen lengkap untuk hari ini? (sargable range pakai idx_att_user_time_in)
        $alreadyToday = Attendance::where('user_id', $user->id)
            ->whereBetween('time_in', [
                $actualTimeIn->copy()->startOfDay(),
                $actualTimeIn->copy()->endOfDay(),
            ])
            ->exists();

        if ($alreadyToday) {
            return response()->json([
                'message' => 'Anda sudah check-in dan check-out hari ini. Absen berikutnya bisa dilakukan besok.',
                'error_code' => 'ALREADY_CHECKED_IN',
                'next_action' => 'done',
            ], 422);
        }

        try {
            $imageName = $this->storePhoto($request->photo, 'attendance/in');

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'time_in' => $actualTimeIn,
                'photo_in' => $imageName,
                'check_in_lat' => $userLat,
                'check_in_lng' => $userLon,
            ]);

            \App\Services\UserContextCacheService::forgetForUser($user->id);
            $this->broadcastAttendanceEvent($user, 'in', $attendance, $checkIn['status'], (int) $checkIn['minutes_late'], $channel ?: 'web');

            \Log::info('Successful check-in' . $suffix, [
                'user_id' => $user->id,
                'attendance_id' => $attendance->id,
                'status' => $checkIn['status'],
                'minutes_late' => $checkIn['minutes_late'],
                'recorded_time' => $actualTimeIn->format('Y-m-d H:i:s'),
                'scan_time' => $serverTime->format('Y-m-d H:i:s'),
                'location' => $userLat && $userLon ? "$userLat,$userLon" : 'No GPS',
                'accuracy' => $request->accuracy,
            ]);

            $note = null;
            if ($checkIn['status'] === 'early') {
                $note = 'Anda datang lebih awal. Absen dicatat pada jam kerja: ' . $actualTimeIn->format('H:i');
            } elseif ($checkIn['status'] === 'late') {
                $note = 'Anda terlambat ' . $checkIn['minutes_late'] . ' menit';
            }

            return response()->json([
                'action' => 'in',
                'message' => 'Berhasil check-in!',
                'note' => $note,
                'status' => $checkIn['status'],
                'minutes_late' => $checkIn['minutes_late'],
                'recorded_time' => $actualTimeIn->format('H:i'),
                'next_action' => 'out',
                'attendance' => $attendance,
            ]);
        } catch (\Exception $e) {
            \Log::error('Check-in failed' . $suffix, ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Gagal menyimpan check-in. Silakan coba lagi.',
                'error_code' => 'SAVE_FAILED',
            ], 500);
        }
    }

    private function doCheckOut(Request $request, User $user, $attendance, Carbon $serverTime, string $channel)
    {
        $suffix = $channel ? " ($channel)" : '';
        $userLat = $request->latitude ?? null;
        $userLon = $request->longitude ?? null;

        $timeIn = Carbon::parse($attendance->time_in, 'Asia/Jakarta');
        $expected = $this->expectedCheckout($user, $timeIn);
        $missed = $this->isMissedCheckout($expected['time'], $serverTime);

        // Jam check-out SELALU tanggal & jam saat scan (now), termasuk kalau lupa check-out.
        // Kasus lupa check-out tetap ditandai (forgot_checkout) supaya HR bisa meninjau.
        $recordedOut = $serverTime->copy();

        $requiredHours = $this->requiredHours($user);
        $workedHours = $timeIn->floatDiffInHours($recordedOut, false);

        if (!$missed && $workedHours < ($requiredHours - 0.01)) {
            $earliest = $timeIn->copy()->addMinutes((int) round($requiredHours * 60));

            \Log::info('Early checkout attempt blocked' . $suffix, [
                'user_id' => $user->id,
                'worked_hours' => $workedHours,
                'required_hours' => $requiredHours,
            ]);

            return response()->json([
                'message' => 'Anda baru bekerja ' . number_format(max(0, $workedHours), 1) . ' jam. '
                    . 'Check-out bisa dilakukan mulai pukul ' . $earliest->format('H:i') . '.',
                'error_code' => 'CHECKOUT_TOO_EARLY',
                'worked_hours' => round(max(0, $workedHours), 2),
                'required_hours' => $requiredHours,
                'earliest_checkout' => $earliest->format('H:i'),
                'next_action' => 'out',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $imageName = $this->storePhoto($request->photo, 'attendance/out');

            $data = [
                'time_out' => $recordedOut,
                'photo_out' => $imageName,
                'check_out_lat' => $userLat,
                'check_out_lng' => $userLon,
            ];

            if ($this->hasMissedCheckoutColumns()) {
                $data['forgot_checkout'] = $missed;
                $data['checkout_scanned_at'] = $serverTime;
            }

            $attendance->forceFill($data)->save();
            $attendance->refresh();

            if (!$attendance->time_out) {
                throw new \Exception('Checkout verification failed - time_out is null');
            }

            DB::commit();

            \App\Services\UserContextCacheService::forgetForUser($user->id);
            $this->broadcastAttendanceEvent($user, $missed ? 'missed_out' : 'out', $attendance, $missed ? 'missed_checkout' : 'checked_out', 0, $channel ?: 'web');

            \Log::info(($missed ? 'Missed check-out closed' : 'Successful check-out') . $suffix, [
                'user_id' => $user->id,
                'attendance_id' => $attendance->id,
                'recorded_time_out' => $recordedOut->format('Y-m-d H:i:s'),
                'scan_time' => $serverTime->format('Y-m-d H:i:s'),
                'worked_hours' => round($workedHours, 2),
                'location' => $userLat && $userLon ? "$userLat,$userLon" : 'No GPS',
            ]);

            return response()->json([
                'action' => 'out',
                'missed_checkout' => $missed,
                'message' => $missed
                    ? 'Absen tanggal ' . $timeIn->format('d/m/Y') . ' ditutup dengan check-out '
                        . $recordedOut->format('d/m/Y H:i') . ' (lupa check-out). '
                        . 'Silakan scan wajah sekali lagi untuk check-in hari ini.'
                    : 'Berhasil check-out!',
                'recorded_time' => $recordedOut->format('H:i'),
                'recorded_date' => $recordedOut->format('d/m/Y'),
                'worked_hours' => round($workedHours, 2),
                'next_action' => $missed ? 'in' : 'done',
                'attendance' => $attendance,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Check-out failed' . $suffix, [
                'user_id' => $user->id,
                'attendance_id' => $attendance->id ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Gagal menyimpan check-out. Silakan coba lagi.',
                'error_code' => 'SAVE_FAILED',
            ], 500);
        }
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
        $requiredHours = (float) ($user->daily_work_hours ?? 9.0);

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

        $checkinWindow = $this->checkinWindowText($user);
        $attendanceState = $this->attendanceState($user, Carbon::now('Asia/Jakarta'));
        $nextAction = $attendanceState['next_action'];
        $missedDate = $attendanceState['missed_date'];
        $checkinWindows = $this->checkinWindowsForView($user);
        $serverNow = Carbon::now('Asia/Jakarta')->toIso8601String();
        $maxGpsAccuracy = self::MAX_GPS_ACCURACY_METERS;

        return view('pages.recognition.recognition-can-anyware', compact(
            'lastAttendance',
            'predictedTimeOut',
            'requiredHours',
            'checkinWindow',
            'checkinWindows',
            'serverNow',
            'maxGpsAccuracy',
            'nextAction',
            'missedDate'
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

        // SKIP GEOZONE VALIDATION - user dengan can_attend_anywhere tidak perlu validasi lokasi.
        // Catatan: token verifikasi belum diwajibkan di sini karena view recognition-can-anyware
        // belum mengirim attendance_token. Kalau view itu sudah diupdate, aktifkan baris di bawah:
        // if ($error = $this->validateFreshSubmission($request, $authenticatedUser)) return $error;

        // ✅ Server yang menentukan check-in atau check-out (tidak bergantung input "type" dari browser)
        return $this->processAttendance($request, $authenticatedUser, $serverTime, 'anywhere');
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
        $requiredHours = (float) ($user->daily_work_hours ?? 9.0);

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

        $checkinWindow = $this->checkinWindowText($user);
        $attendanceState = $this->attendanceState($user, Carbon::now('Asia/Jakarta'));
        $nextAction = $attendanceState['next_action'];
        $missedDate = $attendanceState['missed_date'];
        $checkinWindows = $this->checkinWindowsForView($user);
        $serverNow = Carbon::now('Asia/Jakarta')->toIso8601String();
        $maxGpsAccuracy = self::MAX_GPS_ACCURACY_METERS;

        return view('pages.recognition.recognition', compact(
            'lastAttendance',
            'predictedTimeOut',
            'checkoutNote',
            'requiredHours',
            'checkinWindow',
            'checkinWindows',
            'serverNow',
            'maxGpsAccuracy',
            'nextAction',
            'missedDate'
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
                $distance = $this->distance((float) $userLat, (float) $userLon, $zone->latitude, $zone->longitude);
                if ($distance <= $zone->radius) {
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

        // ✅ Server yang menentukan check-in atau check-out (tidak bergantung input "type" dari browser)
        return $this->processAttendance($request, $authenticatedUser, $serverTime, '');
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
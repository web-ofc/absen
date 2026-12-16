<?php

namespace App\Services;

use App\Events\AttendanceRecorded;
use App\Models\AbsensiCutiSetengahHari;
use App\Models\Attendance;
use App\Models\Geozone;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Service absensi khusus Mobile App (Flutter TFLite Dual Descriptor + Geozone + Realtime Broadcast).
 * Menjaga aturan bisnis identik dengan AttendanceController web (shift window, early/late,
 * required hours, missed checkout grace, Haversine geozone, single-use 60s token).
 */
class AttendanceMobileService
{
    private const TZ = 'Asia/Jakarta';
    private const TOKEN_TTL_SECONDS = 60;
    private const MAX_GPS_ACCURACY_METERS = 300;
    private const CHECKIN_OPEN_BEFORE_MINUTES = 120;
    private const CHECKIN_FALLBACK_SHIFT_HOURS = 9;
    private const MISSED_CHECKOUT_GRACE_HOURS = 6;

    public function __construct(
        private readonly FaceMobileService $faceService,
        private readonly WebFaceVerifier $webFace,
    ) {
    }

    public function getConfig(User $user): array
    {
        $now = Carbon::now(self::TZ);
        $user->loadMissing('workSchedule');
        $state = $this->attendanceState($user, $now);

        $geozones = $user->can_attend_anywhere
            ? Geozone::where('is_active', true)->get(['id', 'name', 'latitude', 'longitude', 'radius'])
            : $user->geozones()->where('is_active', true)->get(['geozones.id', 'geozones.name', 'geozones.latitude', 'geozones.longitude', 'geozones.radius']);

        return [
            'server_time' => $now->toIso8601String(),
            'can_attend_anywhere' => (bool) $user->can_attend_anywhere,
            'can_anytime' => (bool) $user->can_anytime,
            // true bila hari ini boleh absen di luar zona (bebas lokasi, WFH, atau luar zona disetujui)
            'skip_geozone' => (bool) $user->can_attend_anywhere
                || $user->hasWFHScheduleToday()
                || $user->hasOutsideZonecheduleToday(),
            'max_gps_accuracy_meters' => self::MAX_GPS_ACCURACY_METERS,
            ...$this->faceService->status($user),
            // Bila wajah dicek dengan model web di server, pre-check MobileFaceNet di HP dimatikan (jarak maks 2.0).
            'face_max_distance' => $this->webFace->enabled() && $this->webFace->webDescriptor($user) !== null
                ? 2.0
                : (float) config('face.mobile_max_distance'),
            'face_descriptor_mobile' => $user->face_descriptor_mobile ? json_decode($user->face_descriptor_mobile, true) : null,
            'geozones' => $geozones,
            'next_action' => $state['next_action'],
            'missed_date' => $state['missed_date'],
            // Diisi bila hari ini cuti penuh / sakit / WFH: absen masuk ditutup (sama seperti web).
            'attendance_blocked' => $state['next_action'] === 'in'
                ? $this->blockedToday($user, $now->toDateString())
                : null,
            'checkin_windows' => $this->checkinWindows($user, $now),
        ];
    }

    public function issueToken(User $user): array
    {
        $token = Str::random(40);
        Cache::put(
            $this->tokenKey($user->id),
            $token,
            now()->addSeconds(self::TOKEN_TTL_SECONDS)
        );

        return [
            'token' => $token,
            'expires_in' => self::TOKEN_TTL_SECONDS,
        ];
    }

    public function submit(User $user, array $input, ?UploadedFile $photoFile = null): array
    {
        $now = Carbon::now(self::TZ);
        $user->loadMissing('workSchedule');

        // 0. Cuti penuh / sakit / WFH hari ini: absen masuk ditutup (absen pulang sesi terbuka tetap boleh)
        if (($input['type'] ?? null) !== 'out') {
            $open = Attendance::where('user_id', $user->id)->whereNull('time_out')->exists();
            if (!$open && ($block = $this->blockedToday($user, $now->toDateString()))) {
                return $this->fail(422, $block['code'], $block['message'], ['attendance_blocked' => $block]);
            }
        }

        $check = $this->verifyIdentity($user, $input, $photoFile);
        if ($check['fail']) {
            return $check['fail'];
        }
        $faceDistance = $check['face_distance'];
        $lat = $check['lat'];
        $lng = $check['lng'];

        // 4. Masuk/pulang mengikuti tombol yang ditekan karyawan (sama seperti web)
        $last = Attendance::where('user_id', $user->id)->latest('time_in')->first();

        if (($input['type'] ?? null) === 'out') {
            if (!$last) {
                return $this->fail(422, 'NO_CHECK_IN', 'Belum ada absen masuk.', ['next_action' => 'in']);
            }
            if ($last->time_out) {
                return $this->fail(422, 'ALREADY_CHECKED_OUT', 'Anda sudah absen pulang.');
            }

            return $this->doCheckOut($user, $last, $now, $lat, $lng, $photoFile, $input['photo'] ?? null, $faceDistance);
        }

        if ($last && !$last->time_out) {
            return $this->fail(422, 'PENDING_CHECKOUT', 'Anda belum check-out dari absen sebelumnya.', ['next_action' => 'out']);
        }

        return $this->doCheckIn($user, $now, $lat, $lng, $photoFile, $input['photo'] ?? null, $faceDistance);
    }

    /**
     * Checkout lebih awal karena izin pulang cepat atau cuti setengah hari yang sudah disetujui
     * untuk hari ini. Disimpan ke tabel yang sama dengan web (absensi_cuti_setengah_haris).
     */
    public function submitEarlyCheckout(User $user, string $kind, array $input, ?UploadedFile $photoFile = null): array
    {
        $now = Carbon::now(self::TZ);
        $today = $now->toDateString();

        if (!$user->karyawan_id) {
            return $this->fail(422, 'NO_EMPLOYEE', 'Akun belum terhubung dengan data karyawan.');
        }

        $eligible = $kind === 'early_leave'
            ? DB::table('izin_pulang_cepats')
                ->where('karyawan_id', $user->karyawan_id)
                ->where('status', 'approved')
                ->where('date', $today)
                ->exists()
            : DB::table('pengajuan_cutis as pc')
                ->join('cutis as c', 'pc.cuti_id', '=', 'c.id')
                ->where('pc.karyawan_id', $user->karyawan_id)
                ->where('pc.status', 'approved')
                ->where('c.is_half_day', 1)
                ->where('pc.start_date', '<=', $today)
                ->where('pc.end_date', '>=', $today)
                ->exists();

        if (!$eligible) {
            return $this->fail(422, 'NOT_ELIGIBLE', $kind === 'early_leave'
                ? 'Tidak ada izin pulang cepat yang disetujui untuk hari ini.'
                : 'Tidak ada cuti setengah hari yang disetujui untuk hari ini.');
        }

        $already = DB::table('absensi_cuti_setengah_haris')
            ->where('user_id', $user->id)
            ->whereDate('time', $today)
            ->exists();
        if ($already) {
            return $this->fail(422, 'ALREADY_DONE', 'Checkout lebih awal hari ini sudah tercatat.');
        }

        $check = $this->verifyIdentity($user, $input, $photoFile);
        if ($check['fail']) {
            return $check['fail'];
        }

        $kategori = $kind === 'early_leave' ? 'izin pulang cepat' : 'cuti setengah hari';
        $photoPath = $this->storePhoto($photoFile, $input['photo'] ?? null, 'absensi-cuti-setengah-hari');

        $row = AbsensiCutiSetengahHari::create([
            'user_id' => $user->id,
            'time' => $now,
            'photo' => $photoPath,
            'check_lat' => $check['lat'],
            'check_lng' => $check['lng'],
            'done' => false,
            'kategori_absen' => $kategori,
        ]);

        UserContextCacheService::forgetAll();

        return [
            'http_status' => 200,
            'success' => true,
            'message' => $kind === 'early_leave'
                ? 'Checkout izin pulang cepat tercatat.'
                : 'Checkout cuti setengah hari tercatat.',
            'data' => [
                'id' => $row->id,
                'kind' => $kind,
                'time' => $now->toIso8601String(),
                'face_distance' => $check['face_distance'],
            ],
        ];
    }

    /**
     * Aturan sama dengan web (menu absen disembunyikan): hari ini ada cuti penuh atau sakit yang
     * disetujui, atau jadwal/catatan WFH. Cuti setengah hari tidak menutup absen.
     *
     * @return array{code: string, kind: string, title: string, message: string}|null
     */
    public function blockedToday(User $user, string $date): ?array
    {
        if (!$user->karyawan_id) {
            return null;
        }
        $kid = (int) $user->karyawan_id;

        $fullLeave = DB::table('pengajuan_cutis as pc')
            ->leftJoin('cutis as c', 'pc.cuti_id', '=', 'c.id')
            ->where('pc.karyawan_id', $kid)
            ->where('pc.status', 'approved')
            ->where('pc.start_date', '<=', $date)
            ->where('pc.end_date', '>=', $date)
            ->where(fn ($q) => $q->whereNull('c.is_half_day')->orWhere('c.is_half_day', 0))
            ->exists();
        if ($fullLeave) {
            return [
                'code' => 'ON_LEAVE',
                'kind' => 'leave',
                'title' => 'Hari ini kamu lagi cuti',
                'message' => 'Cutimu hari ini sudah disetujui, jadi nggak perlu absen. Selamat beristirahat!',
            ];
        }

        $sick = DB::table('pengajuan_sakits')
            ->where('karyawan_id', $kid)
            ->where('status', 'approved')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->exists();
        if ($sick) {
            return [
                'code' => 'ON_SICK_LEAVE',
                'kind' => 'sick',
                'title' => 'Semoga lekas sembuh',
                'message' => 'Izin sakitmu hari ini sudah disetujui, jadi nggak perlu absen. Istirahat yang cukup, ya.',
            ];
        }

        $wfh = DB::table('pengajuan_work_from_homes')
            ->where('karyawan_id', $kid)
            ->whereDate('date', $date)
            ->exists()
            || DB::table('pengajuan_work_from_home_planners')
                ->where('karyawan_id', $kid)
                ->where('start_date', '<=', $date)
                ->where('end_date', '>=', $date)
                ->exists();
        if ($wfh) {
            return [
                'code' => 'ON_WFH',
                'kind' => 'wfh',
                'title' => 'Hari ini jadwal WFH',
                'message' => 'Absen kantor nggak perlu hari ini. Catat kerjamu lewat menu WFH, ya.',
            ];
        }

        return null;
    }

    /**
     * Langkah verifikasi yang sama untuk absen biasa dan checkout lebih awal:
     * token sekali pakai, wajah (disetujui HR + liveness + cocok), GPS/geozone, dan foto.
     *
     * @return array{fail: ?array, face_distance: ?float, lat: ?float, lng: ?float}
     */
    private function verifyIdentity(User $user, array $input, ?UploadedFile $photoFile): array
    {
        $fail = fn (int $status, string $code, string $message, array $extra = []) => [
            'fail' => $this->fail($status, $code, $message, $extra),
            'face_distance' => null,
            'lat' => null,
            'lng' => null,
        ];

        // 1. Validasi token sekali pakai (60 detik)
        $cachedToken = Cache::pull($this->tokenKey($user->id));
        if (!$cachedToken || !hash_equals($cachedToken, (string) ($input['attendance_token'] ?? ''))) {
            return $fail(422, 'TOKEN_EXPIRED', 'Sesi verifikasi wajah sudah kedaluwarsa. Silakan scan wajah ulang.');
        }

        // 1b. Lokasi palsu (aplikasi fake GPS terdeteksi oleh HP): tolak & catat.
        if (filter_var($input['is_mocked'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            Log::warning('Mobile attendance rejected: mock location', [
                'user_id' => $user->id,
                'lat' => $input['latitude'] ?? null,
                'lng' => $input['longitude'] ?? null,
            ]);
            return $fail(422, 'MOCK_LOCATION', 'Lokasi palsu terdeteksi. Matikan aplikasi pengubah lokasi (fake GPS), lalu coba lagi.');
        }

        // 2. Wajah. Bila wajah web terdaftar dan face-service aktif: foto absen dicek dengan model yang
        //    sama dengan absen web (lebih akurat). Selain itu: vektor MobileFaceNet dari HP (cara lama).
        if (!filter_var($input['liveness_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return $fail(422, 'LIVENESS_FAILED', 'Verifikasi wajah hidup gagal. Silakan scan ulang.');
        }

        $face = null;
        $webDescriptor = $this->webFace->enabled() ? $this->webFace->webDescriptor($user) : null;
        if ($webDescriptor !== null) {
            [$photoPath, $isTemp] = WebFaceVerifier::photoPath($photoFile, $input['photo'] ?? null);
            if ($photoPath !== null) {
                try {
                    $face = ['method' => 'web'] + $this->webFace->verify($user, $webDescriptor, $photoPath);
                } catch (\Throwable $e) {
                    Log::warning('face-service tidak tersedia, pakai verifikasi mobile', ['user_id' => $user->id, 'error' => $e->getMessage()]);
                } finally {
                    if ($isTemp) {
                        @unlink($photoPath);
                    }
                }
            }
        }

        if ($face === null) {
            if (empty($user->face_descriptor_mobile)) {
                return $fail(403, 'FACE_NOT_APPROVED', $user->face_mobile_status === 'pending'
                    ? 'Data wajah Anda masih menunggu persetujuan HR.'
                    : 'Data wajah belum terdaftar atau belum disetujui HR.', $this->faceService->status($user));
            }
            $face = ['method' => 'mobile'] + $this->faceService->verify($user, (array) ($input['face_descriptor'] ?? []));
        }

        if ($face['error']) {
            Log::warning('Mobile attendance face rejected', [
                'user_id' => $user->id, 'method' => $face['method'], 'code' => $face['error'], 'distance' => $face['distance'],
                'nearest_user_id' => $face['nearest_user_id'] ?? null, 'nearest_distance' => $face['nearest_distance'] ?? null,
            ]);
            return $fail(422, $face['error'], match ($face['error']) {
                'FACE_NOT_DETECTED' => 'Wajah tidak terlihat jelas di foto. Pastikan wajah di tengah dan cukup terang, lalu scan ulang.',
                'FACE_DIMENSION_MISMATCH' => 'Versi data wajah tidak cocok. Silakan daftar ulang wajah.',
                'FACE_REPLAY', 'FACE_INVALID' => 'Data wajah tidak valid. Silakan scan ulang.',
                default => 'Wajah tidak cocok dengan data yang terdaftar.',
            });
        }
        Log::info('Mobile attendance face verified', ['user_id' => $user->id, 'method' => $face['method'], 'distance' => $face['distance']]);
        $faceDistance = $face['distance'];

        // 3. Validasi GPS & Geozone (kecuali can_attend_anywhere, jadwal WFH, atau luar zona approved hari ini)
        $skipGeozone = (bool) $user->can_attend_anywhere
            || $user->hasWFHScheduleToday()
            || $user->hasOutsideZonecheduleToday();
        $lat = isset($input['latitude']) && is_numeric($input['latitude']) ? (float) $input['latitude'] : null;
        $lng = isset($input['longitude']) && is_numeric($input['longitude']) ? (float) $input['longitude'] : null;
        $accuracy = isset($input['accuracy']) && is_numeric($input['accuracy']) ? (float) $input['accuracy'] : INF;

        if (!$skipGeozone) {
            if ($lat === null || $lng === null) {
                return $fail(422, 'GPS_REQUIRED', 'Lokasi GPS wajib diaktifkan untuk absen.');
            }
            if ($accuracy > self::MAX_GPS_ACCURACY_METERS) {
                return $fail(422, 'GPS_INACCURATE', 'Akurasi GPS terlalu rendah (±' . round($accuracy) . ' m, batas ' . self::MAX_GPS_ACCURACY_METERS . ' m).');
            }

            $geozones = $user->geozones()->where('is_active', true)->get();
            if ($geozones->isEmpty()) {
                return $fail(400, 'NO_GEOZONES', 'Zona absen belum diatur untuk akun Anda. Hubungi HR.');
            }

            $inZone = false;
            foreach ($geozones as $zone) {
                if ($this->haversine($lat, $lng, (float) $zone->latitude, (float) $zone->longitude) <= (float) $zone->radius) {
                    $inZone = true;
                    break;
                }
            }
            if (!$inZone) {
                return $fail(422, 'OUTSIDE_GEOZONE', 'Anda berada di luar area absen yang diizinkan.');
            }
        }

        if (!$photoFile && empty($input['photo'])) {
            return $fail(422, 'PHOTO_REQUIRED', 'Foto absen wajib disertakan.');
        }

        return ['fail' => null, 'face_distance' => $faceDistance, 'lat' => $lat, 'lng' => $lng];
    }

    private function doCheckIn(User $user, Carbon $now, ?float $lat, ?float $lng, ?UploadedFile $photoFile, ?string $base64, ?float $faceDistance = null): array
    {
        $checkIn = $this->resolveCheckIn($user, $now);
        $actualTimeIn = $checkIn['time_in'];
        $alreadyToday = Attendance::where('user_id', $user->id)
            ->whereBetween('time_in', [$actualTimeIn->copy()->startOfDay(), $actualTimeIn->copy()->endOfDay()])
            ->exists();

        if ($alreadyToday) {
            return $this->fail(422, 'ALREADY_CHECKED_IN', 'Anda sudah check-in dan check-out hari ini.', ['next_action' => 'done']);
        }

        $photoPath = $this->storePhoto($photoFile, $base64, 'attendance/in');
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'time_in' => $actualTimeIn,
            'photo_in' => $photoPath,
            'check_in_lat' => $lat,
            'check_in_lng' => $lng,
        ] + $this->auditColumns(['source' => 'mobile', 'face_distance_in' => $faceDistance, 'liveness_verified' => true]));

        UserContextCacheService::forgetForUser($user->id);
        $this->dispatchRealtime($user, 'in', $attendance, $checkIn['status'], $checkIn['minutes_late']);

        return [
            'http_status' => 200,
            'success' => true,
            'message' => 'Berhasil check-in!',
            'data' => [
                'action' => 'in',
                'status' => $checkIn['status'],
                'minutes_late' => $checkIn['minutes_late'],
                'recorded_time' => $actualTimeIn->format('H:i'),
                'next_action' => 'out',
                'attendance_id' => $attendance->id,
            ],
        ];
    }

    private function doCheckOut(User $user, Attendance $attendance, Carbon $now, ?float $lat, ?float $lng, ?UploadedFile $photoFile, ?string $base64, ?float $faceDistance = null): array
    {
        $timeIn = Carbon::parse($attendance->time_in, self::TZ);
        $expected = $this->expectedCheckout($user, $timeIn);
        $missed = $now->gt($expected->copy()->addHours(self::MISSED_CHECKOUT_GRACE_HOURS));

        $requiredHours = $this->requiredHours($user);
        $workedHours = $timeIn->floatDiffInHours($now, false);

        if (!$missed && $workedHours < ($requiredHours - 0.01)) {
            $earliest = $timeIn->copy()->addMinutes((int) round($requiredHours * 60));
            return $this->fail(422, 'CHECKOUT_TOO_EARLY', 'Anda baru bekerja ' . number_format(max(0, $workedHours), 1) . ' jam. Check-out mulai pukul ' . $earliest->format('H:i') . '.', [
                'worked_hours' => round(max(0, $workedHours), 2),
                'required_hours' => $requiredHours,
                'earliest_checkout' => $earliest->format('H:i'),
                'next_action' => 'out',
            ]);
        }

        $photoPath = $this->storePhoto($photoFile, $base64, 'attendance/out');

        DB::transaction(function () use ($attendance, $now, $photoPath, $lat, $lng, $missed, $faceDistance) {
            $data = [
                'time_out' => $now,
                'photo_out' => $photoPath,
                'check_out_lat' => $lat,
                'check_out_lng' => $lng,
            ] + $this->auditColumns(['face_distance_out' => $faceDistance]);

            if ($this->hasMissedCheckoutColumns()) {
                $data['forgot_checkout'] = $missed;
                $data['checkout_scanned_at'] = $now;
            }

            $attendance->forceFill($data)->save();
        });

        UserContextCacheService::forgetForUser($user->id);
        $this->dispatchRealtime($user, $missed ? 'missed_out' : 'out', $attendance->fresh(), $missed ? 'missed_checkout' : 'checked_out', 0);

        return [
            'http_status' => 200,
            'success' => true,
            'message' => $missed ? 'Absen sebelumnya ditutup (lupa check-out). Silakan check-in untuk hari ini.' : 'Berhasil check-out!',
            'data' => [
                'action' => $missed ? 'missed_out' : 'out',
                'forgot_checkout' => $missed,
                'recorded_time' => $now->format('H:i'),
                'worked_hours' => round(max(0, $workedHours), 2),
                'next_action' => $missed ? 'in' : 'done',
                'attendance_id' => $attendance->id,
            ],
        ];
    }

    private function dispatchRealtime(User $user, string $action, Attendance $attendance, string $status, int $minutesLate): void
    {
        try {
            $atasanId = $user->karyawan_id
                ? DB::table('karyawans')->where('id', $user->karyawan_id)->value('atasan_id')
                : null;

            AttendanceRecorded::dispatch($user->id, $atasanId ? (int) $atasanId : null, [
                'user_id' => $user->id,
                'karyawan_id' => $user->karyawan_id,
                'user_name' => $user->name,
                'action' => $action,
                'status' => $status,
                'minutes_late' => $minutesLate,
                'attendance_id' => $attendance->id,
                'time_in' => $attendance->time_in ? Carbon::parse($attendance->time_in, self::TZ)->toIso8601String() : null,
                'time_out' => $attendance->time_out ? Carbon::parse($attendance->time_out, self::TZ)->toIso8601String() : null,
                'channel' => 'mobile',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Broadcast AttendanceRecorded failed', ['error' => $e->getMessage()]);
        }
    }

    private function storePhoto(?UploadedFile $file, ?string $base64, string $folder): string
    {
        if ($file) {
            return $file->store($folder, 'public');
        }

        $data = preg_replace('/^data:image\/\w+;base64,/', '', (string) $base64);
        $data = str_replace(' ', '+', $data);
        $path = $folder . '/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($path, base64_decode($data));

        return $path;
    }

    private function tokenKey(int $userId): string
    {
        return "attendance_mobile_token:{$userId}";
    }

    private function activeOverride(?int $workScheduleId, string $date): ?object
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
     * Jam mulai shift karyawan pada tanggal tsb (memperhitungkan override jadwal).
     * Null bila tanpa jadwal atau boleh absen kapan saja.
     */
    public function shiftStartFor(User $user, string $date): ?Carbon
    {
        $user->loadMissing('workSchedule');
        $schedule = $user->workSchedule;
        if (!$schedule || $user->can_anytime) {
            return null;
        }

        return $this->shiftWindow($schedule, $date)['start'];
    }

    private function shiftWindow(object $schedule, string $date): array
    {
        $override = $this->activeOverride((int) $schedule->id, $date);
        $startTime = ($override && $override->override_start_time) ? $override->override_start_time : $schedule->start_time;
        $endTime = ($override && $override->override_end_time) ? $override->override_end_time : $schedule->end_time;

        $start = Carbon::parse($date . ' ' . $startTime, self::TZ);
        if ($endTime) {
            $end = Carbon::parse($date . ' ' . $endTime, self::TZ);
            if (!empty($schedule->cross_midnight) && !empty($schedule->end_time_next_day) && $schedule->end_time_next_day > 0) {
                $end->addDays((int) $schedule->end_time_next_day);
            } elseif ($end->lte($start)) {
                $end->addDay();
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

    private function resolveCheckIn(User $user, Carbon $now): array
    {
        $schedule = $user->workSchedule;
        if (!$schedule || $user->can_anytime) {
            return ['time_in' => $now->copy(), 'status' => 'on_time', 'minutes_late' => 0];
        }

        $window = $this->shiftWindow($schedule, $now->toDateString());
        if (!empty($schedule->cross_midnight) && !$now->between($window['open'], $window['close'], true)) {
            $yesterday = $this->shiftWindow($schedule, $now->copy()->subDay()->toDateString());
            if ($now->between($yesterday['open'], $yesterday['close'], true)) {
                $window = $yesterday;
            }
        }

        if ($now->lt($window['start'])) {
            return ['time_in' => $window['start']->copy(), 'status' => 'early', 'minutes_late' => 0];
        }

        $minutesLate = (int) floor(abs($window['start']->diffInSeconds($now)) / 60);

        return [
            'time_in' => $now->copy(),
            'status' => $minutesLate > 0 ? 'late' : 'on_time',
            'minutes_late' => $minutesLate,
        ];
    }

    private function checkinWindows(User $user, Carbon $now): ?array
    {
        $schedule = $user->workSchedule;
        if (!$schedule || $user->can_anytime) {
            return null;
        }

        $dates = [$now->toDateString()];
        if (!empty($schedule->cross_midnight)) {
            $dates[] = $now->copy()->subDay()->toDateString();
        }

        return array_map(function ($d) use ($schedule) {
            $w = $this->shiftWindow($schedule, $d);
            return [
                'open' => $w['open']->toIso8601String(),
                'start' => $w['start']->toIso8601String(),
                'close' => $w['close']->toIso8601String(),
            ];
        }, $dates);
    }

    private function requiredHours(User $user): float
    {
        $h = (float) ($user->daily_work_hours ?: 9.0);
        return $h > 0 ? $h : 9.0;
    }

    /**
     * Perkiraan jam boleh pulang untuk absen masuk ini: jam masuk + jam kerja harian,
     * atau akhir shift bila lebih lambat. Aturan yang sama dipakai saat menolak checkout kepagian.
     */
    public function estimatedCheckout(User $user, Carbon $timeIn): Carbon
    {
        $user->loadMissing('workSchedule');

        return $this->expectedCheckout($user, $timeIn->copy()->timezone(self::TZ));
    }

    private function expectedCheckout(User $user, Carbon $timeIn): Carbon
    {
        $byHours = $timeIn->copy()->addMinutes((int) round($this->requiredHours($user) * 60));
        $schedule = $user->workSchedule;
        if (!$schedule || $user->can_anytime) {
            return $byHours;
        }

        $dates = [$timeIn->toDateString()];
        if (!empty($schedule->cross_midnight)) {
            $dates[] = $timeIn->copy()->subDay()->toDateString();
        }

        $shiftEnd = null;
        foreach ($dates as $d) {
            $w = $this->shiftWindow($schedule, $d);
            if ($timeIn->between($w['open'], $w['close'], true)) {
                $shiftEnd = $w['end'];
                break;
            }
        }
        $shiftEnd = $shiftEnd ?? $this->shiftWindow($schedule, $timeIn->toDateString())['end'];

        return $shiftEnd->gt($byHours) ? $shiftEnd->copy() : $byHours;
    }

    private function attendanceState(User $user, Carbon $now): array
    {
        $last = Attendance::where('user_id', $user->id)->latest('time_in')->first();
        if ($last && !$last->time_out) {
            $timeIn = Carbon::parse($last->time_in, self::TZ);
            $expected = $this->expectedCheckout($user, $timeIn);
            $missed = $now->gt($expected->copy()->addHours(self::MISSED_CHECKOUT_GRACE_HOURS));
            return [
                'next_action' => $missed ? 'missed_out' : 'out',
                'missed_date' => $missed ? $timeIn->format('d/m/Y') : null,
            ];
        }

        if ($last && $last->time_out && Carbon::parse($last->time_in, self::TZ)->isSameDay($now)) {
            return ['next_action' => 'done', 'missed_date' => null];
        }

        return ['next_action' => 'in', 'missed_date' => null];
    }

    /** Kolom audit hanya diisi bila migrasinya sudah dijalankan. */
    private function auditColumns(array $values): array
    {
        static $has = null;
        $has ??= Schema::hasColumn((new Attendance())->getTable(), 'face_distance_in');

        return $has ? $values : [];
    }

    private function hasMissedCheckoutColumns(): bool
    {
        static $has = null;
        if ($has === null) {
            $table = (new Attendance())->getTable();
            $has = Schema::hasColumn($table, 'forgot_checkout') && Schema::hasColumn($table, 'checkout_scanned_at');
        }
        return $has;
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);

        return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function fail(int $status, string $errorCode, string $message, array $extra = []): array
    {
        return [
            'http_status' => $status,
            'success' => false,
            'error_code' => $errorCode,
            'message' => $message,
            'data' => $extra,
        ];
    }
}

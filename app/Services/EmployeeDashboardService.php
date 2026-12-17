<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\Geozone;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aggregator 1-call untuk Mobile Home Dashboard & Daily Logs (Haadhir Karyawan).
 * Menggabungkan kehadiran hari ini, rekap bulanan, saldo cuti (Reguler + Additional terpisah),
 * alert cuti minus, badge pending, pengumuman aktif, dan unread notifications.
 */
class EmployeeDashboardService
{
    private const TZ = 'Asia/Jakarta';

    public function __construct(
        private readonly PeriodeCutiService $periodeCutiService,
        private readonly UserContextCacheService $contextCache
    ) {
    }

    public function buildHomePayload(User $user, ?Carbon $now = null): array
    {
        $now = $now ? $now->copy()->timezone(self::TZ) : Carbon::now(self::TZ);
        $karyawanId = $user->karyawan_id ? (int) $user->karyawan_id : null;
        $todayStr = $now->toDateString();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $monthStart = $now->copy()->startOfMonth()->startOfDay();
        $monthEnd = $now->copy()->endOfMonth()->endOfDay();
        $monthStartDate = $now->copy()->startOfMonth()->toDateString();
        $monthEndDate = $now->copy()->endOfMonth()->toDateString();

        $navCtx = $this->contextCache->forUser($user);
        $this->periodeCutiService->ensurePeriodsExist($now);

        // 1. Attendance hari ini + jadwal aktif
        $lastAttendance = Attendance::where('user_id', $user->id)
            ->latest('time_in')
            ->first(['id', 'time_in', 'time_out', 'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng']);

        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereBetween('time_in', [$todayStart, $todayEnd])
            ->first(['id', 'time_in', 'time_out']);

        $workSchedule = $user->work_schedule_id
            ? DB::table('work_schedules')
                ->where('id', $user->work_schedule_id)
                ->where('is_active', true)
                ->first(['id', 'name', 'start_time', 'end_time', 'is_shift', 'cross_midnight'])
            : null;

        $todayOverride = $user->work_schedule_id
            ? DB::table('schedule_overrides')
                ->where('work_schedule_id', $user->work_schedule_id)
                ->where('start_date', '<=', $todayStr)
                ->where('end_date', '>=', $todayStr)
                ->where('is_active', true)
                ->first(['override_start_time', 'override_end_time'])
            : null;

        $effectiveStart = $todayOverride->override_start_time ?? ($workSchedule->start_time ?? null);
        $effectiveEnd = $todayOverride->override_end_time ?? ($workSchedule->end_time ?? null);

        $lateStatus = null;
        if ($todayAttendance && $workSchedule && !$user->can_anytime && $effectiveStart && empty($navCtx['is_half_day_cuti'])) {
            $timeIn = Carbon::parse($todayAttendance->time_in, self::TZ);
            $schedStart = Carbon::parse($todayStr . ' ' . $effectiveStart, self::TZ);

            if ($timeIn->gt($schedStart)) {
                $mins = $timeIn->diffInMinutes($schedStart);
                $h = intdiv($mins, 60);
                $m = $mins % 60;
                $lateStatus = [
                    'status' => 'late',
                    'minutes' => $mins,
                    'label' => 'Terlambat ' . trim(($h > 0 ? "{$h} jam " : '') . ($m > 0 ? "{$m} menit" : '')),
                ];
            } elseif ($timeIn->lt($schedStart)) {
                $lateStatus = ['status' => 'early', 'minutes' => 0, 'label' => 'Lebih Awal'];
            } else {
                $lateStatus = ['status' => 'on_time', 'minutes' => 0, 'label' => 'Tepat Waktu'];
            }
        }

        // 2. Rekap Bulanan (sargable range queries)
        $hadirCount = Attendance::where('user_id', $user->id)
            ->whereBetween('time_in', [$monthStart, $monthEnd])
            ->count();

        $sakitCount = 0;
        $cutiCount = 0;
        if ($karyawanId) {
            $sakitRow = DB::selectOne("
                SELECT COALESCE(SUM(DATEDIFF(LEAST(end_date, ?), GREATEST(start_date, ?)) + 1), 0) AS total
                FROM pengajuan_sakits
                WHERE karyawan_id = ? AND status = 'approved'
                  AND start_date <= ? AND end_date >= ?
            ", [$monthEndDate, $monthStartDate, $karyawanId, $monthEndDate, $monthStartDate]);
            $sakitCount = (int) ($sakitRow->total ?? 0);

            $cutiRow = DB::selectOne("
                SELECT COALESCE(SUM(DATEDIFF(LEAST(end_date, ?), GREATEST(start_date, ?)) + 1), 0) AS total
                FROM pengajuan_cutis
                WHERE karyawan_id = ? AND status = 'approved'
                  AND start_date <= ? AND end_date >= ?
            ", [$monthEndDate, $monthStartDate, $karyawanId, $monthEndDate, $monthStartDate]);
            $cutiCount = (int) ($cutiRow->total ?? 0);
        }

        $lupaCheckoutCount = (int) DB::table('v_lupa_checkout')
            ->where('user_id', $user->id)
            ->where('bulan', $now->month)
            ->where('tahun', $now->year)
            ->where('is_lupa_checkout', 1)
            ->count();

        $lateCount = 0;
        if ($workSchedule && !$user->can_anytime) {
            $lateRow = DB::selectOne("
                SELECT COUNT(*) AS cnt
                FROM attendances a
                INNER JOIN work_schedules ws ON ws.id = ?
                LEFT JOIN schedule_overrides so ON so.work_schedule_id = ws.id
                    AND so.is_active = 1
                    AND DATE(a.time_in) BETWEEN so.start_date AND so.end_date
                LEFT JOIN pengajuan_cutis pc ON pc.karyawan_id = ?
                    AND pc.status = 'approved'
                    AND DATE(a.time_in) BETWEEN pc.start_date AND pc.end_date
                LEFT JOIN cutis c ON pc.cuti_id = c.id AND c.is_half_day = 1
                WHERE a.user_id = ?
                  AND a.time_in BETWEEN ? AND ?
                  AND TIME(a.time_in) > COALESCE(so.override_start_time, ws.start_time)
                  AND c.id IS NULL
            ", [$workSchedule->id, $karyawanId ?? 0, $user->id, $monthStart->format('Y-m-d H:i:s'), $monthEnd->format('Y-m-d H:i:s')]);
            $lateCount = (int) ($lateRow->cnt ?? 0);
        }

        // 3. Saldo Cuti (2 Periode + Additional Terpisah + Alert Minus)
        $cutiSummary = $this->buildCutiSummary($karyawanId, $now, (bool) ($navCtx['show_fitur_cuti'] ?? true));

        // 4. Geozones aktif user
        $geozones = $user->can_attend_anywhere
            ? Geozone::where('is_active', true)->get(['id', 'name', 'latitude', 'longitude', 'radius'])
            : $user->geozones()->where('is_active', true)->get(['geozones.id', 'geozones.name', 'geozones.latitude', 'geozones.longitude', 'geozones.radius']);

        // 5. Pengumuman aktif & unread notification count
        $announcements = $this->getActiveAnnouncements(5, $todayStr);

        $unreadNotifications = Schema::hasTable('notifications')
            ? $user->unreadNotifications()->count()
            : 0;

        $karyawan = $karyawanId
            ? DB::table('karyawans')->where('id', $karyawanId)->first(['id', 'nik', 'nama_lengkap', 'start_date_cuti'])
            : null;

        $isMuslim = app(PrayerTimeService::class)->isMuslim($user);

        return [
            'server_time' => $now->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'initials' => $user->initials,
                'role' => $user->role,
                'photo_url' => $user->photo_url,
                'has_photo' => (bool) $user->photo,
                'karyawan_id' => $karyawanId,
                'nik' => $karyawan->nik ?? null,
                'start_date_cuti' => $karyawan->start_date_cuti ?? null,
                'is_atasan' => (bool) ($navCtx['is_atasan'] ?? false),
                'show_fitur_cuti' => (bool) ($navCtx['show_fitur_cuti'] ?? true),
                'can_attend_anywhere' => (bool) $user->can_attend_anywhere,
                // Menu & pengingat waktu sholat hanya untuk karyawan beragama Islam.
                'is_muslim' => $isMuslim,
                'jabatan' => $this->jabatan($karyawanId),
                // Menu approval reimbursement (sama dengan web: karyawan_id penyetuju).
                'can_approve_reimbursement' => \App\Support\ReimbursementAccess::canApprove($user),
                ...app(\App\Services\FaceMobileService::class)->status($user),
            ],
            'schedule' => [
                'can_anytime' => (bool) $user->can_anytime,
                'name' => $workSchedule->name ?? ($user->can_anytime ? 'Flexible Schedule' : null),
                'start_time' => $effectiveStart ? substr($effectiveStart, 0, 5) : null,
                'end_time' => $effectiveEnd ? substr($effectiveEnd, 0, 5) : null,
            ],
            // Kontrak PKWT dengan tanggal akhir (karyawan tetap/lainnya: null).
            'contract' => $this->pkwtContract($karyawanId, $now),
            // Absen sebelumnya lupa pulang (v_lupa_checkout): ingatkan hari ini.
            'missed_checkout_reminder' => $this->missedCheckoutReminder($user, $now),
            'attendance_today' => [
                'has_open_session' => (bool) ($lastAttendance && !$lastAttendance->time_out),
                'time_in' => $todayAttendance && $todayAttendance->time_in
                    ? Carbon::parse($todayAttendance->time_in, self::TZ)->format('H:i')
                    : null,
                'time_out' => $todayAttendance && $todayAttendance->time_out
                    ? Carbon::parse($todayAttendance->time_out, self::TZ)->format('H:i')
                    : null,
                'late_status' => $lateStatus,
                // Perkiraan jam pulang (absen masuk hari ini yang belum pulang).
                'estimated_checkout' => $todayAttendance && $todayAttendance->time_in && !$todayAttendance->time_out
                    ? app(AttendanceMobileService::class)
                        ->estimatedCheckout($user, Carbon::parse($todayAttendance->time_in, self::TZ))
                        ->format('H:i')
                    : null,
                'geozones' => $geozones,
                // Sesi terbuka dari hari sebelumnya (belum absen pulang) → kartu status "Kemarin".
                'previous_open_session' => $this->previousOpenSession($user, $lastAttendance, $now),
                // Hari ini tidak perlu absen: libur / akhir pekan / cuti / sakit / WFH.
                'day_off' => $todayAttendance ? null : $this->dayOff($user, $workSchedule, $now),
            ],
            // Kartu beranda: waktu sholat berikutnya (khusus muslim).
            'next_prayer' => $isMuslim ? $this->nextPrayer($user, $now) : null,
            'monthly_summary' => [
                'month' => $now->format('Y-m'),
                'hadir' => $hadirCount,
                'sakit' => $sakitCount,
                'cuti' => $cutiCount,
                'late' => $lateCount,
                'lupa_checkout' => $lupaCheckoutCount,
            ],
            'leave' => $cutiSummary,
            'badges' => [
                'pending_cuti' => (int) ($navCtx['pending_cuti'] ?? 0),
                'pending_sakit' => (int) ($navCtx['pending_sakit'] ?? 0),
                'pending_ipc' => (int) ($navCtx['pending_ipc'] ?? 0),
                'pending_outside' => (int) ($navCtx['pending_outside'] ?? 0),
                'pending_atasan' => (int) ($navCtx['pending_atasan'] ?? 0),
                'unread_notifications' => $unreadNotifications,
            ],
            'flags' => [
                'has_wfh_today' => (bool) ($navCtx['has_wfh_today'] ?? false),
                'has_wfh_history' => (bool) ($navCtx['has_wfh_history'] ?? false),
                'has_outside_zone_today' => (bool) ($navCtx['has_outside_zone_today'] ?? false),
                'is_half_day_cuti' => (bool) ($navCtx['is_half_day_cuti'] ?? false),
                'has_active_ipc' => (bool) ($navCtx['has_active_ipc'] ?? false),
            ],
            'announcements' => $announcements,
        ];
    }

    /** Jabatan terbaru karyawan (view yang sama dengan halaman Akun). */
    public function jabatan(?int $karyawanId): ?string
    {
        if (!$karyawanId) {
            return null;
        }

        try {
            $row = DB::table('v_karyawan_jabatan_and_perusahaan_new')->where('id', $karyawanId)->first();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        $name = trim((string) ($row->nama_jabatan_terbaru ?? ($row->nama_jabatan ?? '')));

        return $name !== '' ? $name : null;
    }

    /** Absen terakhir dari hari sebelumnya yang belum pulang (maks 36 jam lalu). */
    public function previousOpenSession(User $user, ?Attendance $last, Carbon $now): ?array
    {
        if (!$last || $last->time_out || !$last->time_in) {
            return null;
        }

        $timeIn = Carbon::parse($last->time_in, self::TZ);
        if ($timeIn->gte($now->copy()->startOfDay()) || $timeIn->lt($now->copy()->subHours(36))) {
            return null;
        }

        return [
            'date' => $timeIn->toDateString(),
            'time_in' => $timeIn->format('H:i'),
            'is_yesterday' => $timeIn->isSameDay($now->copy()->subDay()),
            'estimated_checkout' => app(AttendanceMobileService::class)->estimatedCheckout($user, $timeIn)->format('H:i'),
        ];
    }

    /**
     * Alasan hari ini tidak perlu absen, aturan sama dengan pengingat absen:
     * cuti penuh / sakit / WFH disetujui, tanggal merah, atau Sabtu-Minggu bagi non-shift.
     *
     * @return array{kind: string, label: string, note?: string}|null
     */
    public function dayOff(User $user, ?object $workSchedule, Carbon $now): ?array
    {
        $date = $now->toDateString();

        if ($blocked = app(AttendanceMobileService::class)->blockedToday($user, $date)) {
            return [
                'kind' => $blocked['kind'],
                'label' => match ($blocked['kind']) {
                    'leave' => 'Sedang Cuti',
                    'sick' => 'Izin Sakit',
                    'wfh' => 'Jadwal WFH',
                    default => 'Tidak Perlu Absen',
                },
            ];
        }

        $holiday = \App\Models\PublicHoliday::where('is_active', 1)->whereDate('date', $date)->value('holiday_name');
        if ($holiday) {
            return ['kind' => 'holiday', 'label' => 'Hari Libur', 'note' => $holiday];
        }

        if ($now->isWeekend() && empty($workSchedule?->is_shift)) {
            return ['kind' => 'weekend', 'label' => 'Libur Akhir Pekan'];
        }

        return null;
    }

    /** Waktu sholat berikutnya; gangguan jadwal tidak boleh menjatuhkan beranda. */
    private function nextPrayer(User $user, Carbon $now): ?array
    {
        try {
            return app(PrayerTimeService::class)->nextPrayer($user, $now);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Hari absen terakhir sebelum hari ini tercatat lupa absen pulang → kembalikan tanggalnya,
     * supaya beranda mengingatkan "jangan lupa checkout lagi". Hanya bila masih ≤ 4 hari
     * (menutup akhir pekan), agar pengingat lama tidak terus muncul.
     */
    public function missedCheckoutReminder(User $user, Carbon $now): ?array
    {
        $prev = Attendance::where('user_id', $user->id)
            ->where('time_in', '<', $now->copy()->startOfDay())
            ->latest('time_in')
            ->value('time_in');
        if (!$prev) {
            return null;
        }

        $date = Carbon::parse($prev, self::TZ)->startOfDay();
        if ($date->diffInDays($now->copy()->startOfDay()) > 4) {
            return null;
        }

        $missed = DB::table('v_lupa_checkout')
            ->where('user_id', $user->id)
            ->whereDate('tanggal_lupa', $date->toDateString())
            ->where('is_lupa_checkout', 1)
            ->exists();

        return $missed
            ? [
                'date' => $date->toDateString(),
                'is_yesterday' => $date->isSameDay($now->copy()->subDay()),
            ]
            : null;
    }

    /** Kontrak terakhir bila PKWT dan punya tanggal akhir, lengkap dengan sisa hari. */
    public function pkwtContract(?int $karyawanId, Carbon $now): ?array
    {
        if (!$karyawanId) {
            return null;
        }

        $k = DB::table('v_kontrak_karyawan_terakhir as vk')
            ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
            ->where('vk.karyawan_id', $karyawanId)
            ->first(['vk.end_date_kontrak', 'vk.start_date_kontrak', 'vk.no_kontrak', 'jk.kode_kontrak', 'jk.nama_kontrak']);

        if (!$k || strtoupper((string) $k->kode_kontrak) !== 'PKWT' || empty($k->end_date_kontrak)) {
            return null;
        }

        $end = Carbon::parse($k->end_date_kontrak, self::TZ)->startOfDay();
        $daysLeft = (int) $now->copy()->startOfDay()->diffInDays($end, false);

        return [
            'kode' => $k->kode_kontrak,
            'nama' => $k->nama_kontrak,
            'no_kontrak' => $k->no_kontrak,
            'start_date' => $k->start_date_kontrak,
            'end_date' => $end->toDateString(),
            'days_left' => $daysLeft,
            'is_expired' => $daysLeft < 0,
        ];
    }

    public function getActiveAnnouncements(int $limit = 10, ?string $todayStr = null): array
    {
        if (!Schema::hasTable('announcements')) {
            return [];
        }

        $todayStr ??= Carbon::now(self::TZ)->toDateString();

        return DB::table('announcements')
            ->where('is_active', true)
            ->where(function ($q) use ($todayStr) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $todayStr);
            })
            ->where(function ($q) use ($todayStr) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $todayStr);
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'title', 'description', 'image', 'start_date', 'end_date', 'created_at'])
            ->map(fn ($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'description' => $a->description,
                'image_url' => $a->image ? asset('storage/' . $a->image) : null,
                'start_date' => $a->start_date,
                'end_date' => $a->end_date,
                'created_at' => $a->created_at,
            ])
            ->all();
    }

    public function getDailyLogs(User $user, int $days = 7): array
    {
        if (!$user->karyawan_id) {
            return [];
        }

        $now = Carbon::now(self::TZ);
        $from = $now->copy()->subDays(max($days - 1, 0))->toDateString();

        return DailyLog::where('karyawan_id', $user->karyawan_id)
            ->where('tanggal', '>=', $from)
            ->orderByDesc('tanggal')
            ->limit($days)
            ->get(['tanggal', 'tipe_log', 'status_kehadiran', 'keterangan'])
            ->map(fn ($row) => [
                'tanggal' => $row->tanggal,
                'tipe_log' => $row->tipe_log,
                'status_kehadiran' => $row->status_kehadiran,
                'keterangan' => $row->keterangan,
            ])
            ->all();
    }

    public function buildCutiSummary(?int $karyawanId, Carbon $now, bool $showFiturCuti): array
    {
        if (!$karyawanId || !$showFiturCuti) {
            return [
                'enabled' => false,
                'total_sisa_cuti' => 0.0,
                'cards' => [],
                'show_popup_cuti_minus' => false,
                'minus_alerts' => [],
            ];
        }

        $periodeAktif = $this->periodeCutiService->getActivePeriod($now);
        $periodeRollover = $this->periodeCutiService->getRolloverPeriod($now);
        $periodeUpcoming = $this->periodeCutiService->getUpcomingPeriod($now);

        $ids = collect([$periodeAktif?->id, $periodeRollover?->id, $periodeUpcoming?->id])->filter()->values()->all();
        $saldoMap = !empty($ids)
            ? DB::table('saldo_cutis_view')
                ->where('karyawan_id', $karyawanId)
                ->whereIn('periode_cuti_id', $ids)
                ->get()
                ->keyBy('periode_cuti_id')
            : collect();

        $saldoAktif = $periodeAktif ? $saldoMap->get($periodeAktif->id) : null;
        $saldoRollover = $periodeRollover ? $saldoMap->get($periodeRollover->id) : null;
        $saldoUpcoming = $periodeUpcoming ? $saldoMap->get($periodeUpcoming->id) : null;

        $cards = [];
        $minusAlerts = [];

        $formatPeriod = fn ($p, $s, string $kind) => [
            'kind' => $kind,
            'periode_cuti_id' => $p?->id,
            'periode_tahun' => $p?->periode_tahun,
            'expired_cuti_end' => $p?->expired_cuti_end,
            'jatah_tahunan' => $s ? (float) $s->jatah_tahunan : 0.0,
            'jatah_berjalan' => $s ? (float) $s->jatah_berjalan : 0.0,
            'additional_cuti' => $s ? (float) ($s->additional_cuti ?? 0) : 0.0,
            'bonus_masa_kerja' => $s ? (float) ($s->bonus_masa_kerja ?? 0) : 0.0,
            'balance_cuti' => $s ? (float) $s->balance_cuti : 0.0,
            'cuti_terpakai' => $s ? (float) $s->cuti_terpakai : 0.0,
            'sisa_cuti' => $s ? (float) $s->sisa_cuti : 0.0,
            'status_periode' => $s->status_periode ?? ($kind === 'upcoming' ? 'belum_aktif' : 'aktif'),
        ];

        $sisaAktif = $saldoAktif ? (float) $saldoAktif->sisa_cuti : 0.0;
        $sisaRollover = $saldoRollover ? (float) $saldoRollover->sisa_cuti : 0.0;

        // Rollover tampil selama masih berlaku menurut expired_cuti_end (HR bisa memperpanjang
        // lewat 30 Juni, mis. s/d 30 Des), bukan hanya Jan–Jun.
        if ($now->month <= 6 || $periodeRollover) {
            $cards[] = $formatPeriod($periodeRollover, $saldoRollover, 'rollover');
            $cards[] = $formatPeriod($periodeAktif, $saldoAktif, 'aktif');
            $totalSisa = round(max(0.0, $sisaRollover) + $sisaAktif, 2);

            if ($saldoRollover && $sisaRollover < 0) {
                $minusAlerts[] = $formatPeriod($periodeRollover, $saldoRollover, 'rollover');
            }
            if ($saldoAktif && $sisaAktif < 0) {
                $minusAlerts[] = $formatPeriod($periodeAktif, $saldoAktif, 'aktif');
            }
        } else {
            $cards[] = $formatPeriod($periodeAktif, $saldoAktif, 'aktif');
            $cards[] = $formatPeriod($periodeUpcoming, $saldoUpcoming, 'upcoming');
            $totalSisa = round($sisaAktif, 2);

            if ($saldoAktif && $sisaAktif < 0) {
                $minusAlerts[] = $formatPeriod($periodeAktif, $saldoAktif, 'aktif');
            }
        }

        return [
            'enabled' => true,
            'total_sisa_cuti' => $totalSisa,
            'cards' => $cards,
            'show_popup_cuti_minus' => !empty($minusAlerts),
            'minus_alerts' => $minusAlerts,
        ];
    }
}

@extends('layouts.master')

@section('title', 'Beranda')

@php
    $u = auth()->user();
    $karyawanId = $u->karyawan_id;
    $words = preg_split('/\s+/', trim($u->name));
    $initials = strtoupper(substr($words[0] ?? '', 0, 1) . substr($words[1] ?? '', 0, 1));
    $firstName = $words[0] ?? $u->name;
    $nowJkt = now('Asia/Jakarta');
    $hour = (int) $nowJkt->format('H');
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $fmtHari = fn ($n) => rtrim(rtrim(number_format((float) $n, 1, '.', ''), '0'), '.');

    // ---- Status hari ini ----
    $todayIn = $lastAttendance && $lastAttendance->time_in
        && \Carbon\Carbon::parse($lastAttendance->time_in)->isSameDay($nowJkt) ? \Carbon\Carbon::parse($lastAttendance->time_in) : null;
    $openSession = $lastAttendance && $lastAttendance->time_in && !$lastAttendance->time_out;
    $todayOut = $todayIn && $lastAttendance->time_out ? \Carbon\Carbon::parse($lastAttendance->time_out) : null;

    // ---- Konteks menu (sama dengan dashboard lama) ----
    $pendingSakit = DB::table('pengajuan_sakits')->where('status', 'pending')->where('karyawan_id', $karyawanId)->count();
    $pendingCuti = DB::table('pengajuan_cutis')->where('status', 'pending')->where('karyawan_id', $karyawanId)->count();
    $pendingIpc = DB::table('izin_pulang_cepats')->where('status', 'pending')->where('karyawan_id', $karyawanId)->count();
    $pendingOutside = DB::table('outside_zones')->where('status', 'pending')->where('karyawan_id', $karyawanId)->count();

    $hasActiveIpc = $karyawanId && DB::table('izin_pulang_cepats')
        ->where('karyawan_id', $karyawanId)->where('status', 'approved')
        ->whereDate('date', $nowJkt->toDateString())->exists();

    $isAtasan = false;
    $pendingAtasan = 0;
    if ($u->karyawan) {
        $isAtasan = (bool) $u->karyawan->is_atasan;
        if ($isAtasan) {
            $pendingAtasan = DB::table('pengajuan_cutis')->where('atasan_id', $karyawanId)->where('status', 'pending')->count()
                + DB::table('outside_zones')->where('atasan_id', $karyawanId)->where('status', 'pending')->count();
        }
    }
    if ($karyawanId) {
        $kar = \App\Models\Karyawan::find($karyawanId);
        if ($kar && $kar->bawahan()->count() > 0) {
            $isAtasan = true;
        }
    }

    $canReimburse = \App\Support\ReimbursementAccess::canApprove($u);
    $pendingReimburse = 0;
    if ($canReimburse) {
        try {
            $pendingReimburse = app(\App\Services\ReimbursementApiService::class)->getPendingCount(true);
        } catch (\Throwable $e) {
            \Log::warning('Failed to get reimbursement pending count: ' . $e->getMessage());
        }
    }

    $logToday = DB::table('v_daily_attendance_log')->where('karyawan_id', $karyawanId)->where('tanggal', $nowJkt->toDateString())->first();
    $isHalfDayCuti = DB::table('pengajuan_cutis as pc')
        ->join('cutis as c', 'pc.cuti_id', '=', 'c.id')
        ->where('pc.karyawan_id', $karyawanId)->where('pc.status', 'approved')->where('c.is_half_day', 1)
        ->where('pc.start_date', '<=', $nowJkt->toDateString())->where('pc.end_date', '>=', $nowJkt->toDateString())
        ->exists();
    $showAttendanceMenu = !$logToday || $logToday->tipe_log === 'attendance' || $isHalfDayCuti;
    $wfhToday = $u->hasWFHScheduleToday();
    $outsideToday = $u->hasOutsideZonecheduleToday();

    // Tombol utama di header
    $cta = null;
    if ($showAttendanceMenu && $outsideToday) {
        $cta = [route('attendance.anywhere'), $openSession ? 'Absen pulang' : 'Absen luar kantor'];
    } elseif ($showAttendanceMenu && !$wfhToday) {
        $cta = [route('attendance.create'), $openSession ? 'Absen pulang' : 'Absen masuk'];
    } elseif ($wfhToday) {
        $cta = [route('createwfh.index'), 'Absen WFH'];
    }

    $ico = fn ($f) => asset('assets/media/menu-icons/' . $f . '.png');
    // [label, url, ikon, badge, tag, tagWarn]
    $menu = [['Riwayat', route('attendancereport.index'), 'history', 0, null, false]];
    if ($showFiturCuti) {
        $menu[] = ['Cuti', url('/manage-pengajuancuti'), 'leave', $pendingCuti, null, false];
    }
    $menu[] = ['Sakit', url('/manage-pengajuansakit'), 'sick', $pendingSakit, null, false];
    $menu[] = ['Pulang cepat', url('/manage-izinpulcep'), 'early_checkout', $pendingIpc, null, false];
    $menu[] = ['Luar kantor', url('/manage-outsidezones'), 'outside_office', $pendingOutside, null, false];
    if ($u->hasWfhHistory()) {
        $menu[] = ['Riwayat WFH', url('/manage-pengajuanwfh'), 'wfh', 0, null, false];
    }
    $menu[] = ['Slip gaji', route('payroll.my-payroll'), 'payroll', 0, null, false];
    $menu[] = ['Dokumen A1', route('my-files.index'), 'document_a1', 0, null, false];
    $menu[] = ['Task list', route('manage-tasklist.index'), 'task_list', 0, null, false];
    if ($isAtasan) {
        $menu[] = ['Persetujuan', url('/dashboard/atasan'), 'supervisor_approvals', $pendingAtasan, null, false];
    }
    if ($canReimburse) {
        $menu[] = ['Approval reimburse', route('reimbursement-approval.index'), 'ki:wallet', $pendingReimburse, null, false];
    }
    $menu[] = ['Kesehatan', route('manage-kesehatan.index'), 'health', 0, null, false];
    $menu[] = ['Notifikasi', route('notifications.index'), 'notifications', 0, null, false];
    $menu[] = ['Profil', url('/profile'), 'profile', 0, null, false];

    // Menu tampil 2 baris (HP 4 kolom, desktop 7 kolom); sisanya di "Lainnya".
    $menuLimitMobile = count($menu) > 8 ? 7 : 8;
    $menuLimitDesktop = count($menu) > 14 ? 13 : 14;

    // Kartu kuning: aksi yang cuma muncul hari tertentu (sama dengan app).
    $activeCards = [];
    if ($hasActiveIpc) {
        $activeCards[] = ['Izin pulang cepat disetujui', 'Kalau udah siap pulang lebih awal, absen pulang dari sini, ya.', route('absenizinpulcep.create'), 'early_checkout', 'Absen pulang'];
    }
    if ($isHalfDayCuti) {
        $activeCards[] = ['Cuti setengah hari hari ini', 'Kalau udah siap pulang lebih awal, absen pulang dari sini, ya.', url('/absensicutisetengahhari/create'), 'early_checkout', 'Absen pulang'];
    }
    if ($showAttendanceMenu && $outsideToday) {
        $activeCards[] = ['Izin luar kantor aktif', 'Izin luar kantormu hari ini udah disetujui. Kamu bisa absen dari lokasi tugas.', url('/attendance-anywhere'), 'outside_office', 'Absen di sini'];
    }
    if ($wfhToday) {
        $activeCards[] = ['Hari ini jadwal WFH', 'Absen bisa dari mana saja, lokasi tetap direkam.', url('/createwfh'), 'wfh', 'Absen WFH'];
    }
@endphp

@section('content')
<div class="hd-dash" id="kt_app_content_container" data-rt-live="user-content">

    {{-- ===== Header: sapaan, jam, status hari ini ===== --}}
    <div class="hd-hero {{ $openSession ? 'is-open' : '' }}">
        <div class="row g-4 align-items-center position-relative" style="z-index: 1;">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-4">
                    <div class="hd-avatar">{{ $initials }}</div>
                    <div class="min-w-0">
                        <div class="hd-hi">{{ $greeting }},</div>
                        <div class="hd-name text-truncate">{{ $u->name }}</div>
                    </div>
                </div>
                <div class="hd-chiprow mt-2">
                    @if($scheduleInfo['can_anytime'])
                        <span class="hd-pill"><i class="ki-outline ki-time text-white"></i> Jadwal fleksibel</span>
                    @else
                        <span class="hd-pill">
                            <i class="ki-outline ki-calendar text-white"></i>
                            {{ $scheduleInfo['schedule_name'] }}@if($scheduleInfo['work_hours']) · {{ $scheduleInfo['work_hours'] }}@endif
                        </span>
                    @endif
                    @if($lateStatus)
                        <span class="hd-pill {{ $lateStatus['status'] === 'late' ? 'warn' : 'ok' }}">
                            <i class="ki-outline {{ $lateStatus['status'] === 'late' ? 'ki-cross-circle' : 'ki-check-circle' }}"></i>
                            {{ $lateStatus['text'] }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="col-lg-5">
                <div class="d-flex flex-column align-items-lg-end gap-3">
                    <div class="text-lg-end">
                        <div class="hd-clock" data-time>--:--</div>
                        <div class="hd-date">{{ $nowJkt->locale('id')->translatedFormat('l, j F Y') }}</div>
                    </div>
                    <div class="hd-hero-today d-flex flex-wrap gap-3 align-items-stretch justify-content-lg-end w-100">
                        <div class="hd-today">
                            <div class="lbl">Masuk</div>
                            <div class="val">{{ $todayIn ? $todayIn->format('H:i') : '—' }}</div>
                        </div>
                        <div class="hd-today">
                            <div class="lbl">Pulang</div>
                            <div class="val">{{ $todayOut ? $todayOut->format('H:i') : ($openSession ? 'Belum' : '—') }}</div>
                        </div>
                        @if($cta)
                            <a href="{{ $cta[0] }}" class="hd-cta align-self-center">
                                <i class="ki-outline ki-scan-barcode fs-3" style="color: var(--hd-night);"></i>{{ $cta[1] }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Popup cuti minus & pengumuman (sama dengan sebelumnya) --}}
    @include('dashboard.dashboard-user.partials.popup-cuti-minus')
    @include('dashboard.dashboard-user.partials.announcement')

    <div class="hd-grid">
            {{-- ===== Rekap bulan ini + saldo cuti (satu kartu, di HP naik di atas header navy) ===== --}}
            <div class="hd-card hd-a-summary">
                <div class="hd-sum-rekap">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="hd-card-title">Rekap {{ $nowJkt->locale('id')->translatedFormat('F Y') }}</h3>
                        <a href="{{ route('attendancereport.index') }}" class="hd-link">Lihat riwayat</a>
                    </div>
                <div class="hd-stats">
                    <div class="hd-stat green"><div class="n">{{ $hadir }}</div><div class="l">Hadir</div></div>
                    <div class="hd-stat amber"><div class="n">{{ $sakit }}</div><div class="l">Sakit</div></div>
                    <div class="hd-stat blue"><div class="n">{{ $cuti }}</div><div class="l">Cuti</div></div>
                    <div class="hd-stat red"><div class="n">{{ $totalLate }}</div><div class="l">Terlambat</div></div>
                    <div class="hd-stat violet"><div class="n">{{ $totalLupaCheckout }}</div><div class="l">Lupa pulang</div></div>
                </div>
                </div>
                @if($showFiturCuti)
                    <div class="hd-sum-leave">
                        <h3 class="hd-card-title mb-3">Sisa cuti</h3>
                    <div class="hd-leave mb-3">
                        @foreach(($cutiCards ?? []) as $card)
                            <div class="hd-leave-card">
                                <div class="n text-{{ $card['theme'] }}">{{ $fmtHari($card['value']) }}</div>
                                <div class="l">{{ $card['title'] }}</div>
                                <div class="s per"><span class="badge badge-light-{{ $card['theme'] }}">{{ $card['badge'] }}</span></div>
                                @if(!empty($card['additional']) && $card['additional'] > 0)
                                    <div class="s extra">Reguler {{ $fmtHari($card['jatah_berjalan'] ?? 0) }} · <span class="fw-semibold text-success">+{{ $fmtHari($card['additional']) }} additional</span></div>
                                @endif
                                @if(!empty($card['is_minus']))
                                    <div class="s minus"><span class="badge badge-danger">Minus {{ $fmtHari(abs($card['value'])) }} hari</span></div>
                                @elseif(!empty($card['is_upcoming']))
                                    <div class="s extra">Aktif mulai 1 Jan {{ $nowJkt->year + 1 }}
                                        @if(!empty($card['bonus_upcoming']) && $card['bonus_upcoming'] > 0)
                                            <span class="text-success fw-semibold">(+{{ $fmtHari($card['bonus_upcoming']) }} hari additional masuk ke periode sebelumnya)</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="hd-leave-total {{ $totalSisaCuti < 0 ? 'is-minus' : '' }}" style="background: {{ $totalSisaCuti < 0 ? '#fef2f2' : 'var(--hd-blue-soft)' }};">
                        <div>
                            <div class="hd-card-sub fw-semibold">Total sisa cuti</div>
                            <div class="fw-bolder fs-3" style="color: {{ $totalSisaCuti < 0 ? '#dc2626' : 'var(--hd-blue)' }};">{{ $fmtHari($totalSisaCuti) }} hari</div>
                        </div>
                        <i class="ki-outline ki-calendar-tick fs-2x" style="color: {{ $totalSisaCuti < 0 ? '#dc2626' : 'var(--hd-blue)' }};"></i>
                    </div>
                    @if($totalSisaCuti < 0)
                        <div class="fs-8 mt-2" style="color: #991b1b;">Kelebihan {{ $fmtHari(abs($totalSisaCuti)) }} hari akan diperhitungkan dalam penggajian oleh HR.</div>
                    @endif
                    </div>
                @endif
            </div>

            {{-- ===== Kartu kuning: aksi aktif hari ini (di bawah kartu rekap) ===== --}}
            @if(count($activeCards))
                <div class="hd-a-active d-flex flex-column gap-3">
                @foreach($activeCards as [$cTitle, $cText, $cUrl, $cIcon, $cBtn])
                    <a href="{{ $cUrl }}" class="hd-active">
                        <span class="ic"><img src="{{ $ico($cIcon) }}" alt=""></span>
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="ttl">{{ $cTitle }}</span>
                                <span class="hd-on">Aktif</span>
                            </span>
                            <span class="txt">{{ $cText }}</span>
                        </span>
                        <span class="btn-go">{{ $cBtn }} <i class="ki-outline ki-arrow-right"></i></span>
                    </a>
                @endforeach
                </div>
            @endif

            {{-- ===== Menu ===== --}}
            <div class="hd-card hd-a-menu">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="hd-card-title">Menu</h3>
                </div>
                <div class="hd-menu">
                    @foreach($menu as $i => [$label, $url, $icon, $badge, $tag, $tagWarn])
                        <a href="{{ $url }}" class="hd-tile {{ $i >= $menuLimitMobile ? 'x-m' : '' }} {{ $i >= $menuLimitDesktop ? 'x-d' : '' }}">
                            @if($badge > 0)<span class="dot">{{ $badge > 99 ? '99+' : $badge }}</span>@endif
                            <span class="art">
                                @if(str_starts_with($icon, 'ki:'))
                                    <i class="ki-outline ki-{{ substr($icon, 3) }}"></i>
                                @else
                                    <img src="{{ $ico($icon) }}" alt="" loading="lazy">
                                @endif
                            </span>
                            <span class="t-lbl">{{ $label }}</span>
                            @if($tag)<span class="tag {{ $tagWarn ? 'warn' : '' }}">{{ $tag }}</span>@endif
                        </a>
                    @endforeach
                    @if(count($menu) > 8 || count($menu) > 14)
                        <button type="button" class="hd-tile hd-more {{ count($menu) > 8 ? 'more-m' : '' }} {{ count($menu) > 14 ? 'more-d' : '' }}"
                                onclick="this.closest('.hd-menu').classList.toggle('show-all'); this.querySelector('.t-lbl').textContent = this.closest('.hd-menu').classList.contains('show-all') ? 'Tutup' : 'Lainnya';">
                            <span class="art"><i class="ki-outline ki-element-plus"></i></span>
                            <span class="t-lbl">Lainnya</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- ===== Aktivitas 7 hari ===== --}}
            <div class="hd-card hd-a-act">
                {{-- HP: kartu biru seperti app; daftar dibuka di modal bawah --}}
                <button type="button" class="hd-promo d-md-none" id="hdActOpen">
                    <span class="flex-grow-1 text-start">
                        <span class="t">Seberapa produktif minggu ini?</span>
                        <span class="m">Intip catatan kehadiranmu selama 7 hari terakhir.</span>
                        <span class="lk">Lihat aktivitas <i class="ki-outline ki-arrow-right"></i></span>
                    </span>
                    <img src="{{ asset('assets/media/illustrations/weekly_activity.webp') }}" alt="" loading="lazy">
                </button>
                <div class="hd-act-desk d-none d-md-block">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h3 class="hd-card-title">Aktivitas 7 hari terakhir</h3>
                        <div class="hd-card-sub">Catatan harian kehadiranmu</div>
                    </div>
                    <a href="{{ route('manage-dailylog.index', ['karyawan_id' => $karyawanId]) }}" class="btn btn-sm btn-light">Riwayat lengkap</a>
                </div>
                <div id="hdActList">
                @if($dailyLogs->isEmpty())
                    <div class="text-center py-8 text-muted">
                        <i class="ki-outline ki-information fs-3x text-gray-300 d-block mb-3"></i>
                        <div class="fw-semibold text-gray-700">Belum ada aktivitas</div>
                        <div class="fs-7">Catatan 7 hari terakhir akan muncul di sini.</div>
                    </div>
                @else
                    <ul class="hd-act">
                        @foreach($dailyLogs as $log)
                            @php
                                $tgl = \Carbon\Carbon::parse($log->tanggal);
                                $st = strtolower((string) $log->status_kehadiran);
                                [$bg, $fg, $ic] = match (true) {
                                    $log->tipe_log === 'attendance' && str_contains($st, 'hadir') => ['#dcfce7', '#16a34a', 'verify'],
                                    $log->tipe_log === 'cuti' => ['#fef3c7', '#d97706', 'calendar'],
                                    str_contains($st, 'sakit') => ['#fee2e2', '#dc2626', 'pulse'],
                                    $log->tipe_log === 'wfh' => ['#e0f2fe', '#0284c7', 'home-2'],
                                    str_contains($st, 'alpha') => ['#e2e8f0', '#334155', 'information'],
                                    default => ['#eef2f7', '#64748b', 'abstract-8'],
                                };
                            @endphp
                            <li>
                                <span class="ic" style="background: {{ $bg }};"><i class="ki-outline ki-{{ $ic }} fs-3" style="color: {{ $fg }};"></i></span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between gap-3">
                                        <span class="ttl">{{ $log->status_kehadiran }}</span>
                                        <span class="meta text-nowrap">
                                            {{ $tgl->isToday() ? 'Hari ini' : ($tgl->isYesterday() ? 'Kemarin' : $tgl->locale('id')->translatedFormat('D, j M')) }}
                                        </span>
                                    </div>
                                    @if($log->keterangan)
                                        <div class="meta text-truncate">{{ \Illuminate\Support\Str::limit($log->keterangan, 90) }}</div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                </div>
                </div>
            </div>

            {{-- ===== Ajakan pasang ke layar utama (HP, belum terpasang) ===== --}}
            <div class="hd-install" id="hdInstall" hidden>
                <img src="{{ asset('assets/media/Haadhir.png') }}" alt="">
                <span class="flex-grow-1 min-w-0">
                    <span class="t">Pasang Haadhir di HP</span>
                    <span class="m" id="hdInstallMsg">Buka dari layar utama, tampil penuh tanpa bar browser kayak aplikasi.</span>
                </span>
                <button type="button" class="go" id="hdInstallGo">Pasang</button>
                <button type="button" class="x" id="hdInstallX" aria-label="Tutup"><i class="ki-outline ki-cross"></i></button>
            </div>

            {{-- ===== Pengajuan menunggu ===== --}}
            @php $pendingAll = $pendingCuti + $pendingSakit + $pendingIpc + $pendingOutside; @endphp
            <div class="hd-card hd-a-pend">
                <h3 class="hd-card-title mb-1">Pengajuan menunggu</h3>
                <div class="hd-card-sub mb-3">{{ $pendingAll > 0 ? $pendingAll . ' pengajuan lagi diproses' : 'Nggak ada pengajuan yang menunggu' }}</div>
                @foreach([['Cuti', $pendingCuti, url('/manage-pengajuancuti'), 'leave'], ['Sakit', $pendingSakit, url('/manage-pengajuansakit'), 'sick'], ['Pulang cepat', $pendingIpc, url('/manage-izinpulcep'), 'early_checkout'], ['Luar kantor', $pendingOutside, url('/manage-outsidezones'), 'outside_office']] as [$lbl, $n, $href, $img])
                    @continue($lbl === 'Cuti' && !$showFiturCuti)
                    <a href="{{ $href }}" class="d-flex align-items-center gap-3 py-2 text-decoration-none">
                        <span class="hd-ico"><img src="{{ $ico($img) }}" alt=""></span>
                        <span class="flex-grow-1 fw-semibold" style="color: var(--hd-text);">{{ $lbl }}</span>
                        <span class="badge {{ $n > 0 ? 'badge-light-warning' : 'badge-light' }} fs-8">{{ $n > 0 ? $n . ' menunggu' : '—' }}</span>
                    </a>
                @endforeach
            </div>
    </div>
</div>
<div class="hd-bs" id="hdActRoot">
    <div class="hd-bs-backdrop"></div>
    <div class="hd-bs-sheet" role="dialog" aria-modal="true" aria-labelledby="hdActTitle">
        <div class="hd-bs-grab"></div>
        <div class="hd-minus-title mt-0 mb-2" id="hdActTitle">Aktivitas 7 hari terakhir</div>
        <div id="hdActSheetBody"></div>
        <a href="{{ route('manage-dailylog.index', ['karyawan_id' => $karyawanId]) }}" class="hd-bs-btn d-block text-center text-decoration-none">Lihat riwayat lengkap</a>
    </div>
</div>
@endsection

@push('scripts')
<style>
    .swal-wide { width: 600px !important; max-width: 90% !important; }
</style>
<script>
(function () {
    function tick() {
        const t = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta' }).replaceAll('.', ':');
        document.querySelectorAll('[data-time]').forEach(el => { el.textContent = t; });
    }
    tick();
    setInterval(tick, 1000);
})();

// Aktivitas 7 hari (HP): buka di modal bawah
(function () {
    const root = document.getElementById('hdActRoot');
    const btn = document.getElementById('hdActOpen');
    if (!root || !btn) return;
    btn.addEventListener('click', () => {
        document.getElementById('hdActSheetBody').innerHTML = document.getElementById('hdActList')?.innerHTML || '';
        root.classList.add('show');
    });
    root.querySelector('.hd-bs-backdrop').addEventListener('click', () => root.classList.remove('show'));
})();

// Ajakan pasang ke layar utama: hanya di HP, belum terpasang, belum ditutup
(function () {
    const box = document.getElementById('hdInstall');
    if (!box) return;
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const isPhone = window.matchMedia('(max-width: 767.98px)').matches;
    if (standalone || !isPhone || localStorage.getItem('hd_install_dismissed')) return;
    const isIOS = /iP(hone|ad|od)/.test(navigator.userAgent);
    let deferred = null;
    window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferred = e; box.hidden = false; });
    if (isIOS) {
        box.hidden = false;
        document.getElementById('hdInstallMsg').textContent = 'Ketuk tombol Bagikan di Safari, lalu "Tambahkan ke Layar Utama".';
        document.getElementById('hdInstallGo').hidden = true;
    }
    document.getElementById('hdInstallGo').addEventListener('click', async () => {
        if (!deferred) return;
        deferred.prompt();
        await deferred.userChoice;
        deferred = null;
        box.hidden = true;
    });
    document.getElementById('hdInstallX').addEventListener('click', () => {
        box.hidden = true;
        localStorage.setItem('hd_install_dismissed', '1');
    });
})();

// Popup ulang tahun, sekali per hari
@if($isBirthday && $birthdayMessage)
(function () {
    const key = 'birthday_popup_shown_{{ date("Y-m-d") }}';
    if (localStorage.getItem(key)) return;
    setTimeout(function () {
        Swal.fire({
            title: '🎉 Selamat ulang tahun! 🎉',
            html: `<div class="text-center">
                <h2 class="fs-2 fw-bold text-gray-900 mb-3">{{ $birthdayMessage['name'] }}</h2>
                <p class="fs-4 text-gray-700 mb-2">Selamat ulang tahun yang ke-{{ $birthdayMessage['age'] }}! 🎂</p>
                <p class="fs-6 text-muted">Semoga panjang umur, sehat selalu, dan sukses dalam segala hal! 🎈</p>
            </div>`,
            icon: 'success',
            iconColor: '#FFC700',
            confirmButtonText: 'Tutup',
            buttonsStyling: false,
            customClass: { confirmButton: 'btn btn-primary', popup: 'swal-wide' }
        });
        localStorage.setItem(key, 'true');
    }, 1000);
})();
@endif
</script>
@endpush

{{-- =====================================================================
     FLOATING BOTTOM NAV (HP saja, < 992px)
     - Bar mengambang, rounded, efek blur
     - Tombol Absen di tengah (logika sama dengan versi lama)
     - Tombol "Menu" membuka bottom sheet berisi menu dari sidebar
     Ganti isi partial mobile-bottom-nav lama dengan file ini.
===================================================================== --}}
@auth
@php
    $navUser       = Auth::user();
    $navKaryawanId = $navUser->karyawan_id;
    $navIsAdmin    = $navUser->role === 'admin';
    $ctx           = $navCtx ?? app(\App\Services\UserContextCacheService::class)->forUser($navUser);

    // ---------- Absen (center) — baca dari UserContextCacheService (0 query berulang!) ----------
    $navShowAttendance      = false;
    $navIsHalfDayCuti       = (bool) ($ctx['is_half_day_cuti'] ?? false);
    $navApprovedOutsideZone = (bool) ($ctx['has_outside_zone_today'] ?? false);
    $navHasPendingCheckout  = (bool) ($ctx['has_pending_checkout'] ?? false);
    $navHasWFHToday         = (bool) ($ctx['has_wfh_today'] ?? false);
    $navHasOutsideZoneToday = $navApprovedOutsideZone;
    $navHasWfhHistory       = (bool) ($ctx['has_wfh_history'] ?? false);
    $navAttendanceRoute     = null;

    if (Gate::allows('manage-attendances')) {
        $navLogTodayType = $ctx['log_today_type'] ?? null;

        $navAttendanceRoute = $navApprovedOutsideZone
            ? route('attendance.anywhere')
            : route('attendance.create');

        $navShowAttendance = (!$navLogTodayType || $navLogTodayType === 'attendance' || $navIsHalfDayCuti)
            && ((!$navHasWFHToday && !$navHasOutsideZoneToday) || $navHasPendingCheckout);
    }

    $navShowFiturCuti  = (bool) ($ctx['show_fitur_cuti'] ?? true);
    $navPendingCuti    = (int) ($ctx['pending_cuti'] ?? 0);
    $navPendingSakit   = (int) ($ctx['pending_sakit'] ?? 0);
    $navPendingIPC     = (int) ($ctx['pending_ipc'] ?? 0);
    $navPendingOutside = Gate::allows('manage-outsidezones') ? (int) ($ctx['pending_outside'] ?? 0) : 0;
    $navHasActiveIPC   = (bool) ($ctx['has_active_ipc'] ?? false);

    $navIsAtasan      = Gate::allows('view-team-reports') && (bool) ($ctx['is_atasan'] ?? false);
    $navPendingAtasan = $navIsAtasan ? (int) ($ctx['pending_atasan'] ?? 0) : 0;

    $navHomeRoute = Gate::allows('dashboard-admin') ? route('dashboard.admin')
        : (Gate::allows('dashboard-user') ? route('dashboard.user') : null);
    $navSheetBadge = $navPendingSakit + $navPendingIPC + $navPendingOutside + $navPendingAtasan;
@endphp

<style>
    .fnav, .fnav-sheet, .fnav-backdrop { display: none; }

    @media (max-width: 991.98px) {
        body { padding-bottom: calc(110px + env(safe-area-inset-bottom)) !important; }

        /* ---------- floating bar ---------- */
        .fnav {
            display: flex; align-items: center; justify-content: space-around;
            position: fixed; z-index: 1050;
            left: 14px; right: 14px; bottom: calc(14px + env(safe-area-inset-bottom));
            height: 68px; padding: 0 6px;
            border-radius: 26px;
            background: rgba(255, 255, 255, .82);
            backdrop-filter: blur(18px) saturate(180%);
            -webkit-backdrop-filter: blur(18px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, .6);
            box-shadow: 0 12px 32px rgba(15, 23, 42, .16), 0 2px 6px rgba(15, 23, 42, .06);
        }
        [data-bs-theme="dark"] .fnav {
            background: rgba(30, 30, 45, .82);
            border-color: rgba(255, 255, 255, .08);
        }

        .fnav-item {
            flex: 1; position: relative;
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
            height: 54px; border: 0; background: none; padding: 0;
            text-decoration: none; color: #94a3b8;
            font-size: 10.5px; font-weight: 600;
            -webkit-tap-highlight-color: transparent;
        }
        .fnav-item .fnav-ico {
            width: 44px; height: 30px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            transition: background .2s ease, transform .15s ease;
        }
        .fnav-item i { font-size: 22px; color: inherit; }
        .fnav-item:active .fnav-ico { transform: scale(.88); }
        .fnav-item.active { color: #2563eb; }
        .fnav-item.active .fnav-ico { background: rgba(37, 99, 235, .12); }

        .fnav-dot {
            position: absolute; top: 4px; left: calc(50% + 8px);
            min-width: 17px; height: 17px; padding: 0 4px; border-radius: 999px;
            background: #ef4444; color: #fff; font-size: 9.5px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            border: 2px solid #fff;
        }

        /* ---------- tombol absen (tengah) ---------- */
        .fnav-center { flex: 1; display: flex; justify-content: center; position: relative; }
        .fnav-fab {
            position: relative; top: -22px;
            width: 62px; height: 62px; border-radius: 22px;
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(140deg, #1d4ed8 0%, #3b82f6 60%, #60a5fa 100%);
            box-shadow: 0 10px 24px rgba(37, 99, 235, .45);
            border: 4px solid #fff;
            color: #fff; text-decoration: none;
            transition: transform .15s ease;
        }
        .fnav-fab:active { transform: scale(.92); }
        .fnav-fab i { font-size: 30px; color: #fff; }
        .fnav-fab::after {
            content: ""; position: absolute; inset: -4px; border-radius: 22px;
            border: 2px solid rgba(59, 130, 246, .5);
            animation: fnav-pulse 2.2s ease-out infinite;
        }
        @keyframes fnav-pulse {
            0%   { transform: scale(1);    opacity: .9; }
            100% { transform: scale(1.35); opacity: 0; }
        }
        .fnav-fab-badge {
            position: absolute; top: -6px; right: -6px;
            min-width: 22px; height: 22px; border-radius: 999px; padding: 0 5px;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 800; color: #fff; border: 2px solid #fff;
        }
        .fnav-fab-badge i { font-size: 12px !important; }
        .fnav-fab-label {
            position: absolute; bottom: 4px; left: 0; right: 0; text-align: center;
            font-size: 10.5px; font-weight: 700; color: #2563eb;
        }

        /* ---------- bottom sheet ---------- */
        .fnav-backdrop {
            display: block; position: fixed; inset: 0; z-index: 1055;
            background: rgba(15, 23, 42, .45);
            opacity: 0; pointer-events: none; transition: opacity .25s ease;
        }
        .fnav-sheet {
            display: block; position: fixed; z-index: 1060;
            left: 0; right: 0; bottom: 0;
            max-height: 82vh; overflow-y: auto;
            background: var(--bs-body-bg, #fff);
            border-radius: 28px 28px 0 0;
            padding: 10px 18px calc(24px + env(safe-area-inset-bottom));
            transform: translateY(105%); transition: transform .3s cubic-bezier(.2, .8, .2, 1);
            box-shadow: 0 -10px 40px rgba(15, 23, 42, .18);
        }
        body.fnav-open { overflow: hidden; }
        body.fnav-open .fnav-backdrop { opacity: 1; pointer-events: auto; }
        body.fnav-open .fnav-sheet { transform: translateY(0); }

        .fnav-grab { width: 42px; height: 5px; border-radius: 999px; background: #cbd5e1; margin: 0 auto 14px; }
        .fnav-sheet-head { display: flex; align-items: center; gap: 12px; margin-bottom: 6px; }
        .fnav-sheet-head .av {
            width: 44px; height: 44px; border-radius: 15px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(140deg, #1d4ed8, #60a5fa); color: #fff; font-weight: 700;
        }
        .fnav-sheet-head b { display: block; font-size: 15px; color: var(--bs-gray-900, #0f172a); }
        .fnav-sheet-head small { font-size: 12px; color: #94a3b8; }
        .fnav-close {
            margin-left: auto; width: 36px; height: 36px; border-radius: 12px; border: 0;
            background: var(--bs-gray-100, #f1f5f9); display: flex; align-items: center; justify-content: center;
        }
        .fnav-close i { font-size: 18px; color: #64748b; }

        .fnav-sec { font-size: 11px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; color: #94a3b8; margin: 18px 2px 10px; }
        .fnav-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px 6px; }
        .fnav-tile { display: flex; flex-direction: column; align-items: center; text-align: center; text-decoration: none; }
        .fnav-tile .t-ico {
            position: relative; width: 54px; height: 54px; border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            transition: transform .15s ease;
        }
        .fnav-tile:active .t-ico { transform: scale(.9); }
        .fnav-tile .t-ico i { font-size: 24px; }
        .fnav-tile .t-lbl { font-size: 11px; font-weight: 600; line-height: 1.25; margin-top: 7px; color: var(--bs-gray-800, #1e293b); }
        .fnav-tile .t-badge {
            position: absolute; top: -4px; right: -4px; min-width: 19px; height: 19px; padding: 0 5px;
            border-radius: 999px; background: #ef4444; color: #fff; font-size: 10px; font-weight: 700;
            display: flex; align-items: center; justify-content: center; border: 2px solid var(--bs-body-bg, #fff);
        }
        .fnav-tile .t-tag { font-size: 9.5px; font-weight: 700; padding: 1px 7px; border-radius: 999px; margin-top: 3px; }
        .t-ok   { background: rgba(16,185,129,.15); color: #047857; }
        .t-warn { background: rgba(245,158,11,.18); color: #b45309; }

        .c-blue   { background: rgba(59,130,246,.12); }  .c-blue i   { color: #2563eb; }
        .c-green  { background: rgba(16,185,129,.12); }  .c-green i  { color: #059669; }
        .c-yellow { background: rgba(245,158,11,.14); }  .c-yellow i { color: #d97706; }
        .c-red    { background: rgba(239,68,68,.12); }   .c-red i    { color: #dc2626; }
        .c-purple { background: rgba(139,92,246,.12); }  .c-purple i { color: #7c3aed; }
        .c-cyan   { background: rgba(6,182,212,.12); }   .c-cyan i   { color: #0891b2; }
        .c-pink   { background: rgba(236,72,153,.12); }  .c-pink i   { color: #db2777; }
        .c-gray   { background: rgba(100,116,139,.12); } .c-gray i   { color: #475569; }

        .fnav-logout {
            margin-top: 22px; width: 100%; border: 0; border-radius: 16px; padding: 14px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            background: rgba(239, 68, 68, .1); color: #dc2626; font-weight: 700; font-size: 14px;
        }
        .fnav-logout i { font-size: 20px; color: #dc2626; }
    }
</style>

{{-- ================= FLOATING BAR ================= --}}
<nav class="fnav" id="floating-bottom-nav">
    @if($navHomeRoute)
        <a href="{{ $navHomeRoute }}" class="fnav-item {{ request()->routeIs('dashboard.user', 'dashboard.admin') ? 'active' : '' }}">
            <span class="fnav-ico"><i class="ki-outline ki-home"></i></span>
            Home
        </a>
    @endif

    @can('report-attendance-user')
        <a href="{{ route('attendancereport.index') }}" class="fnav-item {{ request()->routeIs('attendancereport.*') ? 'active' : '' }}">
            <span class="fnav-ico"><i class="ki-outline ki-calendar-tick"></i></span>
            Riwayat
        </a>
    @endcan

    {{-- Absen (tengah) --}}
    @if($navShowAttendance)
        <div class="fnav-center">
            <a href="{{ $navAttendanceRoute }}" class="fnav-fab" aria-label="Absen">
                <i class="ki-outline ki-fingerprint-scanning"></i>
                @if($navIsHalfDayCuti)
                    <span class="fnav-fab-badge bg-warning">½</span>
                @elseif($navApprovedOutsideZone)
                    <span class="fnav-fab-badge bg-success"><i class="ki-outline ki-geolocation text-white"></i></span>
                @elseif($navHasPendingCheckout && ($navHasWFHToday || $navHasOutsideZoneToday))
                    <span class="fnav-fab-badge bg-danger">!</span>
                @endif
            </a>
            <span class="fnav-fab-label">Absen</span>
        </div>
    @endif

    @if($navShowFiturCuti && Gate::allows('manage-pengajuan-cuti'))
        <a href="{{ route('manage-pengajuancuti.index') }}" class="fnav-item {{ request()->routeIs('manage-pengajuancuti.*') ? 'active' : '' }}">
            <span class="fnav-ico"><i class="ki-outline ki-calendar-add"></i></span>
            @if($navPendingCuti > 0)<span class="fnav-dot">{{ $navPendingCuti }}</span>@endif
            Cuti
        </a>
    @endif

    @if($navUser->role === 'user')
        {{-- Karyawan: tab Profil (menu lain lewat sidebar & "Lainnya" di beranda) --}}
        <a href="{{ route('user.profile') }}" class="fnav-item {{ request()->routeIs('user.profile*') ? 'active' : '' }}">
            <span class="fnav-ico"><i class="ki-outline ki-profile-circle"></i></span>
            Profil
        </a>
    @else
    <button type="button" class="fnav-item" id="fnavMenuBtn" aria-label="Menu lainnya">
        <span class="fnav-ico"><i class="ki-outline ki-element-11"></i></span>
        @if($navSheetBadge > 0)<span class="fnav-dot">{{ $navSheetBadge }}</span>@endif
        Menu
    </button>
    @endif
</nav>

{{-- ================= BOTTOM SHEET (menu dari sidebar) ================= --}}
<div class="fnav-backdrop" id="fnavBackdrop"></div>
<div class="fnav-sheet" id="fnavSheet" role="dialog" aria-modal="true" aria-label="Menu">
    <div class="fnav-grab"></div>

    <div class="fnav-sheet-head">
        <div class="av">{{ strtoupper(collect(explode(' ', $navUser->name))->take(2)->map(fn($w) => substr($w, 0, 1))->implode('')) }}</div>
        <div>
            <b>{{ $navUser->name }}</b>
            <small>{{ $navIsAdmin ? 'Admin' : 'Karyawan' }}</small>
        </div>
        <button type="button" class="fnav-close" id="fnavCloseBtn" aria-label="Tutup"><i class="ki-outline ki-cross"></i></button>
    </div>

    {{-- ---------- Kehadiran ---------- --}}
    <div class="fnav-sec">Kehadiran</div>
    <div class="fnav-grid">
        @if($navShowAttendance)
            <a href="{{ $navAttendanceRoute }}" class="fnav-tile">
                <div class="t-ico c-blue"><i class="ki-outline ki-fingerprint-scanning"></i></div>
                <div class="t-lbl">Check In / Out</div>
                @if($navIsHalfDayCuti)<span class="t-tag t-warn">Half Day</span>@endif
            </a>
        @endif

        @if($navIsHalfDayCuti)
            <a href="{{ route('absensicutisetengahhari.create') }}" class="fnav-tile">
                <div class="t-ico c-yellow"><i class="ki-outline ki-entrance-right"></i></div>
                <div class="t-lbl">Checkout Cuti ½ Hari</div>
            </a>
        @endif

        @if($navHasActiveIPC)
            <a href="{{ route('absenizinpulcep.create') }}" class="fnav-tile">
                <div class="t-ico c-red"><i class="ki-outline ki-entrance-left"></i></div>
                <div class="t-lbl">Checkout Pulang Cepat</div>
                <span class="t-tag t-ok">Aktif</span>
            </a>
        @endif

        @if($navIsAdmin || $navHasOutsideZoneToday)
            <a href="{{ route('attendance.anywhere') }}" class="fnav-tile">
                <div class="t-ico c-cyan"><i class="ki-outline ki-geolocation"></i></div>
                <div class="t-lbl">Attendance Anywhere</div>
                @if(!$navIsAdmin)<span class="t-tag t-ok">Aktif</span>@endif
            </a>
        @endif

        @can('report-attendance-user')
            <a href="{{ route('attendancereport.index') }}" class="fnav-tile">
                <div class="t-ico c-green"><i class="ki-outline ki-document"></i></div>
                <div class="t-lbl">Laporan Kehadiran</div>
            </a>
        @endcan

        @can('manage-pengajuanwfh')
            @if($navHasWFHToday)
                <a href="{{ route('createwfh.index') }}" class="fnav-tile">
                    <div class="t-ico c-purple"><i class="ki-outline ki-home-2"></i></div>
                    <div class="t-lbl">Absen WFH</div>
                    <span class="t-tag t-ok">Aktif</span>
                </a>
            @endif
            @if($navHasWfhHistory)
                <a href="{{ route('manage-pengajuanwfh.index') }}" class="fnav-tile">
                    <div class="t-ico c-purple"><i class="ki-outline ki-home"></i></div>
                    <div class="t-lbl">WFH Report</div>
                </a>
            @endif
        @endcan
    </div>

    {{-- ---------- Pengajuan ---------- --}}
    <div class="fnav-sec">Pengajuan</div>
    <div class="fnav-grid">
        @if($navShowFiturCuti && Gate::allows('manage-pengajuan-cuti'))
            <a href="{{ route('manage-pengajuancuti.index') }}" class="fnav-tile">
                <div class="t-ico c-green">
                    <i class="ki-outline ki-calendar-add"></i>
                    @if($navPendingCuti > 0)<span class="t-badge">{{ $navPendingCuti }}</span>@endif
                </div>
                <div class="t-lbl">{{ $navIsAdmin ? 'Report Cuti' : 'Pengajuan Cuti' }}</div>
            </a>
        @endif

        <a href="{{ route('manage-pengajuansakit.index') }}" class="fnav-tile">
            <div class="t-ico c-red">
                <i class="ki-outline ki-capsule"></i>
                @if($navPendingSakit > 0)<span class="t-badge">{{ $navPendingSakit }}</span>@endif
            </div>
            <div class="t-lbl">{{ $navIsAdmin ? 'Report Sakit' : 'Pengajuan Sakit' }}</div>
        </a>

        <a href="{{ route('manage-izinpulcep.index') }}" class="fnav-tile">
            <div class="t-ico c-yellow">
                <i class="ki-outline ki-time"></i>
                @if($navPendingIPC > 0)<span class="t-badge">{{ $navPendingIPC }}</span>@endif
            </div>
            <div class="t-lbl">{{ $navIsAdmin ? 'Report IPC' : 'Izin Pulang Cepat' }}</div>
        </a>

        @can('manage-outsidezones')
            <a href="{{ route('manage-outsidezones.index') }}" class="fnav-tile">
                <div class="t-ico c-cyan">
                    <i class="ki-outline ki-compass"></i>
                    @if($navPendingOutside > 0)<span class="t-badge">{{ $navPendingOutside }}</span>@endif
                </div>
                <div class="t-lbl">Lokasi Luar Kantor</div>
            </a>
        @endcan

        @can('manage-tasklist')
            <a href="{{ route('manage-tasklist.index') }}" class="fnav-tile">
                <div class="t-ico c-gray"><i class="ki-outline ki-notepad"></i></div>
                <div class="t-lbl">Task List</div>
            </a>
        @endcan
    </div>

    {{-- ---------- Tim (atasan) ---------- --}}
    @if($navIsAtasan)
        <div class="fnav-sec">Tim</div>
        <div class="fnav-grid">
            <a href="{{ route('dashboard.atasan') }}" class="fnav-tile">
                <div class="t-ico c-blue">
                    <i class="ki-outline ki-chart-simple"></i>
                    @if($navPendingAtasan > 0)<span class="t-badge">{{ $navPendingAtasan }}</span>@endif
                </div>
                <div class="t-lbl">Dashboard Approval</div>
            </a>
            <a href="{{ route('manage-attendanceadmin.index', ['atasan_id' => $navKaryawanId]) }}" class="fnav-tile">
                <div class="t-ico c-green"><i class="ki-outline ki-people"></i></div>
                <div class="t-lbl">Kehadiran Tim</div>
            </a>
            <a href="{{ route('approvalcuti.index') }}" class="fnav-tile">
                <div class="t-ico c-yellow"><i class="ki-outline ki-calendar"></i></div>
                <div class="t-lbl">Cuti Tim</div>
            </a>
            <a href="{{ route('manage-depthead.index') }}" class="fnav-tile">
                <div class="t-ico c-purple"><i class="ki-outline ki-profile-user"></i></div>
                <div class="t-lbl">Dept Head</div>
            </a>
        </div>
    @endif

    {{-- ---------- Akun ---------- --}}
    <div class="fnav-sec">Akun</div>
    <div class="fnav-grid">
        @can('profile-user')
            <a href="{{ route('user.profile') }}" class="fnav-tile">
                <div class="t-ico c-blue"><i class="ki-outline ki-user"></i></div>
                <div class="t-lbl">Profile</div>
            </a>
        @endcan

        @can('manage-payroll')
            <a href="{{ route('payroll.my-payroll') }}" class="fnav-tile">
                <div class="t-ico c-green"><i class="ki-outline ki-dollar"></i></div>
                <div class="t-lbl">Slip Gaji Saya</div>
            </a>
        @endcan

        <a href="{{ route('my-files.index') }}" class="fnav-tile">
            <div class="t-ico c-pink"><i class="ki-outline ki-document"></i></div>
            <div class="t-lbl">A1</div>
        </a>
    </div>

    <button type="button" class="fnav-logout" onclick="document.getElementById('fnav-logout-form').submit();">
        <i class="ki-outline ki-exit-right"></i> Logout
    </button>
    <form id="fnav-logout-form" action="/logout" method="POST" style="display: none;">
        @csrf
    </form>
</div>

<script>
(function () {
    const open  = () => document.body.classList.add('fnav-open');
    const close = () => document.body.classList.remove('fnav-open');

    document.getElementById('fnavMenuBtn')?.addEventListener('click', open);
    document.getElementById('fnavCloseBtn')?.addEventListener('click', close);
    document.getElementById('fnavBackdrop')?.addEventListener('click', close);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });

    // swipe ke bawah untuk menutup sheet
    const sheet = document.getElementById('fnavSheet');
    let startY = null;
    sheet?.addEventListener('touchstart', e => {
        startY = sheet.scrollTop === 0 ? e.touches[0].clientY : null;
    }, { passive: true });
    sheet?.addEventListener('touchmove', e => {
        if (startY === null) return;
        const dy = e.touches[0].clientY - startY;
        if (dy > 0) sheet.style.transform = `translateY(${dy}px)`;
    }, { passive: true });
    sheet?.addEventListener('touchend', e => {
        if (startY === null) return;
        const dy = e.changedTouches[0].clientY - startY;
        sheet.style.transform = '';
        if (dy > 90) close();
        startY = null;
    });
})();
</script>
@endauth

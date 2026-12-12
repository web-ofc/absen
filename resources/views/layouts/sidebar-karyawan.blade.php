{{--
    Sidebar khusus karyawan (role user): dikelompokkan seperti menu "Lainnya" di app Haadhir,
    ikon sama dengan app (public/assets/media/menu-icons). Syarat tampil tiap menu sama dengan
    sidebar lama. Class menu-link / menu-title / menu-badge dipertahankan untuk haadhir-realtime.js.
--}}
@php
    $u = Auth::user();
    $sbCtx = $navCtx ?? app(\App\Services\UserContextCacheService::class)->forUser($u);
    $ico = fn ($f) => asset('assets/media/menu-icons/' . $f . '.png');

    // --- Kehadiran (sama dengan sidebar lama) ---
    $logTodayType = $sbCtx['log_today_type'] ?? null;
    $isHalfDayCuti = (bool) ($sbCtx['is_half_day_cuti'] ?? false);
    $hasWFHToday = (bool) ($sbCtx['has_wfh_today'] ?? false);
    $hasOutsideZoneToday = (bool) ($sbCtx['has_outside_zone_today'] ?? false);
    $attendanceOpen = !$logTodayType || $logTodayType === 'attendance' || $isHalfDayCuti;
    $showRegularAttendance = $attendanceOpen && !$hasWFHToday && !$hasOutsideZoneToday;
    $showAttendanceAnywhere = $hasOutsideZoneToday && $attendanceOpen;
    $hasActiveIpc = (bool) ($sbCtx['has_active_ipc'] ?? false);

    $isAtasan = (bool) ($sbCtx['is_atasan'] ?? false);
    $canTeam = Gate::allows('view-team-reports') && $isAtasan;

    $reimburseCount = 0;
    if (\App\Support\ReimbursementAccess::canApprove($u)) {
        try {
            $reimburseCount = app(\App\Services\ReimbursementApiService::class)->getPendingCount(true);
        } catch (\Throwable $e) {
            \Log::warning('Failed to get reimbursement pending count: ' . $e->getMessage());
        }
    }

    // [judul, url, ikon (nama file app | 'ki:nama'), badge, chip, chipKelas, aktif?]
    $groups = [];

    $groups[] = ['', [
        ['Beranda', route('dashboard.user'), 'ki:home-2', 0, null, null, request()->routeIs('dashboard.user')],
    ]];

    $absen = [];
    if ($showRegularAttendance) {
        $absen[] = ['Absen wajah', route('attendance.create'), 'attendance_face', 0, $isHalfDayCuti ? 'Half day' : null, 'badge-light-warning', request()->routeIs('attendance.create')];
    }
    if ($isHalfDayCuti) {
        $absen[] = ['Pulang cuti ½ hari', route('absensicutisetengahhari.create'), 'early_checkout', 0, null, null, request()->routeIs('absensicutisetengahhari.*')];
    }
    if ($showAttendanceAnywhere) {
        $absen[] = ['Absen luar kantor', route('attendance.anywhere'), 'outside_office', 0, $isHalfDayCuti ? 'Half day' : 'Aktif', $isHalfDayCuti ? 'badge-light-warning' : 'badge-light-success', request()->routeIs('attendance.anywhere')];
    }
    if ($hasActiveIpc) {
        $absen[] = ['Absen pulang cepat', route('absenizinpulcep.create'), 'early_checkout', 0, 'Aktif', 'badge-light-success', request()->routeIs('absenizinpulcep.*')];
    }
    if ($hasWFHToday) {
        $absen[] = ['Absen WFH', route('createwfh.index'), 'wfh', 0, 'Aktif', 'badge-light-success', request()->routeIs('createwfh.*')];
    }
    $absen[] = ['Riwayat kehadiran', route('attendancereport.index'), 'history', 0, null, null, request()->routeIs('attendancereport.*')];
    $groups[] = ['Absen', $absen];

    $pengajuan = [];
    if ((bool) ($sbCtx['show_fitur_cuti'] ?? true)) {
        $pengajuan[] = ['Cuti', route('manage-pengajuancuti.index'), 'leave', (int) ($sbCtx['pending_cuti'] ?? 0), null, null, request()->routeIs('manage-pengajuancuti.*')];
    }
    $pengajuan[] = ['Sakit', route('manage-pengajuansakit.index'), 'sick', (int) ($sbCtx['pending_sakit'] ?? 0), null, null, request()->routeIs('manage-pengajuansakit.*')];
    $pengajuan[] = ['Pulang cepat', route('manage-izinpulcep.index'), 'early_checkout', (int) ($sbCtx['pending_ipc'] ?? 0), null, null, request()->routeIs('manage-izinpulcep.*')];
    $pengajuan[] = ['Luar kantor', route('manage-outsidezones.index'), 'outside_office', (int) ($sbCtx['pending_outside'] ?? 0), null, null, request()->routeIs('manage-outsidezones.*')];
    if (!empty($sbCtx['has_wfh_history'])) {
        $pengajuan[] = ['Riwayat WFH', route('manage-pengajuanwfh.index'), 'wfh', 0, null, null, request()->routeIs('manage-pengajuanwfh.*')];
    }
    $groups[] = ['Pengajuan', $pengajuan];

    $kerja = [
        ['Task list', route('manage-tasklist.index'), 'task_list', 0, null, null, request()->routeIs('manage-tasklist.*')],
        ['Slip gaji', route('payroll.my-payroll'), 'payroll', 0, null, null, request()->routeIs('payroll.*')],
        ['Dokumen A1', route('my-files.index'), 'document_a1', 0, null, null, request()->routeIs('my-files.*')],
        ['Kesehatan', route('manage-kesehatan.index'), 'health', 0, null, null, request()->routeIs('manage-kesehatan.*')],
        ['Ringkasan kehadiran', route('employee-summary.index'), 'ki:chart-simple', 0, null, null, request()->routeIs('employee-summary.*')],
        ['Notifikasi', route('notifications.index'), 'notifications', 0, null, null, request()->routeIs('notifications.*')],
    ];
    $groups[] = ['Kerja dan dokumen', $kerja];

    if ($canTeam || $reimburseCount || \App\Support\ReimbursementAccess::canApprove($u)) {
        $atasan = [];
        if ($canTeam) {
            $atasan[] = ['Persetujuan', route('dashboard.atasan'), 'supervisor_approvals', (int) ($sbCtx['pending_atasan'] ?? 0), null, null, request()->routeIs('dashboard.atasan')];
        }
        if (\App\Support\ReimbursementAccess::canApprove($u)) {
            $atasan[] = ['Approval reimburse', route('reimbursement-approval.index'), 'ki:wallet', $reimburseCount, null, null, request()->routeIs('reimbursement-approval.*')];
        }
        if ($canTeam) {
            $atasan[] = ['Kehadiran tim', route('manage-attendanceadmin.index', ['atasan_id' => $u->karyawan_id]), 'team_attendance', 0, null, null, request()->routeIs('manage-attendanceadmin.*')];
            $atasan[] = ['Cuti tim', route('approvalcuti.index'), 'leave', 0, null, null, request()->routeIs('approvalcuti.*')];
            $atasan[] = ['Sakit tim', route('reportsakitatasan.index'), 'sick', 0, null, null, request()->routeIs('reportsakitatasan.*')];
            $atasan[] = ['Pulang cepat tim', route('approvalipulcep.index'), 'early_checkout', 0, null, null, request()->routeIs('approvalipulcep.*')];
            $atasan[] = ['Luar kantor tim', route('approvaloutsidezones.index'), 'outside_office', 0, null, null, request()->routeIs('approvaloutsidezones.*')];
            $atasan[] = ['WFH tim', route('reportwfhatasan.index'), 'wfh', 0, null, null, request()->routeIs('reportwfhatasan.*')];
            $atasan[] = ['Saldo cuti tim', route('manage-saldocuti.index', ['atasan_id' => $u->karyawan_id]), 'team_leave_balance', 0, null, null, request()->routeIs('manage-saldocuti.*')];
            $atasan[] = ['Dept head', route('manage-depthead.index'), 'team_reports', 0, null, null, request()->routeIs('manage-depthead.*')];
        }
        if (in_array($u->id, [54, 63, 61, 68]) && Gate::allows('pengajuan-work-from-home-planners')) {
            $atasan[] = ['Plan WFH', route('manage-plannerwfh.index'), 'ki:calendar-search', 0, null, null, request()->routeIs('manage-plannerwfh.*')];
        }
        $groups[] = ['Atasan', $atasan];
    }

    $groups[] = ['Akun', [
        ['Profil', route('user.profile'), 'profile', 0, null, null, request()->routeIs('user.profile*')],
    ]];
@endphp

<div id="kt_app_sidebar" class="app-sidebar flex-column" data-kt-drawer="true" data-kt-drawer-name="app-sidebar"
    data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true" data-kt-drawer-width="250px"
    data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">

    <div class="app-sidebar-logo px-0" id="kt_app_sidebar_logo">
        <a href="{{ route('dashboard.user') }}" class="hd-side-brand text-decoration-none">
            <img src="{{ asset('assets/media/Haadhir.png') }}" alt="Haadhir">
            <span>Haadhir</span>
        </a>
        <div id="kt_app_sidebar_toggle"
            class="app-sidebar-toggle btn btn-icon btn-shadow btn-sm btn-color-muted btn-active-color-primary h-30px w-30px position-absolute top-50 start-100 translate-middle rotate"
            data-kt-toggle="true" data-kt-toggle-state="active" data-kt-toggle-target="body"
            data-kt-toggle-name="app-sidebar-minimize">
            <i class="ki-outline ki-black-left-line fs-3 rotate-180"></i>
        </div>
    </div>

    <div class="app-sidebar-menu overflow-hidden flex-column-fluid">
        <div id="kt_app_sidebar_menu_wrapper" class="app-sidebar-wrapper">
            <div id="kt_app_sidebar_menu_scroll" class="scroll-y my-3 mx-2" data-kt-scroll="true"
                data-kt-scroll-activate="true" data-kt-scroll-height="auto"
                data-kt-scroll-dependencies="#kt_app_sidebar_logo, #kt_app_sidebar_footer"
                data-kt-scroll-wrappers="#kt_app_sidebar_menu" data-kt-scroll-offset="5px"
                data-kt-scroll-save-state="true">

                <div class="menu menu-column menu-rounded hd-side" id="#kt_app_sidebar_menu" data-kt-menu="true" data-kt-menu-expand="false">
                    @foreach($groups as [$head, $items])
                        @continue(empty($items))
                        @if($head !== '')
                            <div class="hd-side-head">{{ $head }}</div>
                        @endif
                        @foreach($items as [$label, $url, $icon, $badge, $chip, $chipClass, $active])
                            <div class="menu-item">
                                <a class="menu-link {{ $active ? 'active' : '' }}" href="{{ $url }}">
                                    <span class="hd-ico">
                                        @if(str_starts_with($icon, 'ki:'))
                                            <i class="ki-outline ki-{{ substr($icon, 3) }}"></i>
                                        @else
                                            <img src="{{ $ico($icon) }}" alt="" loading="lazy">
                                        @endif
                                    </span>
                                    <span class="menu-title">{{ $label }}</span>
                                    @if($badge > 0)
                                        <span class="menu-badge"><span class="badge badge-danger">{{ $badge }}</span></span>
                                    @elseif($chip)
                                        <span class="menu-badge"><span class="badge hd-chip {{ $chipClass }}">{{ $chip }}</span></span>
                                    @endif
                                </a>
                            </div>
                        @endforeach
                    @endforeach

                    <div class="separator mx-3 my-4"></div>
                    <div class="menu-item">
                        <a class="menu-link" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <span class="hd-ico"><i class="ki-outline ki-exit-right"></i></span>
                            <span class="menu-title">Keluar</span>
                        </a>
                    </div>
                    <form id="logout-form" action="/logout" method="POST" style="display: none;">
                        @csrf
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

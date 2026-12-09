
<div id="kt_app_sidebar" class="app-sidebar flex-column" data-kt-drawer="true" data-kt-drawer-name="app-sidebar"
    data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true" data-kt-drawer-width="225px"
    data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">
    
    <div class="app-sidebar-logo px-6" id="kt_app_sidebar_logo">
        <div id="kt_app_sidebar_toggle"
            class="app-sidebar-toggle btn btn-icon btn-shadow btn-sm btn-color-muted btn-active-color-primary h-30px w-30px position-absolute top-50 start-100 translate-middle rotate"
            data-kt-toggle="true" data-kt-toggle-state="active" data-kt-toggle-target="body"
            data-kt-toggle-name="app-sidebar-minimize">
            <i class="ki-outline ki-black-left-line fs-3 rotate-180"></i>
        </div>
    </div>

    <div class="app-sidebar-menu overflow-hidden flex-column-fluid">
        <div id="kt_app_sidebar_menu_wrapper" class="app-sidebar-wrapper">
            <div id="kt_app_sidebar_menu_scroll" class="scroll-y my-5 mx-3" data-kt-scroll="true"
                data-kt-scroll-activate="true" data-kt-scroll-height="auto"
                data-kt-scroll-dependencies="#kt_app_sidebar_logo, #kt_app_sidebar_footer"
                data-kt-scroll-wrappers="#kt_app_sidebar_menu" data-kt-scroll-offset="5px"
                data-kt-scroll-save-state="true">
                
                <div class="menu menu-column menu-rounded menu-sub-indention fw-semibold fs-6" id="#kt_app_sidebar_menu" data-kt-menu="true" data-kt-menu-expand="false">
                    
                    @php
                        $isSpecialAdmin = Auth::check() && Auth::user()->id === 97 && Auth::user()->role === 'admin';
                        $sbCtx = Auth::check()
                            ? ($navCtx ?? app(\App\Services\UserContextCacheService::class)->forUser(Auth::user()))
                            : [];
                    @endphp

                    {{-- ============================================
                        DASHBOARD (HIDDEN UNTUK USER 3)
                    ============================================ --}}
                    @if(!$isSpecialAdmin)
                        @can('dashboard-admin')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('dashboard.admin') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-element-11 fs-2"></i>
                                </span>
                                <span class="menu-title">Dashboard</span>
                            </a>
                        </div>
                        @endcan

                        @can('dashboard-user')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('dashboard.user') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-element-11 fs-2"></i>
                                </span>
                                <span class="menu-title">Dashboard</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-payroll')
                        <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('payroll.*') ? 'active' : '' }}" 
                                href="{{ route('payroll.my-payroll') }}">
                                    <span class="menu-icon">
                                        <i class="bi bi-cash-coin fs-3"></i>
                                    </span>
                                    <span class="menu-title">Slip Gaji Saya</span>
                                </a>
                            </div>
                            @endcan
                            <div class="menu-item">
                                    <a class="menu-link {{ request()->routeIs('my-files.*') ? 'active' : '' }}" 
                                    href="{{ route('my-files.index') }}">
                                        <span class="menu-icon">
                                            <i class="bi bi-cash-coin fs-3"></i>
                                        </span>
                                        <span class="menu-title">A1</span>
                                    </a>
                                </div>

                        @can('profile-user')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('user.profile') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-user fs-2"></i>
                                </span>
                                <span class="menu-title">Profile User</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-empolyee-summary')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('employee-summary.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-chart-simple fs-2"></i>
                                </span>
                                <span class="menu-title">Report Summary</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-kesehatan')
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('manage-kesehatan.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-clipboard fs-2"></i>
                                    </span>
                                    <span class="menu-title">Report Kesehatan</span>
                                </a>
                            </div>
                        @endcan

                        @if(auth()->check() && auth()->user()->role === 'admin')
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('proyeksi-potong-cuti.*') ? 'active' : '' }}"
                                href="{{ route('proyeksi-potong-cuti.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-clipboard fs-2"></i>
                                    </span>
                                    <span class="menu-title">Proyeksi Potong Cuti</span>
                                </a>
                            </div>
                        @endif
                    @endif

                    @if(!$isSpecialAdmin)
                        @can('dashboard-admin')
                            <div data-kt-menu-trigger="click" class="menu-item menu-accordion">
                                <span class="menu-link">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-wallet fs-2"></i>
                                    </span>
                                    <span class="menu-title">Master Gaji</span>
                                    <span class="menu-arrow"></span>
                                </span>
                                <div class="menu-sub menu-sub-accordion">
                                    @can('manage-ptkp')
                                        <div class="menu-item">
                                            <a class="menu-link" href="{{ route('manage-ptkp.index') }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">PTKP</span>
                                            </a>
                                        </div>
                                    @endcan
                                    @can('karyawan-ptkphistories')
                                        <div class="menu-item">
                                            <a class="menu-link" href="{{ route('karyawan-ptkphistories.index') }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">History PTKP Karyawan</span>
                                            </a>
                                        </div>
                                    @endcan
                                    @can('jenis-ters')
                                        <div class="menu-item">
                                            <a class="menu-link" href="{{ route('jenis-ters.index') }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">Jenis Ter</span>
                                            </a>
                                        </div>
                                    @endcan
                                    @can('range-brutos')
                                        <div class="menu-item">
                                            <a class="menu-link" href="{{ route('range-brutos.index') }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">Range Bruto</span>
                                            </a>
                                        </div>
                                    @endcan
                                </div>
                            </div>
                        @endcan
                    @endif

                    {{-- ============================================
                        SECTION: ATTENDANCE
                    ============================================ --}}
                    @if($isSpecialAdmin)
                        {{-- USER 3: TAMPILKAN HANYA 6 MENU KEHADIRAN --}}
                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7">Kehadiran</span>
                            </div>
                        </div>

                        {{-- 1. Fisik Surat Sakit --}}
                        @php
                            $pendingFisikSakit = (int) ($sbCtx['admin_pending_fisik_sakit'] ?? 0);
                        @endphp
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('terimafisiksakits.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-tick fs-2"></i>
                                </span>
                                <span class="menu-title">Fisik Surat Sakit</span>
                                @if($pendingFisikSakit > 0)
                                    <span class="menu-badge">
                                        <span class="badge badge-danger">{{ $pendingFisikSakit }}</span>
                                    </span>
                                @endif
                            </a>
                        </div>

                        {{-- 2. Matrix Kehadiran --}}
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-metrixkehadiran.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-chart-simple fs-2"></i>
                                </span>
                                <span class="menu-title">Matrix Kehadiran</span>
                            </a>
                        </div>

                        {{-- 3. Karyawan Belum Checkin --}}
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-karyawanalpha.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-tick fs-2"></i>
                                </span>
                                <span class="menu-title">Karyawan Belum Checkin</span>
                            </a>
                        </div>

                        {{-- 4. Kelola Kehadiran --}}
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-attendanceadmin.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-tick fs-2"></i>
                                </span>
                                <span class="menu-title">Kelola Kehadiran</span>
                            </a>
                        </div>

                        {{-- 5. Lupa Checkout --}}
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-lupacheckout.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-tick fs-2"></i>
                                </span>
                                <span class="menu-title">Lupa Checkout</span>
                            </a>
                        </div>

                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-saldocuti.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-wallet fs-2"></i>
                                </span>
                                <span class="menu-title">Saldo Cuti</span>
                            </a>
                        </div>

                        @php
                            $pendingCutiSetengahHari = (int) ($sbCtx['admin_pending_half_day'] ?? 0);
                        @endphp
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('absensicutisetengahhari.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-tick fs-2"></i>
                                </span>
                                <span class="menu-title">Report Karyawan Cuti Setengah Hari</span>
                                @if($pendingCutiSetengahHari > 0)
                                    <span class="menu-badge">
                                        <span class="badge badge-danger">{{ $pendingCutiSetengahHari }}</span>
                                    </span>
                                @endif
                            </a>
                        </div>

                    @else
                        {{-- USER NORMAL: TAMPILKAN MENU ATTENDANCE BIASA --}}
                        @canany(['manage-attendances', 'manage-attendances-input-by-admin'])
                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7">Kehadiran</span>
                            </div>
                        </div>

                        {{-- Menu Attendance (User Only) --}}
                        @can('manage-attendances')
                            @php
                                $logTodayType = $sbCtx['log_today_type'] ?? null;
                                $isHalfDayCuti = (bool) ($sbCtx['is_half_day_cuti'] ?? false);
                                $hasWFHToday = (bool) ($sbCtx['has_wfh_today'] ?? false);
                                $hasOutsideZoneToday = (bool) ($sbCtx['has_outside_zone_today'] ?? false);

                                $showRegularAttendance = (!$logTodayType || $logTodayType === 'attendance' || $isHalfDayCuti)
                                                        && !$hasWFHToday;

                                $showAttendanceAnywhere = (auth()->user()->role === 'admin' || $hasOutsideZoneToday)
                                                        && (!$logTodayType || $logTodayType === 'attendance' || $isHalfDayCuti);
                            @endphp

                            @if($showRegularAttendance && !$hasOutsideZoneToday)
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('attendance.create') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-entrance-right fs-2"></i>
                                    </span>
                                    <span class="menu-title">Check In / Out</span>
                                    @if($isHalfDayCuti)
                                        <span class="menu-badge">
                                            <span class="badge badge-warning badge-sm">Half Day</span>
                                        </span>
                                    @endif
                                </a>
                            </div>
                            @endif

                            @if($isHalfDayCuti)
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('absensicutisetengahhari.create') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-entrance-right fs-2"></i>
                                    </span>
                                    <span class="menu-title">Checkout Cuti 1/2 Hari</span>
                                </a>
                            </div>
                            @endif

                            @if($showAttendanceAnywhere)
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('attendance.anywhere') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-geolocation fs-2"></i>
                                    </span>
                                    <span class="menu-title">Attendance Anywhere</span>
                                    @if($isHalfDayCuti)
                                        <span class="menu-badge">
                                            <span class="badge badge-warning badge-sm">Half Day</span>
                                        </span>
                                    @elseif(auth()->user()->role === 'user' && $hasOutsideZoneToday)
                                        <span class="menu-badge">
                                            <span class="badge badge-success badge-sm">Aktif</span>
                                        </span>
                                    @endif
                                </a>
                            </div>
                            @endif
                        @endcan

                        @php
                            $hasActiveIzinPulangCepat = (bool) ($sbCtx['has_active_ipc'] ?? false);
                        @endphp

                        @if($hasActiveIzinPulangCepat)
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('absenizinpulcep.create') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-entrance-right fs-2"></i>
                                    </span>
                                    <span class="menu-title">Checkout Izin Pulang Cepat</span>
                                </a>
                            </div>
                        @endif

                        @can('report-attendance-user')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('attendancereport.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-document fs-2"></i>
                                </span>
                                <span class="menu-title">Laporan Kehadiran</span>
                            </a>
                        </div>
                        @endcan

                        @if(auth()->check() && auth()->user()->role === 'admin')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-attendanceadmin.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-tick fs-2"></i>
                                </span>
                                <span class="menu-title">Kelola Kehadiran</span>
                            </a>
                        </div>
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-karyawanalpha.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-tick fs-2"></i>
                                </span>
                                <span class="menu-title">Karyawan Belum Checkin</span>
                            </a>
                        </div>
                        @php
                            $pendingCutiSetengahHari = (int) ($sbCtx['admin_pending_half_day'] ?? 0);
                        @endphp
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('absensicutisetengahhari.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-tick fs-2"></i>
                                </span>
                                <span class="menu-title">Report Karyawan Cuti Setengah Hari</span>
                                @if($pendingCutiSetengahHari > 0)
                                    <span class="menu-badge">
                                        <span class="badge badge-danger">{{ $pendingCutiSetengahHari }}</span>
                                    </span>
                                @endif
                            </a>
                        </div>

                        @endif

                        @if(auth()->check() && auth()->user()->role === 'admin')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-lupacheckout.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-tick fs-2"></i>
                                </span>
                                <span class="menu-title">Lupa Checkout</span>
                            </a>
                        </div>
                        @endif
                        
                        @endcanany
                    @endif

                    

                    {{-- ============================================
                        SECTION: PENGAJUAN (HIDDEN UNTUK USER 3)
                    ============================================ --}}
                    @if(!$isSpecialAdmin)
                        @canany(['manage-pengajuan-cuti', 'manage-pengajuan-sakit', 'manage-pengajuanwfh','manage-outsidezones'])
                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7">Pengajuan</span>
                            </div>
                        </div>

                        @can('manage-pengajuan-cuti')
                        @php
                            $user = Auth::user();
                            $isAdmin = $user->role === 'admin';
                            $showFiturCuti = (bool) ($sbCtx['show_fitur_cuti'] ?? true);
                            $pendingCount = (int) ($sbCtx['pending_cuti'] ?? 0);
                        @endphp

                        @if ($showFiturCuti)
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('manage-pengajuancuti.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-calendar-add fs-2"></i>
                                    </span>
                                    <span class="menu-title">
                                        {{ $isAdmin ? 'Report Cuti' : 'Pengajuan Cuti' }}
                                    </span>
                                    @if($pendingCount > 0)
                                        <span class="menu-badge">
                                            <span class="badge {{ $isAdmin ? 'badge-warning' : 'badge-danger' }}">
                                                {{ $pendingCount }}
                                            </span>
                                        </span>
                                    @endif
                                </a>
                            </div>
                        @endif
                        @endcan


                        @php
                            $user = Auth::user();
                            $pendingCount = (int) ($sbCtx['pending_sakit'] ?? 0);
                        @endphp

                        @if ($user->role === 'user')
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('manage-pengajuansakit.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-capsule fs-2"></i>
                                    </span>
                                    <span class="menu-title">Pengajuan Sakit</span>
                                    @if($pendingCount > 0)
                                        <span class="menu-badge">
                                            <span class="badge badge-danger">{{ $pendingCount }}</span>
                                        </span>
                                    @endif
                                </a>
                            </div>

                        @elseif ($user->role === 'admin')
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('manage-pengajuansakit.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-capsule fs-2"></i>
                                    </span>
                                    <span class="menu-title">Report Sakit</span>
                                    @if($pendingCount > 0)
                                        <span class="menu-badge">
                                            <span class="badge badge-warning">{{ $pendingCount }}</span>
                                        </span>
                                    @endif
                                </a>
                            </div>
                        @endif

                        @can('manage-pengajuanwfh')
                            @if(!empty($sbCtx['has_wfh_history']))
                                <div class="menu-item">
                                    <a class="menu-link" href="{{ route('manage-pengajuanwfh.index') }}">
                                        <span class="menu-icon">
                                            <i class="ki-outline ki-home-2 fs-2"></i>
                                        </span>
                                        <span class="menu-title">WFH Report</span>
                                    </a>
                                </div>
                            @endif
                        @endcan

                        @can('manage-pengajuanwfh')
                            @if(!empty($sbCtx['has_wfh_today']))
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('createwfh.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-home-2 fs-2"></i>
                                    </span>
                                    <span class="menu-title">Absen WFH</span>
                                    @if(auth()->user()->role === 'user')
                                        <span class="menu-badge">
                                            <span class="badge badge-success badge-sm">Aktif</span>
                                        </span>
                                    @endif
                                </a>
                            </div>
                            @endif
                        @endcan


                        @can('manage-outsidezones')
                            @php
                                $isAdmin = Auth::user()->role === 'admin';
                                $routeName = 'manage-outsidezones.index';
                                $pendingCountOutside = (int) ($sbCtx['pending_outside'] ?? 0);
                            @endphp

                            <div class="menu-item">
                                <a class="menu-link" href="{{ route($routeName) }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline {{ $isAdmin ? 'ki-graph' : 'ki-compass' }} fs-2"></i>
                                    </span>

                                    <span class="menu-title">
                                        {{ $isAdmin ? 'Report Lokasi Luar Kantor' : 'Pengajuan Lokasi Luar Kantor' }}
                                    </span>

                                    @if($pendingCountOutside > 0)
                                        <span class="menu-badge">
                                            <span class="badge badge-danger">{{ $pendingCountOutside }}</span>
                                        </span>
                                    @endif
                                </a>
                            </div>
                        @endcan
                        @endcanany

                        @php
                            $user = Auth::user();
                            $pendingCountIPC = (int) ($sbCtx['pending_ipc'] ?? 0);
                        @endphp

                        @if ($user->role === 'user')
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('manage-izinpulcep.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-time fs-2"></i>
                                    </span>
                                    <span class="menu-title">Pengajuan IPC</span>
                                    @if($pendingCountIPC > 0)
                                        <span class="menu-badge">
                                            <span class="badge badge-danger">{{ $pendingCountIPC }}</span>
                                        </span>
                                    @endif
                                </a>
                            </div>

                        @elseif ($user->role === 'admin')
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('manage-izinpulcep.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-time fs-2"></i>
                                    </span>
                                    <span class="menu-title">Report IPC</span>
                                    @if($pendingCountIPC > 0)
                                        <span class="menu-badge">
                                            <span class="badge badge-warning">{{ $pendingCountIPC }}</span>
                                        </span>
                                    @endif
                                </a>
                            </div>
                        @endif

                        @if(auth()->check() && auth()->user()->role === 'admin')
                            @php
                                $pendingFisikSakit = (int) ($sbCtx['admin_pending_fisik_sakit'] ?? 0);
                            @endphp
                            
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('terimafisiksakits.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-calendar-tick fs-2"></i>
                                    </span>
                                    <span class="menu-title">Fisik Surat Sakit</span>
                                    @if($pendingFisikSakit > 0)
                                        <span class="menu-badge">
                                            <span class="badge badge-danger">{{ $pendingFisikSakit }}</span>
                                        </span>
                                    @endif
                                </a>
                            </div>
                        @endif
                        
                        @can('manage-tasklist')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-tasklist.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-people fs-2"></i>
                                </span>
                                <span class="menu-title">Task List</span>
                            </a>
                        </div>
                        @endcan
                        
                    @endif

                    {{-- ============================================
                        SECTION: REPORT TIM (HIDDEN UNTUK USER 3)
                    ============================================ --}}
                    @if(!$isSpecialAdmin)
                        @can('view-team-reports')
                            <div class="menu-item pt-5">
                                <div class="menu-content">
                                    <span class="menu-heading fw-bold text-uppercase fs-7">Report Tim</span>
                                </div>
                            </div>
                            
                            @php
                                $isAtasan = (bool) ($sbCtx['is_atasan'] ?? false);
                                $pendingCountAtasan = (int) ($sbCtx['pending_atasan'] ?? 0);

                                $isTeamMenuActive = request()->routeIs([
                                    'manage-attendanceadmin.index',
                                    'reportwfhatasan.index',
                                    'approvalcuti.index',
                                    'approvaloutsidezones.index',
                                    'approvalipulcep.index'
                                ]);
                            @endphp

                            @if($isAtasan)
                                <div class="menu-item">
                                    <a class="menu-link {{ request()->routeIs('dashboard.atasan') ? 'active' : '' }}" 
                                    href="{{ route('dashboard.atasan') }}">
                                        <span class="menu-icon">
                                            <i class="ki-outline ki-chart-simple fs-2"></i>
                                        </span>
                                        <span class="menu-title">Dashboard Approval</span>
                                        @if($pendingCountAtasan > 0)
                                            <span class="menu-badge">
                                                <span class="badge badge-danger">{{ $pendingCountAtasan }}</span>
                                            </span>
                                        @endif
                                    </a>
                                </div>

                                <div class="menu-item">
                                    <a class="menu-link {{ request()->routeIs('manage-depthead.index') ? 'active' : '' }}" 
                                    href="{{ route('manage-depthead.index') }}">
                                        <span class="menu-icon">
                                            <i class="ki-outline ki-profile-user fs-2"></i>
                                        </span>
                                        <span class="menu-title">Dept Head</span>
                                    </a>
                                </div>

                               @php
                                    $user = auth()->user();
                                @endphp

                                @if($user && (int) $user->karyawan_id === 6)
                                    @php
                                        $pendingReimbursementCount = 0;
                                        try {
                                            $reimbursementApi = app(\App\Services\ReimbursementApiService::class);
                                            $pendingReimbursementCount = $reimbursementApi->getPendingCount(true);
                                        } catch (\Exception $e) {
                                            \Log::warning('Failed to get reimbursement pending count: ' . $e->getMessage());
                                        }
                                    @endphp
                                    
                                    <div class="menu-item">
                                        <a class="menu-link {{ request()->routeIs('reimbursement-approval.index') ? 'active' : '' }}"
                                        href="{{ route('reimbursement-approval.index') }}">
                                            <span class="menu-icon">
                                                <i class="ki-outline ki-wallet fs-2"></i>
                                            </span>
                                            <span class="menu-title">Reimbursement Approval</span>
                                            @if($pendingReimbursementCount > 0)
                                                <span class="menu-badge">
                                                    <span class="badge badge-danger">{{ $pendingReimbursementCount }}</span>
                                                </span>
                                            @endif
                                        </a>
                                    </div>
                                @endif


                                <div data-kt-menu-trigger="click" class="menu-item menu-accordion {{ $isTeamMenuActive ? 'here show' : '' }}">
                                    <span class="menu-link">
                                        <span class="menu-icon">
                                            <i class="ki-outline ki-people fs-2"></i>
                                        </span>
                                        <span class="menu-title">Report Tim</span>
                                        <span class="menu-arrow"></span>
                                    </span>
                                    
                                    <div class="menu-sub menu-sub-accordion">
                                        <div class="menu-item">
                                            <a class="menu-link {{ request()->routeIs('manage-attendanceadmin.index') ? 'active' : '' }}" 
                                            href="{{ route('manage-attendanceadmin.index', ['atasan_id' => Auth::user()->karyawan_id]) }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">Kehadiran Tim</span>
                                            </a>
                                        </div>

                                        <div class="menu-item">
                                            <a class="menu-link {{ request()->routeIs('reportwfhatasan.index') ? 'active' : '' }}" 
                                            href="{{ route('reportwfhatasan.index') }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">WFH Tim</span>
                                            </a>
                                        </div>

                                        <div class="menu-item">
                                            <a class="menu-link {{ request()->routeIs('approvalcuti.index') ? 'active' : '' }}" 
                                            href="{{ route('approvalcuti.index') }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">Cuti Tim</span>
                                            </a>
                                        </div>

                                        <div class="menu-item">
                                            <a class="menu-link {{ request()->routeIs('reportsakitatasan.index') ? 'active' : '' }}" 
                                            href="{{ route('reportsakitatasan.index') }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">Sakit Tim</span>
                                            </a>
                                        </div>

                                        <div class="menu-item">
                                            <a class="menu-link {{ request()->routeIs('approvaloutsidezones.index') ? 'active' : '' }}" 
                                            href="{{ route('approvaloutsidezones.index') }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">Outside Zone Tim</span>
                                            </a>
                                        </div>

                                        <div class="menu-item">
                                            <a class="menu-link {{ request()->routeIs('approvalipulcep.index') ? 'active' : '' }}" 
                                            href="{{ route('approvalipulcep.index') }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">Izin Pulang Cepat Tim</span>
                                            </a>
                                        </div>
                                        <div class="menu-item">
                                            <a class="menu-link {{ request()->routeIs('manage-saldocuti.index') ? 'active' : '' }}" 
                                            href="{{ route('manage-saldocuti.index', ['atasan_id' => Auth::user()->karyawan_id]) }}">
                                                <span class="menu-bullet">
                                                    <span class="bullet bullet-dot"></span>
                                                </span>
                                                <span class="menu-title">Saldo Cuti Tim</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endcan
                    @endif

                    {{-- ============================================
                        SECTION: MASTER DATA (HIDDEN UNTUK USER 3)
                    ============================================ --}}
                    @if(!$isSpecialAdmin)
                        @can('dashboard-admin')
                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7">Master Data</span>
                            </div>
                        </div>

                        @can('manage-users')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-user.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-people fs-2"></i>
                                </span>
                                <span class="menu-title">Users</span>
                            </a>
                        </div>
                        @endcan

                        @if(Auth::user()->role === 'admin')
                        @php $pendingFaceMobile = \App\Models\User::where('face_mobile_status', 'pending')->count(); @endphp
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('face-enrollment.*') ? 'active' : '' }}" href="{{ route('face-enrollment.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-scan-barcode fs-2"></i>
                                </span>
                                <span class="menu-title">Persetujuan Wajah Mobile</span>
                                @if($pendingFaceMobile > 0)
                                    <span class="menu-badge">
                                        <span class="badge badge-danger">{{ $pendingFaceMobile }}</span>
                                    </span>
                                @endif
                            </a>
                        </div>
                        @endif

                        @can('manage-karyawan')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-karyawan.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-badge fs-2"></i>
                                </span>
                                <span class="menu-title">Karyawan</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-companies')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-companies.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-office-bag fs-2"></i>
                                </span>
                                <span class="menu-title">Perusahaan</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-jabatan')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-jabatan.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-ranking fs-2"></i>
                                </span>
                                <span class="menu-title">Jabatan</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-geozones')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-geozones.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-map fs-2"></i>
                                </span>
                                <span class="menu-title">Geozone</span>
                            </a>
                        </div>
                        @endcan

                        @canany(['manage-workschedules', 'manage-scheduleoverrides'])
                        <div class="menu-item">
                            <div class="menu-content pt-8 pb-2">
                                <span class="menu-section text-muted text-uppercase fs-11 fw-bold">Jadwal</span>
                            </div>
                        </div>
                        <div class="menu-item menu-accordion" data-kt-menu-trigger="click" data-kt-menu-placement="right-start">
                            <span class="menu-link">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-8 fs-2"></i>
                                </span>
                                <span class="menu-title">Jadwal Kerja</span>
                                <span class="menu-arrow"></span>
                            </span>
                            <div class="menu-sub menu-sub-accordion">
                                @can('manage-workschedules')
                                <div class="menu-item">
                                    <a class="menu-link" href="{{ route('manage-workschedules.index') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title">Jadwal Kerja</span>
                                    </a>
                                </div>
                                @endcan

                                @can('manage-scheduleoverrides')
                                <div class="menu-item">
                                    <a class="menu-link" href="{{ route('manage-scheduleoverrides.index') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title">Jadwal Bulan Puasa</span>
                                    </a>
                                </div>
                                @endcan
                            </div>
                        </div>
                        @endcanany

                        

                        @can('manage-public-holiday')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-puclicholiday.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-calendar-remove fs-2"></i>
                                </span>
                                <span class="menu-title">Hari Libur</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-metrix-kehadiran')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-metrixkehadiran.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-chart-simple fs-2"></i>
                                </span>
                                <span class="menu-title">Matrix Kehadiran</span>
                            </a>
                        </div>
                        @endcan
                        @endcan
                    @endif

                    {{-- ============================================
                        SECTION: CUTI & KONTRAK (HIDDEN UNTUK USER 3)
                    ============================================ --}}
                    @if(!$isSpecialAdmin)
                        @can('dashboard-admin')
                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7">Cuti & Kontrak</span>
                            </div>
                        </div>

                        @can('manage-cutis')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-cutis.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-category fs-2"></i>
                                </span>
                                <span class="menu-title">Kategori Cuti</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-periodecutis')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-periodecutis.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-time fs-2"></i>
                                </span>
                                <span class="menu-title">Periode Cuti</span>
                            </a>
                        </div>
                        @endcan

                        @if(Auth::user()->role === 'admin')
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('aturan-cuti-tambahan.*') ? 'active' : '' }}" href="{{ route('aturan-cuti-tambahan.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-setting-2 fs-2"></i>
                                </span>
                                <span class="menu-title">Aturan Cuti Additional</span>
                            </a>
                        </div>
                        @endif

                        @can('manage-saldocuti')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-saldocuti.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-wallet fs-2"></i>
                                </span>
                                <span class="menu-title">Saldo Cuti</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-balancecuti')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-balancecuti.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-wallet fs-2"></i>
                                </span>
                                <span class="menu-title">Balance Cuti</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-kontrak')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-kontrak.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-document fs-2"></i>
                                </span>
                                <span class="menu-title">Kontrak Karyawan</span>
                            </a>
                        </div>
                        @endcan
                        @can('manage-jeniskontrak')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-jeniskontrak.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-document fs-2"></i>
                                </span>
                                <span class="menu-title">Jenis Kontrak</span>
                            </a>
                        </div>
                        @endcan
                        @endcan
                    @endif

                    {{-- ============================================
                        SECTION: PLANNING (HIDDEN UNTUK USER 3)
                    ============================================ --}}
                    @if(!$isSpecialAdmin)
                        @if(in_array(Auth::id(), [54, 63, 61, 68]))
                            @canany(['pengajuan-work-from-home-planners'])
                                <div class="menu-item pt-5">
                                    <div class="menu-content">
                                        <span class="menu-heading fw-bold text-uppercase fs-7">Perencanaan</span>
                                    </div>
                                </div>

                                @can('pengajuan-work-from-home-planners')
                                    <div class="menu-item">
                                        <a class="menu-link" href="{{ route('manage-plannerwfh.index') }}">
                                            <span class="menu-icon">
                                                <i class="ki-outline ki-calendar-search fs-2"></i>
                                            </span>
                                            <span class="menu-title">Plan WFH</span>
                                        </a>
                                    </div>
                                @endcan
                            @endcanany
                        @endif
                    @endif

                    {{-- ============================================
                        SECTION: MUTASI (HIDDEN UNTUK USER 3)
                    ============================================ --}}
                    @if(!$isSpecialAdmin)
                        @can('dashboard-admin')
                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7">Mutasi</span>
                            </div>
                        </div>

                        @can('manage-mutasijabatan')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-mutasijabatan.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-arrows-loop fs-2"></i>
                                </span>
                                <span class="menu-title">Mutasi Jabatan</span>
                            </a>
                        </div>
                        @endcan

                        @can('manage-mutasiperusahaan')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-mutasiperusahaan.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-switch fs-2"></i>
                                </span>
                                <span class="menu-title">Mutasi Perusahaan</span>
                            </a>
                        </div>
                        @endcan
                        @endcan
                    @endif

                    {{-- ============================================
                        SECTION: REPORTS & TRACKING (HIDDEN UNTUK USER 3)
                    ============================================ --}}
                    @if(!$isSpecialAdmin)
                        @can('dashboard-admin')
                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7">Laporan & Tracking</span>
                            </div>
                        </div>

                        @can('manage-dailylog')
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('manage-dailylog.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-notepad fs-2"></i>
                                </span>
                                <span class="menu-title">Daily Log</span>
                            </a>
                        </div>
                        @endcan

                        @auth
                            @if (auth()->user()->role === 'admin')
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('maps.tracking') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-geolocation-home fs-2"></i>
                                    </span>
                                    <span class="menu-title">Tracking Check In</span>
                                </a>
                            </div>
                            @endif
                        @endauth
                        @endcan
                    @endif

                    {{-- ============================================
                        SECTION: JABATAN & PERUSAHAAN (HIDDEN UNTUK USER 3)
                    ============================================ --}}
                    @if(!$isSpecialAdmin)
                        @can('manage-jabatan-perusahaan-karyawan')
                            <div class="menu-item pt-5">
                                <div class="menu-content">
                                    <span class="menu-heading fw-bold text-uppercase fs-7">Info Jabatan</span>
                                </div>
                            </div>
                            
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('manage-jabatanperusahaankaryawan.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-profile-user fs-2"></i>
                                    </span>
                                    <span class="menu-title">Jabatan & Perusahaan</span>
                                </a>
                            </div>
                        @endcan
                        @can('manage-hiring')
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('manage-hiring.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-profile-user fs-2"></i>
                                    </span>
                                    <span class="menu-title">Hiring</span>
                                </a>
                            </div>
                        @endcan
                        @can('manage-announcement')
                            <div class="menu-item">
                                <a class="menu-link" href="{{ route('manage-announcement.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-profile-user fs-2"></i>
                                    </span>
                                    <span class="menu-title">Announcement</span>
                                </a>
                            </div>
                        @endcan
                    @endif

                    {{-- ============================================
                        DIVIDER & LOGOUT
                    ============================================ --}}
                    <div class="menu-item">
                        <div class="menu-content">
                            <div class="separator mx-1 my-4"></div>
                        </div>
                    </div>

                    <div class="menu-item">
                        <a class="menu-link" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <span class="menu-icon">
                                <i class="ki-outline ki-exit-right fs-2"></i>
                            </span>
                            <span class="menu-title">Logout</span>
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
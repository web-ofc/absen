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
                    
                    {{-- ============================================
                        DASHBOARD
                    ============================================ --}}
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

                    @can('profile-user')
                    <div class="menu-item">
                        <a class="menu-link" href="{{ route('user.profile') }}">
                            <span class="menu-icon">
                                <i class="ki-outline ki-profile-circle fs-2"></i>
                            </span>
                            <span class="menu-title">Profile User</span>
                        </a>
                    </div>
                    @endcan

                    @can('manage-empolyee-summary')
                    <div class="menu-item">
                        <a class="menu-link" href="{{ route('employee-summary.index') }}">
                            <span class="menu-icon">
                                <i class="ki-outline ki-profile-circle fs-2"></i>
                            </span>
                            <span class="menu-title">Report Summary</span>
                        </a>
                    </div>
                    @endcan

                    {{-- ============================================
                        SECTION: ATTENDANCE (User & Admin)
                    ============================================ --}}
                    @canany(['manage-attendances', 'manage-attendances-input-by-admin'])
                    <div class="menu-item pt-5">
                        <div class="menu-content">
                            <span class="menu-heading fw-bold text-uppercase fs-7">Kehadiran</span>
                        </div>
                    </div>

                   {{-- Menu Attendance (User Only) --}}
                    @can('manage-attendances')
                        @php
                            $today = date('Y-m-d');
                            $karyawanId = Auth::user()->karyawan_id;
                            
                            $logToday = DB::table('v_daily_attendance_log')
                                ->where('karyawan_id', $karyawanId)
                                ->where('tanggal', $today)
                                ->first();
                            
                            // ✅ UBAH: Langsung cek pengajuan_cutis tanpa tergantung logToday
                            $isHalfDayCuti = DB::table('pengajuan_cutis as pc')
                                ->join('cutis as c', 'pc.cuti_id', '=', 'c.id')
                                ->where('pc.karyawan_id', $karyawanId)
                                ->where('pc.status', 'approved')
                                ->where('c.is_half_day', 1)
                                ->where('pc.start_date', '<=', $today)
                                ->where('pc.end_date', '>=', $today)
                                ->exists();
                            
                            // Hidden jika ada jadwal WFH hari ini
                            $hasWFHToday = auth()->user()->hasWFHScheduleToday();
                            
                            // Show menu Check In/Out jika: tidak ada log, atau attendance (masih bisa checkout), atau half day cuti
                            // DAN tidak ada jadwal WFH
                            $showRegularAttendance = (!$logToday || $logToday->tipe_log === 'attendance' || $isHalfDayCuti) 
                                                    && !$hasWFHToday;
                            
                            // Show menu Attendance Anywhere jika: admin ATAU ada outside zone schedule
                            $showAttendanceAnywhere = (auth()->user()->role === 'admin' || auth()->user()->hasOutsideZonecheduleToday())
                                                    && (!$logToday || $logToday->tipe_log === 'attendance' || $isHalfDayCuti);
                        @endphp
                        
                        {{-- Menu Check In/Out Reguler --}}
                        @if($showRegularAttendance && !auth()->user()->hasOutsideZonecheduleToday())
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
                        
                        {{-- Menu Checkout Cuti Setengah Hari (hanya muncul jika ada cuti setengah hari) --}}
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
                        
                        {{-- Menu Attendance Anywhere (Admin & User dengan Outside Zone) --}}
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
                                @elseif(auth()->user()->role === 'user' && auth()->user()->hasOutsideZonecheduleToday())
                                    <span class="menu-badge">
                                        <span class="badge badge-success badge-sm">Aktif</span>
                                    </span>
                                @endif
                            </a>
                        </div>
                        @endif
                    @endcan

                   @php
                        $hasActiveIzinPulangCepat = false;
                        
                        if (Auth::check()) {
                            $hasActiveIzinPulangCepat = \App\Models\IzinPulangCepat::where('karyawan_id', Auth::user()->karyawan_id)
                                ->where('status', 'approved')
                                ->whereDate('date', now()->toDateString())
                                ->exists();
                        }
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
                    <div class="menu-item">
                        <a class="menu-link" href="{{ route('absensicutisetengahhari.index') }}">
                            <span class="menu-icon">
                                <i class="ki-outline ki-calendar-tick fs-2"></i>
                            </span>
                            <span class="menu-title">Report Karyawan Cuti Setengah Hari</span>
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

                    {{-- ============================================
                        SECTION: PENGAJUAN (User & Admin)
                    ============================================ --}}
                    @canany(['manage-pengajuan-cuti', 'manage-pengajuan-sakit', 'manage-pengajuanwfh','manage-outsidezones'])
                    <div class="menu-item pt-5">
                        <div class="menu-content">
                            <span class="menu-heading fw-bold text-uppercase fs-7">Pengajuan</span>
                        </div>
                    </div>

                    @can('manage-pengajuan-cuti')
                    @php
                        $user = Auth::user();
                        $karyawanId = $user->karyawan_id;
                        $isAdmin = $user->role === 'admin';

                        // Cek apakah fitur cuti disembunyikan berdasarkan jenis kontrak
                        $showFiturCuti = true;
                        if ($karyawanId) {
                            $kontrak = DB::table('v_kontrak_karyawan_terakhir as vk')
                                ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
                                ->select('jk.hidden_fitur_cuti')
                                ->where('vk.karyawan_id', $karyawanId)
                                ->first();

                            $showFiturCuti = !($kontrak->hidden_fitur_cuti ?? false);
                        }

                        // Hitung jumlah pending
                        $pendingCount = 0;
                        if ($showFiturCuti) {
                            if ($isAdmin) {
                                // Admin lihat semua pending
                                $pendingCount = DB::table('pengajuan_cutis')
                                    ->where('status', 'pending')
                                    ->count();
                            } else {
                                // User lihat pending miliknya sendiri
                                $pendingCount = DB::table('pengajuan_cutis')
                                    ->where('status', 'pending')
                                    ->where('karyawan_id', $karyawanId)
                                    ->count();
                            }
                        }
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
                    @endphp

                    @if ($user->role === 'user')
                        @php
                            $pendingCount = DB::table('pengajuan_sakits')
                                ->where('status', 'pending')
                                ->where('karyawan_id', $user->karyawan_id)
                                ->count();
                        @endphp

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
                        @php
                            $pendingCount = DB::table('pengajuan_sakits')
                                ->where('status', 'pending')
                                ->count();
                        @endphp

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
                        @if(auth()->user()->hasWfhHistory())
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
                        @if( auth()->user()->hasWFHScheduleToday())
                        <div class="menu-item">
                            <a class="menu-link" href="{{ route('createwfh.index') }}">
                                <span class="menu-icon">
                                    <i class="ki-outline ki-home-2 fs-2"></i>
                                </span>
                                <span class="menu-title">Absen WFH</span>
                                @if(auth()->user()->role === 'user' && auth()->user()->hasWFHScheduleToday())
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
                            $routeName = 'manage-outsidezones.index'; // Route tetap sama
                            $user = Auth::user();
                            $karyawanId = $user->karyawan_id;
                            
                            $pendingCountOutside = 0;

                            // Logika Perhitungan Notifikasi
                            if ($isAdmin) {
                                // JIKA ADMIN: Hitung SEMUA pengajuan Outside Zone yang statusnya 'pending'
                                $pendingCountOutside = DB::table('outside_zones')
                                    ->where('status', 'pending')
                                    ->count();
                            } else {
                                // JIKA BUKAN ADMIN (User Biasa): Hitung hanya pengajuan miliknya yang 'pending'
                                $pendingCountOutside = DB::table('outside_zones')
                                    ->where('status', 'pending')
                                    ->where('karyawan_id', $karyawanId)
                                    ->count();
                            }
                        @endphp

                        <div class="menu-item">
                            <a class="menu-link" href="{{ route($routeName) }}">
                                <span class="menu-icon">
                                    <i class="ki-outline {{ $isAdmin ? 'ki-graph' : 'ki-compass' }} fs-2"></i>
                                </span>

                                <span class="menu-title">
                                    {{ $isAdmin ? 'Report Lokasi Luar Kantor' : 'Pengajuan Lokasi Luar Kantor' }}
                                </span>

                                {{-- Badge akan muncul jika $pendingCountOutside lebih dari 0 --}}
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
                    @endphp

                    @if ($user->role === 'user')
                        @php
                            $pendingCountIPC = DB::table('izin_pulang_cepats')
                                ->where('status', 'pending')
                                ->where('karyawan_id', $user->karyawan_id)
                                ->count();
                        @endphp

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
                        @php
                            $pendingCountIPC = DB::table('izin_pulang_cepats')
                                ->where('status', 'pending')
                                ->count();
                        @endphp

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
                            // ✅ Hitung pengajuan sakit yang approved tapi belum terima fisik
                            $pendingFisikSakit = DB::table('pengajuan_sakits')
                                ->where('status', 'approved')
                                ->whereNull('tanggal_terima_fisik')
                                ->count();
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
                       

                    @can('view-team-reports') {{-- Bikin gate dulu di AuthServiceProvider --}}
                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7">Report Tim</span>
                            </div>
                        </div>
                        
                        @php
                            // Inisialisasi variabel
                            $isAtasan = false;
                            $pendingCountAtasan = 0;
                            
                            // Cek apakah user adalah atasan
                            if (Auth::user()->karyawan) {
                                $isAtasan = Auth::user()->karyawan->is_atasan;
                                
                                // Jika adalah atasan, hitung pending approval
                                if ($isAtasan) {
                                    $pendingCountAtasan = DB::table('pengajuan_cutis')
                                        ->where('atasan_id', Auth::user()->karyawan_id)
                                        ->where('status', 'pending')
                                        ->count();
                                        
                                    $pendingCountAtasan += DB::table('outside_zones')
                                        ->where('atasan_id', Auth::user()->karyawan_id)
                                        ->where('status', 'pending')
                                        ->count();

                                     $pendingCountAtasan += DB::table('izin_pulang_cepats')  // ✅ INI SUDAH ADA
                                        ->where('atasan_id', Auth::user()->karyawan_id)
                                        ->where('status', 'pending')
                                        ->count();
                                }
                            }
                            
                            // Double check dengan relasi bawahan
                            if (auth()->user() && auth()->user()->karyawan_id) {
                                $karyawan = \App\Models\Karyawan::find(auth()->user()->karyawan_id);
                                if ($karyawan && $karyawan->bawahan()->count() > 0) {
                                    $isAtasan = true;
                                }
                            }

                            // Cek apakah salah satu submenu sedang aktif
                            $isTeamMenuActive = request()->routeIs([
                                'manage-attendanceadmin.index',
                                'reportwfhatasan.index',
                                'approvalcuti.index',
                                'approvaloutsidezones.index',
                                'approvalipulcep.index'
                            ]);
                        @endphp

                        @if($isAtasan)
                            {{-- Dashboard Approval - Menu Terpisah --}}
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

                            {{-- Dept Head - Menu Terpisah --}}
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('manage-depthead.index') ? 'active' : '' }}" 
                                href="{{ route('manage-depthead.index') }}">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-profile-user fs-2"></i>
                                    </span>
                                    <span class="menu-title">Dept Head</span>
                                </a>
                            </div>

                            {{-- Submenu Report Tim --}}
                            <div data-kt-menu-trigger="click" class="menu-item menu-accordion {{ $isTeamMenuActive ? 'here show' : '' }}">
                                <span class="menu-link">
                                    <span class="menu-icon">
                                        <i class="ki-outline ki-people fs-2"></i>
                                    </span>
                                    <span class="menu-title">Report Tim</span>
                                    <span class="menu-arrow"></span>
                                </span>
                                
                                <div class="menu-sub menu-sub-accordion">
                                    {{-- Report Kehadiran --}}
                                    <div class="menu-item">
                                        <a class="menu-link {{ request()->routeIs('manage-attendanceadmin.index') ? 'active' : '' }}" 
                                        href="{{ route('manage-attendanceadmin.index', ['atasan_id' => Auth::user()->karyawan_id]) }}">
                                            <span class="menu-bullet">
                                                <span class="bullet bullet-dot"></span>
                                            </span>
                                            <span class="menu-title">Kehadiran Tim</span>
                                        </a>
                                    </div>

                                    {{-- Report WFH --}}
                                    <div class="menu-item">
                                        <a class="menu-link {{ request()->routeIs('reportwfhatasan.index') ? 'active' : '' }}" 
                                        href="{{ route('reportwfhatasan.index') }}">
                                            <span class="menu-bullet">
                                                <span class="bullet bullet-dot"></span>
                                            </span>
                                            <span class="menu-title">WFH Tim</span>
                                        </a>
                                    </div>

                                    {{-- Report Cuti --}}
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

                                    {{-- Report Outside Zone --}}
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
                                </div>
                            </div>

                        @endif
                    @endcan
                    
                    
                    {{-- ============================================
                        SECTION: MASTER DATA (Admin Only)
                    ============================================ --}}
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

                    @can('manage-workschedules')
                    <div class="menu-item">
                        <a class="menu-link" href="{{ route('manage-workschedules.index') }}">
                            <span class="menu-icon">
                                <i class="ki-outline ki-calendar-8 fs-2"></i>
                            </span>
                            <span class="menu-title">Jadwal Kerja</span>
                        </a>
                    </div>
                    @endcan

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

                    {{-- ============================================
                        SECTION: CUTI & KONTRAK (Admin Only)
                    ============================================ --}}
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

                    {{-- ============================================
                        SECTION: PLANNING (Admin & Atasan)
                    ============================================ --}}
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



                    {{-- ============================================
                        SECTION: MUTASI (Admin Only)
                    ============================================ --}}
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

                    {{-- ============================================
                        SECTION: REPORTS & TRACKING (Admin Only)
                    ============================================ --}}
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

                    {{-- ============================================
                        SECTION: JABATAN & PERUSAHAAN (User View)
                    ============================================ --}}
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
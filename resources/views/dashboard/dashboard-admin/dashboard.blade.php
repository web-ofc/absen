@extends('layouts.master')

@section('title', $title)

@push('styles')
<style>
.dashboard-card {
    transition: all 0.3s ease;
}
.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}
.alert-badge {
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}
</style>
@endpush

@section('content')
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0">
                    <i class="ki-duotone ki-element-11 fs-2 me-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                        <span class="path3"></span>
                        <span class="path4"></span>
                    </i>
                    Dashboard Admin HR System
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Dashboard</a>
                    </li>
                    <li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
                    <li class="breadcrumb-item text-muted">Overview</li>
                </ul>
            </div>
            <div class="d-flex align-items-center gap-2 gap-lg-3">
                <button class="btn btn-sm btn-flex bg-body btn-color-gray-700 btn-active-color-primary fw-bold" onclick="location.reload()">
                    <i class="ki-duotone ki-arrows-circle fs-6 text-muted me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Refresh Data
                </button>
            </div>
        </div>
    </div>

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid" data-rt-live="admin-content">
        <div id="kt_app_content_container" class="app-container">
            
            <!-- SECTION 1: Overview Cards dengan Notifikasi Pending -->
            <div class="row g-5 g-xl-10 mb-5 mb-xl-10">
                <!-- Total Karyawan -->
                <div class="col-md-6 col-xl-3">
                    <div class="card card-flush dashboard-card bgi-no-repeat bgi-size-contain bgi-position-x-end" style="background-color: #F1416C;background-image:url('{{ asset('assets/media/patterns/vector-1.png') }}')">
                        <div class="card-header pt-5">
                            <div class="card-title d-flex flex-column">
                                <span class="fs-2hx fw-bold text-white me-2 lh-1 ls-n2">{{ $stats['total_users'] }}</span>
                                <span class="text-white opacity-75 pt-1 fw-semibold fs-6">Total Karyawan</span>
                            </div>
                        </div>
                        <div class="card-body d-flex align-items-end pt-0">
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="d-flex justify-content-between fw-bold fs-6 text-white opacity-75 w-100 mt-auto mb-2">
                                    <span>Aktif: {{ $stats['active_users'] }}</span>
                                    <span>{{ $stats['total_users'] > 0 ? number_format(($stats['active_users'] / $stats['total_users']) * 100, 1) : 0 }}%</span>
                                </div>
                                <div class="h-8px mx-3 w-100 bg-white bg-opacity-50 rounded">
                                    <div class="bg-white rounded h-8px" style="width: {{ $stats['total_users'] > 0 ? ($stats['active_users'] / $stats['total_users']) * 100 : 0 }}%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hadir Hari Ini -->
                <div class="col-md-6 col-xl-3">
                    <div class="card card-flush dashboard-card bgi-no-repeat bgi-size-contain bgi-position-x-end" style="background-color: #7239EA;background-image:url('{{ asset('assets/media/patterns/vector-2.png') }}')">
                        <div class="card-header pt-5">
                            <div class="card-title d-flex flex-column">
                                <span class="fs-2hx fw-bold text-white me-2 lh-1 ls-n2">{{ $todayStats['present_today'] }}</span>
                                <span class="text-white opacity-75 pt-1 fw-semibold fs-6">Hadir Hari Ini</span>
                            </div>
                        </div>
                        <div class="card-body d-flex align-items-end pt-0">
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="d-flex justify-content-between fw-bold fs-6 text-white opacity-75 w-100 mt-auto mb-2">
                                    <span>{{ date('d M Y') }}</span>
                                    <span>{{ $stats['active_users'] > 0 ? number_format(($todayStats['present_today'] / $stats['active_users']) * 100, 1) : 0 }}%</span>
                                </div>
                                <div class="h-8px mx-3 w-100 bg-white bg-opacity-50 rounded">
                                    <div class="bg-white rounded h-8px" style="width: {{ $stats['active_users'] > 0 ? ($todayStats['present_today'] / $stats['active_users']) * 100 : 0 }}%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Approvals -->
                <div class="col-md-6 col-xl-3">
                    <div class="card card-flush dashboard-card bgi-no-repeat bgi-size-contain bgi-position-x-end" style="background-color: #FFC700;background-image:url('{{ asset('assets/media/patterns/vector-4.png') }}')">
                        <div class="card-header pt-5">
                            <div class="card-title d-flex flex-column">
                                <span class="fs-2hx fw-bold text-white me-2 lh-1 ls-n2">{{ $pendingApprovals['total_pending'] }}</span>
                                <span class="text-white opacity-75 pt-1 fw-semibold fs-6">Perlu Approval</span>
                                @if($pendingApprovals['total_pending'] > 0)
                                    <span class="badge badge-light-danger alert-badge mt-2">Butuh Tindakan!</span>
                                @endif
                            </div>
                        </div>
                        <div class="card-body d-flex align-items-end pt-0">
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="d-flex justify-content-between fw-bold fs-7 text-white opacity-75 w-100 mt-auto mb-2">
                                    <span>Cuti: {{ $pendingApprovals['pending_cuti'] }}</span>
                                    <span>Sakit: {{ $pendingApprovals['pending_sakit'] }}</span>
                                    <span>WFH: {{ $pendingApprovals['pending_wfh'] }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lokasi & Jadwal -->
                <div class="col-md-6 col-xl-3">
                    <div class="card card-flush dashboard-card bgi-no-repeat bgi-size-contain bgi-position-x-end" style="background-color: #17C653;background-image:url('{{ asset('assets/media/patterns/vector-3.png') }}')">
                        <div class="card-header pt-5">
                            <div class="card-title d-flex flex-column">
                                <span class="fs-2hx fw-bold text-white me-2 lh-1 ls-n2">{{ $stats['total_geozones'] }}</span>
                                <span class="text-white opacity-75 pt-1 fw-semibold fs-6">Lokasi Kerja Aktif</span>
                            </div>
                        </div>
                        <div class="card-body d-flex align-items-end pt-0">
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="d-flex justify-content-between fw-bold fs-6 text-white opacity-75 w-100 mt-auto mb-2">
                                    <span>Jadwal: {{ $stats['total_schedules'] }}</span>
                                    <span>Perusahaan: {{ $stats['total_companies'] }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: Today's Detailed Stats -->
            <div class="row g-5 g-xl-10 mb-5 mb-xl-10">
                <div class="col-xl-8">
                    <div class="card card-flush h-md-100">
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-dark">Statistik Hari Ini</span>
                                <span class="text-muted mt-1 fw-semibold fs-7">{{ date('l, d F Y') }}</span>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row g-5">
                                <!-- Hadir -->
                                <div class="col-md-3">
                                    <div class="border border-dashed border-gray-300 rounded text-center p-5">
                                        <i class="ki-duotone ki-check-circle fs-3x text-success mb-3">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        <div class="fs-2hx fw-bold text-gray-800" data-kt-countup="true" data-kt-countup-value="{{ $todayStats['present_today'] }}">0</div>
                                        <div class="fw-semibold text-gray-400 mt-2">Hadir</div>
                                    </div>
                                </div>
                                <!-- Terlambat -->
                                <div class="col-md-3">
                                    <div class="border border-dashed border-gray-300 rounded text-center p-5">
                                        <i class="ki-duotone ki-time fs-3x text-danger mb-3">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        <div class="fs-2hx fw-bold text-gray-800" data-kt-countup="true" data-kt-countup-value="{{ $todayStats['late_today'] }}">0</div>
                                        <div class="fw-semibold text-gray-400 mt-2">Terlambat</div>
                                    </div>
                                </div>
                                <!-- Belum Checkout -->
                                <div class="col-md-3">
                                    <div class="border border-dashed border-gray-300 rounded text-center p-5">
                                        <i class="ki-duotone ki-entrance-right fs-3x text-warning mb-3">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        <div class="fs-2hx fw-bold text-gray-800" data-kt-countup="true" data-kt-countup-value="{{ $todayStats['not_checkout'] }}">0</div>
                                        <div class="fw-semibold text-gray-400 mt-2">Belum Checkout</div>
                                    </div>
                                </div>
                                <!-- Cuti/Izin -->
                                <div class="col-md-3">
                                    <div class="border border-dashed border-gray-300 rounded text-center p-5">
                                        <i class="ki-duotone ki-calendar fs-3x text-info mb-3">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        <div class="fs-2hx fw-bold text-gray-800" data-kt-countup="true" data-kt-countup-value="{{ $todayStats['on_leave'] + $todayStats['sick_leave'] + $todayStats['wfh_today'] }}">0</div>
                                        <div class="fw-semibold text-gray-400 mt-2">Cuti/Sakit/WFH</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contract Expiring Soon -->
                <div class="col-xl-4">
                    <div class="card card-flush h-md-100">
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-dark">Kontrak Akan Habis</span>
                                <span class="text-muted mt-1 fw-semibold fs-7">30 hari ke depan</span>
                            </h3>
                        </div>
                        <div class="card-body pt-5">
                            @forelse($contractExpiring as $contract)
                                <div class="d-flex align-items-center mb-5">
                                    <div class="symbol symbol-40px me-3">
                                        <div class="symbol-label bg-light-danger">
                                            <i class="ki-duotone ki-document fs-2 text-danger">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <a href="#" class="text-dark fw-bold text-hover-primary fs-6">{{ $contract->karyawan->nama_lengkap ?? 'N/A' }}</a>
                                        <span class="text-muted fw-semibold d-block">{{ \Carbon\Carbon::parse($contract->end_date_kontrak)->format('d M Y') }}</span>
                                    </div>
                                    <span class="badge badge-light-danger">{{ \Carbon\Carbon::parse($contract->end_date_kontrak)->diffInDays(now()) }} hari</span>
                                </div>
                            @empty
                                <div class="text-center text-muted">
                                    <i class="ki-duotone ki-information-5 fs-3x mb-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                    </i>
                                    <p>Tidak ada kontrak yang akan habis</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 3: Charts -->
            <div class="row g-5 g-xl-10 mb-5 mb-xl-10">
                <!-- Attendance Trend Chart -->
                <div class="col-xl-8">
                    <div class="card card-flush h-xl-100">
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-dark">Tren Kehadiran 7 Hari Terakhir</span>
                                <span class="text-muted mt-1 fw-semibold fs-7">Grafik kehadiran harian</span>
                            </h3>
                        </div>
                        <div class="card-body pt-6">
                            <div id="kt_charts_attendance_trend" data-rt-keep style="height: 350px"></div>
                        </div>
                    </div>
                </div>

                <!-- Top Performers -->
                <div class="col-xl-4">
                    <div class="card card-flush h-xl-100">
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-dark">Top Performers</span>
                                <span class="text-muted mt-1 fw-semibold fs-7">Kehadiran terbaik bulan ini</span>
                            </h3>
                        </div>
                        <div class="card-body">
                            @forelse($topPerformers as $index => $performer)
                                <div class="d-flex align-items-center mb-6">
                                    <div class="symbol symbol-45px me-4">
                                        @if($performer->photo)
                                            <img src="{{ asset('storage/' . $performer->photo) }}" alt="{{ $performer->name }}" />
                                        @else
                                            <div class="symbol-label bg-light-primary text-primary fw-bold fs-5">
                                                {{ strtoupper(substr($performer->name, 0, 1)) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1">
                                        <span class="text-dark fw-bold text-hover-primary fs-6 d-block">{{ $performer->name }}</span>
                                        <span class="text-muted fw-semibold">{{ $performer->attendances_count }} kehadiran</span>
                                    </div>
                                    @if($index == 0)
                                        <i class="ki-duotone ki-crown fs-2 text-warning"></i>
                                    @elseif($index == 1)
                                        <i class="ki-duotone ki-medal-star fs-2 text-primary"></i>
                                    @elseif($index == 2)
                                        <i class="ki-duotone ki-star fs-2 text-success"></i>
                                    @else
                                        <span class="badge badge-light-primary">#{{ $index + 1 }}</span>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center text-muted py-10">Belum ada data</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 4: Recent Activities & Distribution -->
            <div class="row g-5 g-xl-10 mb-5 mb-xl-10">
                <!-- Recent Attendances -->
                <div class="col-xl-6">
                    <div class="card card-flush h-xl-100">
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-dark">Aktivitas Terbaru</span>
                                <span class="text-muted mt-1 fw-semibold fs-7">10 absensi terakhir</span>
                            </h3>
                            <div class="card-toolbar">
                                <a href="{{ route('attendancereport.index') }}" class="btn btn-sm btn-light-primary">Lihat Semua</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="scroll-y h-400px pe-3">
                                @forelse($recentAttendances as $attendance)
                                    <div class="d-flex align-items-center mb-7">
                                        <div class="symbol symbol-50px me-4">
                                            @if($attendance->user->photo)
                                                <img src="{{ asset('storage/' . $attendance->user->photo) }}" alt="{{ $attendance->user->name }}" />
                                            @else
                                                <div class="symbol-label bg-light-primary text-primary fw-bold">
                                                    {{ strtoupper(substr($attendance->user->name, 0, 1)) }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="flex-grow-1">
                                            <a href="#" class="text-dark fw-bold text-hover-primary fs-6">{{ $attendance->user->name }}</a>
                                            <span class="text-muted fw-semibold d-block fs-7">
                                                @if($attendance->time_in && $attendance->time_out)
                                                    In: {{ \Carbon\Carbon::parse($attendance->time_in)->format('H:i') }} | Out: {{ \Carbon\Carbon::parse($attendance->time_out)->format('H:i') }}
                                                @elseif($attendance->time_in)
                                                    Check-in: {{ \Carbon\Carbon::parse($attendance->time_in)->format('H:i') }}
                                                @endif
                                            </span>
                                        </div>
                                        <div class="text-end">
                                            @if($attendance->time_in && $attendance->time_out)
                                                <span class="badge badge-light-success">Selesai</span>
                                            @elseif($attendance->time_in)
                                                <span class="badge badge-light-warning">Aktif</span>
                                            @endif
                                            <div class="text-muted fs-8 mt-1">{{ \Carbon\Carbon::parse($attendance->created_at)->diffForHumans() }}</div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-10 text-muted">Belum ada aktivitas</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-6">
                    <!-- Birthday This Month -->
                    <div class="card card-flush">
                        <div class="card-header pt-5">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-dark">Ulang Tahun Bulan Ini</span>
                            </h3>
                        </div>
                        <div class="card-body pt-5">
                            @forelse($birthdaysThisMonth as $birthday)
                                <div class="d-flex align-items-center mb-5">
                                    <div class="symbol symbol-40px me-3">
                                        <div class="symbol-label bg-light-{{ $birthday->is_birthday_today ? 'success' : ($birthday->is_birthday_passed ? 'secondary' : 'warning') }}">
                                            <i class="ki-duotone ki-gift fs-2 text-{{ $birthday->is_birthday_today ? 'success' : ($birthday->is_birthday_passed ? 'secondary' : 'warning') }}">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                                <span class="path3"></span>
                                                <span class="path4"></span>
                                            </i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <span class="text-gray-800 fw-bold fs-6 d-block">
                                            {{ $birthday->nama_lengkap }}
                                            @if($birthday->is_birthday_today)
                                                <span class="badge badge-success ms-2">Hari Ini! 🎉</span>
                                            @elseif($birthday->is_birthday_passed)
                                                <span class="badge badge-secondary ms-2">Sudah Lewat</span>
                                            @endif
                                        </span>
                                        <span class="text-muted fw-semibold fs-7">
                                            {{ $birthday->tanggal_lahir_only->format('d M Y') }}
                                            ({{ $birthday->tanggal_lahir_only->age }} tahun)
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-5 text-muted">Tidak ada ulang tahun bulan ini</div>
                            @endforelse
                        </div>
                    </div>
                </div>
                
            </div>

          
            <!-- SECTION 6: Geozone & Leave Stats -->
            <div class="row g-5 g-xl-10 mb-5 mb-xl-10">
                <!-- Geozone Usage -->
                <div class="col-xl-8">
                    <div class="card card-flush h-xl-100">
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-dark">Penggunaan Lokasi Kerja</span>
                                <span class="text-muted mt-1 fw-semibold fs-7">5 lokasi dengan pengguna terbanyak</span>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @forelse($geozoneStats as $index => $geozone)
                                    <div class="col-md-6 col-lg-4 mb-7">
                                        <div class="d-flex align-items-center p-5 rounded bg-light-{{ ['primary', 'success', 'warning', 'danger', 'info'][$index % 5] }}">
                                            <div class="symbol symbol-50px me-4">
                                                <div class="symbol-label bg-{{ ['primary', 'success', 'warning', 'danger', 'info'][$index % 5] }}">
                                                    <i class="ki-duotone ki-geolocation fs-2x text-white">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <span class="text-gray-800 fw-bold fs-6 d-block">{{ $geozone->name }}</span>
                                                <span class="text-muted fw-semibold fs-7">{{ $geozone->users_count }} pengguna</span>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-center py-10 text-muted">Belum ada data lokasi</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Leave Statistics & Birthday -->
                <div class="col-xl-4">
                    <!-- Leave Stats -->
                    <div class="card card-flush mb-5">
                        <div class="card-header pt-5">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-dark">Statistik Cuti Bulan Ini</span>
                            </h3>
                        </div>
                        <div class="card-body pt-5">
                            <div class="d-flex align-items-center mb-5">
                                <div class="symbol symbol-40px me-3">
                                    <div class="symbol-label bg-light-primary">
                                        <i class="ki-duotone ki-calendar-tick fs-2 text-primary"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <span class="text-gray-800 fw-semibold fs-6">Cuti</span>
                                </div>
                                <span class="badge badge-light-primary fs-3">{{ $leaveStats['approved_cuti'] }}</span>
                            </div>
                            <div class="d-flex align-items-center mb-5">
                                <div class="symbol symbol-40px me-3">
                                    <div class="symbol-label bg-light-danger">
                                        <i class="ki-duotone ki-cross-circle fs-2 text-danger"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <span class="text-gray-800 fw-semibold fs-6">Sakit</span>
                                </div>
                                <span class="badge badge-light-danger fs-3">{{ $leaveStats['approved_sakit'] }}</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="symbol symbol-40px me-3">
                                    <div class="symbol-label bg-light-info">
                                        <i class="ki-duotone ki-home fs-2 text-info"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <span class="text-gray-800 fw-semibold fs-6">Work From Home</span>
                                </div>
                                <span class="badge badge-light-info fs-3">{{ $leaveStats['approved_wfh'] }}</span>
                            </div>
                        </div>
                    </div>

                    
                </div>
            </div>


        </div>
    </div>
</div>

@push('scripts')
<script>
// Initialize attendance trend chart
var initAttendanceTrendChart = function() {
    var element = document.getElementById("kt_charts_attendance_trend");
    
    if (!element) {
        return;
    }
    
    var attendanceData = @json($attendanceTrend);
    
    var options = {
        series: [{
            name: 'Kehadiran',
            data: attendanceData.map(item => item.count)
        }],
        chart: {
            fontFamily: 'inherit',
            type: 'area',
            height: 350,
            toolbar: {
                show: false
            }
        },
        plotOptions: {},
        legend: {
            show: false
        },
        dataLabels: {
            enabled: false
        },
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.4,
                opacityTo: 0.1,
                stops: [0, 90, 100]
            }
        },
        stroke: {
            curve: 'smooth',
            show: true,
            width: 3,
            colors: ['#5E72E4']
        },
        xaxis: {
            categories: attendanceData.map(item => item.date),
            axisBorder: {
                show: false,
            },
            axisTicks: {
                show: false
            },
            labels: {
                style: {
                    colors: '#8c9097',
                    fontSize: '13px'
                }
            }
        },
        yaxis: {
            labels: {
                style: {
                    colors: '#8c9097',
                    fontSize: '13px'
                },
                formatter: function (val) {
                    return Math.floor(val);
                }
            }
        },
        states: {
            normal: {
                filter: {
                    type: 'none',
                    value: 0
                }
            },
            hover: {
                filter: {
                    type: 'none',
                    value: 0
                }
            },
            active: {
                allowMultipleDataPointsSelection: false,
                filter: {
                    type: 'none',
                    value: 0
                }
            }
        },
        tooltip: {
            style: {
                fontSize: '12px'
            },
            y: {
                formatter: function (val) {
                    return val + ' orang'
                }
            }
        },
        colors: ['#5E72E4'],
        grid: {
            borderColor: '#e5e7eb',
            strokeDashArray: 4,
            yaxis: {
                lines: {
                    show: true
                }
            }
        },
        markers: {
            size: 5,
            colors: ['#5E72E4'],
            strokeColors: '#fff',
            strokeWidth: 3,
            hover: {
                size: 7
            }
        }
    };
    
    var chart = new ApexCharts(element, options);
    chart.render();
}

// Counter animation
var initCounters = function() {
    var elements = [].slice.call(document.querySelectorAll('[data-kt-countup="true"]'));
    elements.map(function (element) {
        var odometer = new KTCountUp(element, {
            duration: 2000
        });
        
        if (odometer) {
            odometer.start();
        }
    });
}

// Initialize on document ready
KTUtil.onDOMContentLoaded(function() {
    initAttendanceTrendChart();
    initCounters();
});

</script>
@endpush
@endsection


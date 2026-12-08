@extends('layouts.master')

@section('title', 'Dashboard')

@section('no-container')
@php
    $name = auth()->user()->name;
    $words = explode(' ', $name);
    $initials = '';

    if (isset($words[0])) {
        $initials .= strtoupper(substr($words[0], 0, 1));
    }
    if (isset($words[1])) {
        $initials .= strtoupper(substr($words[1], 0, 1));
    }

    // ✅ Tentukan gradient berdasarkan status
    $gradientClass = 'gradient-primary';
    if ($lastAttendance && !$lastAttendance->time_out) {
        $gradientClass = 'gradient-danger';
    }
@endphp

<style>
    .gradient-primary {
        background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #60a5fa 100%);
    }
    .gradient-danger {
        background: linear-gradient(135deg, #50064c 0%, #6c0386 50%, #350727 100%);
    }

    .swal-wide {
            width: 600px !important;
            max-width: 90% !important;
        }

        .swal2-popup.swal2-show {
            animation-duration: 0.5s;
        }

        /* Animasi confetti effect (opsional) */
        @keyframes confetti-fall {
            0% { transform: translateY(-100%) rotate(0deg); opacity: 1; }
            100% { transform: translateY(100vh) rotate(360deg); opacity: 0; }
        }
</style>

<div data-rt-live="user-header" class="p-5 mb-md-5 h-250px z-0 text-white rounded position-relative overflow-hidden {{ $gradientClass }}">
    <div class="card-body py-8">
       <div class="d-flex align-items-center">
            <div class="symbol symbol-60px me-5">
                <div class="symbol-label fs-2 fw-semibold text-success bg-light-success">
                    {{ $initials }}
                </div>
            </div>
            <div class="flex-grow-1">
                <a href="#" class="text-white text-hover-primary fs-4 fw-bold">
                    Halo!<br>
                    {{ auth()->user()->name }}
                </a>
                <span class="text-white opacity-75 fw-semibold d-block fs-7">
                    Selamat datang kembali
                </span>
            </div>
            <div class="d-flex flex-column align-items-end">
                <span class="text-white fs-7 fw-semibold">{{ date('d M Y') }}</span>
                <span class="text-white opacity-75 fs-8" data-time></span>

                {{-- ✅ Status Late --}}
                @if($lateStatus)
                    @if($lateStatus['status'] === 'late')
                        <span class="badge badge-danger mt-2 fs-8">
                            <i class="ki-duotone ki-cross-circle fs-7 me-1">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            {{ $lateStatus['text'] }} {{-- Sudah otomatis: "Terlambat 15 menit" atau "Terlambat 1 jam 15 menit" --}}
                        </span>
                    @elseif($lateStatus['status'] === 'early')
                        <span class="badge badge-success mt-2 fs-8">
                            <i class="ki-duotone ki-check-circle fs-7 me-1">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            {{ $lateStatus['text'] }} {{-- "Lebih Awal" --}}
                        </span>
                    @else
                        <span class="badge badge-success mt-2 fs-8">
                            <i class="ki-duotone ki-check-circle fs-7 me-1">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            {{ $lateStatus['text'] }} {{-- "Tepat Waktu" --}}
                        </span>
                    @endif
                @endif
            </div>
        </div>
        <div class="mt-2">
            <div class="d-inline-flex align-items-center bg-white bg-opacity-25 rounded px-3 py-2">
                @if($scheduleInfo['can_anytime'])
                    <span class="fs-8 fw-bold">
                        <i class="ki-duotone ki-time fs-6 me-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        Flexible Schedule
                    </span>
                @else
                    <div class="d-flex align-items-center">
                        <span class="text-white badge fs-8 fw-bold">
                            <i class="ki-duotone ki-calendar fs-6 me-1">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            {{ $scheduleInfo['schedule_name'] }}
                        </span>
                        @if($scheduleInfo['work_hours'])
                            <span class="text-white opacity-90 fs-8 fw-semibold">
                                |
                                {{ $scheduleInfo['work_hours'] }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection

@section('content')
<!--begin::Container-->
<div id="kt_app_content_container" class="z-1" style="margin-top: -100px" data-rt-live="user-content">
    
    {{-- ===== Popup Alert Cuti Minus (Permanen selama saldo < 0) ===== --}}
    @include('dashboard.dashboard-user.partials.popup-cuti-minus')
    {{-- ===== End Popup Alert Cuti Minus ===== --}}

     {{-- ===== Pengumuman ===== --}}
    @include('dashboard.dashboard-user.partials.announcement')
    {{-- ===== End Pengumuman ===== --}}
    
    <!--begin::Attendance Card-->
    <div class="card mb-7 shadow-lg">
        <div class="card-body p-6">
            <div class="d-flex align-items-center justify-content-between mb-5">
                <h3 class="card-title fs-6 fw-bold text-gray-800">Rekap Absensi {{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</h3>
                <span class="badge badge-light-primary fs-7">{{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</span>
            </div>

            <div class="overflow-auto overflow-md-visible">
                <div class="row g-4 flex-nowrap flex-md-wrap justify-content-center" style="min-width: max-content;">
                    {{-- Hadir --}}
                    <div class="col-auto col-md-2" style="min-width: 90px;">
                        <div class="text-center">
                            <div class="fs-2x fw-bold text-success mb-2">{{ $hadir }}</div>
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="h-8px mx-3 w-100 bg-light-success rounded">
                                    <div class="bg-success rounded h-8px"
                                        role="progressbar"
                                        style="width: {{ min(100, ($hadir / 20) * 100) }}%;"
                                        aria-valuenow="{{ $hadir }}"
                                        aria-valuemin="0"
                                        aria-valuemax="20"></div>
                                </div>
                            </div>
                            <div class="fs-7 text-muted fw-semibold mt-3">Hadir</div>
                        </div>
                    </div>

                    {{-- Sakit --}}
                    <div class="col-auto col-md-2" style="min-width: 90px;">
                        <div class="text-center">
                            <div class="fs-2x fw-bold text-warning mb-2">{{ $sakit }}</div>
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="h-8px mx-3 w-100 bg-light-warning rounded">
                                    <div class="bg-warning rounded h-8px"
                                        role="progressbar"
                                        style="width: {{ min(100, ($sakit / 10) * 100) }}%;"
                                        aria-valuenow="{{ $sakit }}"
                                        aria-valuemin="0"
                                        aria-valuemax="10"></div>
                                </div>
                            </div>
                            <div class="fs-7 text-muted fw-semibold mt-3">Sakit</div>
                        </div>
                    </div>

                    {{-- Cuti --}}
                    <div class="col-auto col-md-2" style="min-width: 90px;">
                        <div class="text-center">
                            <div class="fs-2x fw-bold text-primary mb-2">{{ $cuti }}</div>
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="h-8px mx-3 w-100 bg-light-primary rounded">
                                    <div class="bg-primary rounded h-8px"
                                        role="progressbar"
                                        style="width: {{ min(100, ($cuti / 12) * 100) }}%;"
                                        aria-valuenow="{{ $cuti }}"
                                        aria-valuemin="0"
                                        aria-valuemax="12"></div>
                                </div>
                            </div>
                            <div class="fs-7 text-muted fw-semibold mt-3">Cuti</div>
                        </div>
                    </div>

                    {{-- LATE --}}
                    <div class="col-auto col-md-2" style="min-width: 90px;">
                        <div class="text-center">
                            <div class="fs-2x fw-bold text-danger mb-2">{{ $totalLate }}</div>
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="h-8px mx-3 w-100 bg-light-danger rounded">
                                    <div class="bg-danger rounded h-8px"
                                        role="progressbar"
                                        style="width: {{ min(100, ($totalLate / 10) * 100) }}%;"
                                        aria-valuenow="{{ $totalLate }}"
                                        aria-valuemin="0"
                                        aria-valuemax="10"></div>
                                </div>
                            </div>
                            <div class="fs-7 text-muted fw-semibold mt-3">Late</div>
                        </div>
                    </div>

                    {{-- Lupa Checkout --}}
                    <div class="col-auto col-md-2" style="min-width: 90px;">
                        <div class="text-center">
                            <div class="fs-2x fw-bold text-danger mb-2">{{ $totalLupaCheckout }}</div>
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="h-8px mx-3 w-100 bg-light-danger rounded">
                                    <div class="bg-danger rounded h-8px"
                                        role="progressbar"
                                        style="width: {{ min(100, ($totalLupaCheckout / 10) * 100) }}%;"
                                        aria-valuenow="{{ $totalLupaCheckout }}"
                                        aria-valuemin="0"
                                        aria-valuemax="10"></div>
                                </div>
                            </div>
                            <div class="fs-7 text-muted fw-semibold mt-3 d-flex align-items-center justify-content-center gap-1">
                                <i class="ki-outline ki-cross-circle text-danger fs-5"></i>
                                <i class="ki-outline ki-check-circle text-success fs-5"></i>
                                Out
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sisa Cuti --}}
            @if($showFiturCuti)
            @php
                $fmtHari = fn($n) => rtrim(rtrim(number_format((float) $n, 1, '.', ''), '0'), '.');
                $cutiCards = $cutiCards ?? [];
            @endphp
            <div class="row g-4 mt-2">
                @foreach($cutiCards as $card)
                <div class="col-6">
                    <div class="card border border-dashed border-{{ $card['theme'] }}">
                        <div class="card-body text-center py-6">
                            <div class="fs-2x fw-bold text-{{ $card['theme'] }} mb-2">
                                {{ $fmtHari($card['value']) }}
                            </div>
                            <div class="fs-6 text-muted fw-semibold">{{ $card['title'] }}</div>
                            <div class="fs-7 text-muted mt-2">
                                <span class="badge badge-light-{{ $card['theme'] }}">{{ $card['badge'] }}</span>
                            </div>
                            @if(!empty($card['additional']) && $card['additional'] > 0)
                                <div class="mt-2" style="font-size: 11.5px; color: #475569; font-variant-numeric: tabular-nums;">
                                    Reguler {{ $fmtHari($card['jatah_berjalan'] ?? 0) }} hr
                                    <span style="color: #cbd5e1;" class="mx-1">&bull;</span>
                                    <span class="fw-semibold" style="color: #059669;">Additional +{{ $fmtHari($card['additional']) }} hr</span>
                                </div>
                            @endif
                            @if(!empty($card['is_minus']))
                                <div class="mt-2">
                                    <span class="badge badge-danger fs-8">
                                        Minus {{ $fmtHari(abs($card['value'])) }} hari
                                    </span>
                                </div>
                            @elseif(!empty($card['is_upcoming']))
                                <div class="fs-8 text-muted mt-2">
                                    Aktif mulai 1 Jan {{ now('Asia/Jakarta')->year + 1 }}
                                    @if(!empty($card['bonus_upcoming']) && $card['bonus_upcoming'] > 0)
                                        <span style="color: #059669; font-weight: 600;">(&plus;{{ $fmtHari($card['bonus_upcoming']) }} hr additional masuk ke periode sebelumnya)</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach

                {{-- Total Sisa Cuti --}}
                <div class="col-12">
                    <div class="d-flex align-items-center justify-content-between rounded-3 p-5"
                         style="background: {{ $totalSisaCuti < 0 ? '#fef2f2' : '#f8fafc' }}; border: 1px solid {{ $totalSisaCuti < 0 ? '#fecaca' : '#e2e8f0' }};">
                        <div class="d-flex flex-column">
                            <span style="font-size: 12px; color: #64748b; font-weight: 600;">Total Sisa Cuti</span>
                            <span class="fw-bold" style="font-size: 20px; color: {{ $totalSisaCuti < 0 ? '#dc2626' : '#0f172a' }}; font-variant-numeric: tabular-nums;">
                                {{ $fmtHari($totalSisaCuti) }} Hari
                            </span>
                            @if($totalSisaCuti < 0)
                                <span style="font-size: 12.5px; color: #991b1b; margin-top: 2px;">
                                    Kelebihan {{ $fmtHari(abs($totalSisaCuti)) }} hari akan diperhitungkan dalam penggajian oleh HR.
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
    <!--end::Attendance Card-->

    <!--begin::Menu Utama-->
    <div style="margin-top: 20px">
        <h2 class="fw-bold fs-4 text-gray-800 mb-4 text-center">Menu Utama</h2>
    </div>

    <div class="row g-4 mb-5 justify-content-md-center">
        <!--begin::Menu Item - History Hadir-->
        <div class="col-3 col-md-1">
            <a href="/attendancereport" class="text-center text-hover-primary text-decoration-none d-block">
                <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                    <div class="card-body d-flex justify-content-center align-items-center p-0">
                        <div class="symbol symbol-60px">
                            <div class="symbol-label bg-light-info">
                                <i class="ki-duotone ki-calendar-tick fs-3x fs-md-2x text-info">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                    <span class="path5"></span>
                                    <span class="path6"></span>
                                </i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="fs-8 fw-semibold text-gray-800">History Hadir</div>
            </a>
        </div>

        <!--begin::Menu Item - Profile-->
        <div class="col-3 col-md-1">
            <a href="/profile" class="text-center text-hover-primary text-decoration-none d-block">
                <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                    <div class="card-body d-flex justify-content-center align-items-center p-0">
                        <div class="symbol symbol-60px">
                            <div class="symbol-label bg-light-danger">
                                <i class="ki-duotone ki-profile-user fs-3x fs-md-2x text-danger">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                </i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="fs-8 fw-semibold text-gray-800">Profile</div>
            </a>
        </div>

        <!--begin::Menu Item - Pengajuan Sakit-->
        @php
            $user = Auth::user();
            $karyawanId = $user->karyawan_id;

            $pendingCountsakit = DB::table('pengajuan_sakits')
                ->where('status', 'pending')
                ->where('karyawan_id', $karyawanId)
                ->count();
        @endphp
        <div class="col-3 col-md-1">
            <a href="/manage-pengajuansakit" class="text-center text-hover-primary text-decoration-none d-block">
                <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                    <div class="card-body d-flex justify-content-center align-items-center p-0">
                        <div class="symbol symbol-60px">
                            <div class="symbol-label bg-light-warning">
                                <i class="ki-duotone ki-pulse fs-3x fs-md-2x text-warning">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </div>
                            @if($pendingCountsakit > 0)
                                <span class="position-absolute bottom-0 end-0 translate-middle badge rounded-pill bg-danger text-white"
                                    style="font-size: 10px; padding: 4px 6px;">
                                    {{ $pendingCountsakit }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="fs-8 fw-semibold text-gray-800">Pengajuan Sakit</div>
            </a>
        </div>


        <!--begin::Menu Item - Pengajuan Cuti-->
        @php
            $pendingCountcuti = DB::table('pengajuan_cutis')
                ->where('status', 'pending')
                ->where('karyawan_id', $karyawanId)
                ->count();
        @endphp
        @if($showFiturCuti)
        <div class="col-3 col-md-1">
            <a href="/manage-pengajuancuti" class="text-center text-hover-primary text-decoration-none d-block">
                <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                    <div class="card-body d-flex justify-content-center align-items-center p-0">
                        <div class="symbol symbol-60px">
                            <div class="symbol-label bg-light-success">
                                <i class="ki-duotone ki-chart-simple-3 fs-3x fs-md-2x text-success">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                </i>
                            </div>
                            @if($pendingCountcuti > 0)
                                <span class="position-absolute bottom-0 end-0 translate-middle badge rounded-pill bg-danger text-white"
                                    style="font-size: 10px; padding: 4px 6px;">
                                    {{ $pendingCountcuti }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="fs-8 fw-semibold text-gray-800">Pengajuan Cuti</div>
            </a>
        </div>
        @endif

        <!--begin::Menu Item - Pengajuan IPC-->
        @php
            $user = Auth::user();
            $karyawanId = $user->karyawan_id;

            $pendingCountIPC = DB::table('izin_pulang_cepats')
                ->where('status', 'pending')
                ->where('karyawan_id', $karyawanId)
                ->count();
        @endphp
        <div class="col-3 col-md-1">
            <a href="/manage-izinpulcep" class="text-center text-hover-primary text-decoration-none d-block">
                <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                    <div class="card-body d-flex justify-content-center align-items-center p-0">
                        <div class="symbol symbol-60px">
                            <div class="symbol-label bg-light-info">
                                <i class="ki-duotone ki-home-2 fs-3x fs-md-2x text-success">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </div>
                            @if($pendingCountIPC > 0)
                                <span class="position-absolute bottom-0 end-0 translate-middle badge rounded-pill bg-danger text-white"
                                    style="font-size: 10px; padding: 4px 6px;">
                                    {{ $pendingCountIPC }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="fs-8 fw-semibold text-gray-800">Pengajuan Izin Pulang Cepat</div>
            </a>
        </div>

        {{-- Checkout Izin Pulang Cepat --}}
        @php
            $hasActiveIzinPulangCepat = false;

            if (Auth::check() && Auth::user()->karyawan_id) {
                $hasActiveIzinPulangCepat = DB::table('izin_pulang_cepats')
                    ->where('karyawan_id', Auth::user()->karyawan_id)
                    ->where('status', 'approved')
                    ->whereDate('date', date('Y-m-d'))
                    ->exists();
            }
        @endphp

        @if($hasActiveIzinPulangCepat)
            <div class="col-3 col-md-1">
                <a href="{{ route('absenizinpulcep.create') }}" class="text-center text-hover-primary text-decoration-none d-block">
                    <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                        <div class="card-body d-flex justify-content-center align-items-center p-0">
                            <div class="symbol symbol-60px">
                                <div class="symbol-label bg-light-danger">
                                    <i class="ki-duotone ki-entrance-right fs-3x fs-md-2x text-danger">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="fs-8 fw-semibold text-gray-800">Checkout Izin Pulang Cepat</div>
                    <span class="badge badge-success badge-sm mt-1">Aktif</span>
                </a>
            </div>
        @endif

        <!--begin::Menu Item - Pengajuan Outside Zone-->
        @php
            $pendingCountoutSide = DB::table('outside_zones')
                ->where('status', 'pending')
                ->where('karyawan_id', $karyawanId)
                ->count();
        @endphp
        <div class="col-3 col-md-1">
            <a href="/manage-outsidezones" class="text-center text-hover-primary text-decoration-none d-block">
                <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                    <div class="card-body d-flex justify-content-center align-items-center p-0">
                        <div class="symbol symbol-60px">
                            <div class="symbol-label bg-light-danger">
                                <i class="ki-duotone ki-geolocation-home fs-3x fs-md-2x text-info">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </div>
                            @if($pendingCountoutSide > 0)
                                <span class="position-absolute bottom-0 end-0 translate-middle badge rounded-pill bg-danger text-white"
                                    style="font-size: 10px; padding: 4px 6px;">
                                    {{ $pendingCountoutSide }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="fs-8 fw-semibold text-gray-800">Pengajuan Lokasi Luar Kantor</div>
            </a>
        </div>

        {{-- Dashboard Atasan --}}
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
                }
            }

            // Double check dengan relasi bawahan
            if (auth()->user() && auth()->user()->karyawan_id) {
                $karyawan = \App\Models\Karyawan::find(auth()->user()->karyawan_id);
                if ($karyawan && $karyawan->bawahan()->count() > 0) {
                    $isAtasan = true;
                }
            }


        @endphp
        @if($isAtasan)
        <div class="col-3 col-md-1">
            <a href="/dashboard/atasan" class="text-center text-hover-primary text-decoration-none d-block">
                <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                    <div class="card-body d-flex justify-content-center align-items-center p-0">
                        <div class="symbol symbol-60px">
                            <div class="symbol-label bg-light-primary">
                                <i class="ki-duotone ki-element-11 fs-3x fs-md-2x text-primary">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                </i>
                            </div>
                            @if($pendingCountAtasan > 0)
                                <span class="position-absolute bottom-0 end-0 translate-middle badge rounded-pill bg-danger text-white"
                                    style="font-size: 10px; padding: 4px 6px;">
                                    {{ $pendingCountAtasan }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="fs-8 fw-semibold text-gray-800">Dashboard Approval</div>
            </a>
        </div>
        @endif

        {{-- Reimbursement Approval (HANYA untuk karyawan_id = 6) --}}
        @php
            $user = Auth::user();
            $pendingReimbursementCount = 0;

            // ✅ HANYA tampilkan untuk karyawan_id = 6
            if ($user && (int) $user->karyawan_id === 6) {
                try {
                    $reimbursementApi = app(\App\Services\ReimbursementApiService::class);
                    $pendingReimbursementCount = $reimbursementApi->getPendingCount(true);
                } catch (\Exception $e) {
                    \Log::warning('Failed to get reimbursement pending count: ' . $e->getMessage());
                }
            }
        @endphp

        @if($user && (int) $user->karyawan_id === 6)
            <div class="col-3 col-md-1">
                <a href="{{ route('reimbursement-approval.index') }}" class="text-center text-hover-primary text-decoration-none d-block">
                    <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                        <div class="card-body d-flex justify-content-center align-items-center p-0">
                            <div class="symbol symbol-60px">
                                <div class="symbol-label bg-light-success">
                                    <i class="ki-duotone ki-wallet fs-3x fs-md-2x text-success">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                        <span class="path4"></span>
                                    </i>
                                </div>
                                @if($pendingReimbursementCount > 0)
                                    <span class="position-absolute bottom-0 end-0 translate-middle badge rounded-pill bg-danger text-white"
                                        style="font-size: 10px; padding: 4px 6px;">
                                        {{ $pendingReimbursementCount }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="fs-8 fw-semibold text-gray-800">Reimbursement Approval</div>
                </a>
            </div>
        @endif


        {{-- Pengajuan WFH --}}
        @if(auth()->user()->hasWfhHistory())
            <div class="col-3 col-md-1">
                <a href="/manage-pengajuanwfh" class="text-center text-hover-primary text-decoration-none d-block position-relative">
                    <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                        <div class="card-body d-flex justify-content-center align-items-center p-0">
                            <div class="symbol symbol-60px">
                                <div class="symbol-label bg-light-info">
                                    <i class="ki-duotone ki-home-2 fs-3x fs-md-2x text-info">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="fs-8 fw-semibold text-gray-800">History WFH</div>
                </a>
            </div>
        @endif

        @if(auth()->user()->role === 'admin' || auth()->user()->hasWFHScheduleToday())
            <div class="col-3 col-md-1">
                <a href="/createwfh" class="text-center text-hover-primary text-decoration-none d-block position-relative">
                    <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                        <div class="card-body d-flex justify-content-center align-items-center p-0">
                            <div class="symbol symbol-60px">
                                <div class="symbol-label bg-light-info">
                                    <i class="ki-duotone ki-home-2 fs-3x fs-md-2x text-info">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="fs-8 fw-semibold text-gray-800">Absen WFH</div>
                    @if(auth()->user()->role === 'user' && auth()->user()->hasWFHScheduleToday())
                        <span class="badge badge-success badge-sm mt-1">Aktif</span>
                    @endif
                </a>
            </div>
        @endif

       {{-- Attendance Anywhere --}}
        @php
            $today = date('Y-m-d');
            $karyawanId = Auth::user()->karyawan_id;

            $logToday = DB::table('v_daily_attendance_log')
                ->where('karyawan_id', $karyawanId)
                ->where('tanggal', $today)
                ->first();

            // ✅ UBAH: Langsung query tanpa tergantung logToday
            $isHalfDayCuti = DB::table('pengajuan_cutis as pc')
                ->join('cutis as c', 'pc.cuti_id', '=', 'c.id')
                ->where('pc.karyawan_id', $karyawanId)
                ->where('pc.status', 'approved')
                ->where('c.is_half_day', 1)
                ->where('pc.start_date', '<=', $today)
                ->where('pc.end_date', '>=', $today)
                ->exists();

            $showAttendanceMenu = !$logToday || $logToday->tipe_log === 'attendance' || $isHalfDayCuti;
        @endphp

        @if($showAttendanceMenu ?? true)
            @if(auth()->user()->role === 'admin' || auth()->user()->hasOutsideZonecheduleToday())
                <div class="col-3 col-md-1">
                    <a href="/attendance-anywhere" class="text-center text-hover-primary text-decoration-none d-block position-relative">
                        <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                            <div class="card-body d-flex justify-content-center align-items-center p-0">
                                <div class="symbol symbol-60px">
                                    <div class="symbol-label bg-light-primary">
                                        <i class="ki-duotone ki-geolocation fs-3x fs-md-2x text-primary">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="fs-8 fw-semibold text-gray-800">Attendance Anywhere</div>
                        @if($isHalfDayCuti)
                            <span class="badge badge-warning badge-sm mt-1">Half Day</span>
                        @elseif(auth()->user()->role === 'user' && auth()->user()->hasOutsideZonecheduleToday())
                            <span class="badge badge-success badge-sm mt-1">Aktif</span>
                        @endif
                    </a>
                </div>
            @endif
        @endif

        {{-- Checkout Cuti Setengah Hari --}}
        @if($isHalfDayCuti)
            <div class="col-3 col-md-1">
                <a href="/absensicutisetengahhari/create" class="text-center text-hover-primary text-decoration-none d-block">
                    <div class="card card-flush bg-transparent border-0 shadow-none h-75px hoverable mb-2">
                        <div class="card-body d-flex justify-content-center align-items-center p-0">
                            <div class="symbol symbol-60px">
                                <div class="symbol-label bg-light-warning">
                                    <i class="ki-duotone ki-entrance-right fs-3x fs-md-2x text-warning">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="fs-8 fw-semibold text-gray-800">Checkout Cuti 1/2 Hari</div>
                </a>
            </div>
        @endif
    <!--begin::Toggle Button-->
    <div class="text-center mb-5">
        <button type="button" class="btn btn-light-primary btn-sm" id="toggleActivityBtn" data-rt-keep>
            <i class="ki-duotone ki-eye fs-5 me-2">
                <span class="path1"></span>
                <span class="path2"></span>
                <span class="path3"></span>
            </i>
            Lihat Aktivitas 7 Hari Terakhir
        </button>
    </div>


    <!--end::Toggle Button-->
    <div class="card" id="activityCard" data-rt-keep-style style="display: none;">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold fs-6 text-gray-800">Aktivitas 7 Hari Terakhir</h3>
            </div>
        </div>
        <div class="card-body pt-0">
            @if($dailyLogs->isEmpty())
                <div class="text-center py-10">
                    <i class="ki-duotone ki-information fs-3x text-gray-400 mb-4">
                        <span class="path1"></span>
                        <span class="path2"></span>
                        <span class="path3"></span>
                    </i>
                    <h3 class="fs-5 fw-semibold text-gray-600 mb-2">Belum Ada Aktivitas</h3>
                    <p class="text-muted fs-7">Data aktivitas 7 hari terakhir akan muncul di sini</p>
                </div>
            @else
                <div class="timeline-label">
                    @foreach($dailyLogs as $log)
                        @php
                            $tanggal = \Carbon\Carbon::parse($log->tanggal);
                            $isToday = $tanggal->isToday();
                            $isYesterday = $tanggal->isYesterday();

                            $badgeClass = 'badge-light-secondary';
                            $iconClass = 'text-secondary';
                            $iconName = 'abstract-8';

                            if ($log->tipe_log == 'attendance' && str_contains(strtolower($log->status_kehadiran), 'hadir')) {
                                $badgeClass = 'badge-light-success';
                                $iconClass = 'text-success';
                                $iconName = 'verify';
                            } elseif ($log->tipe_log == 'cuti') {
                                $badgeClass = 'badge-light-warning';
                                $iconClass = 'text-warning';
                                $iconName = 'calendar';
                            } elseif (str_contains(strtolower($log->status_kehadiran), 'sakit')) {
                                $badgeClass = 'badge-light-danger';
                                $iconClass = 'text-danger';
                                $iconName = 'cross';
                            } elseif ($log->tipe_log == 'wfh') {
                                $badgeClass = 'badge-light-info';
                                $iconClass = 'text-info';
                                $iconName = 'home';
                            } elseif (str_contains(strtolower($log->status_kehadiran), 'alpha')) {
                                $badgeClass = 'badge-light-dark';
                                $iconClass = 'text-dark';
                                $iconName = 'information';
                            }
                        @endphp

                        <div class="timeline-item">
                            <div class="timeline-label fw-bold text-gray-800 fs-6 text-end" style="min-width: 150px;">
                                <div class="text-gray-800 fw-bold fs-7 mb-1 me-4">
                                    {{ $tanggal->format('d M Y') }}
                                </div>
                                <div class="text-gray-600 fs-8">
                                    @if($isToday)
                                        <span class="badge badge-light-primary badge-sm">Hari Ini</span>
                                    @elseif($isYesterday)
                                        <span class="badge badge-light-info badge-sm">Kemarin</span>
                                    @else
                                        {{ $tanggal->translatedFormat('l') }}
                                    @endif
                                </div>
                            </div>

                            <div class="timeline-badge">
                                <i class="ki-duotone ki-{{ $iconName }} {{ $iconClass }} fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    @if($iconName == 'verify' || $iconName == 'information')
                                        <span class="path3"></span>
                                    @endif
                                </i>
                            </div>

                            <div class="timeline-content d-flex flex-column ps-3">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="fw-bold text-gray-800 fs-6 me-2">{{ $log->status_kehadiran }}</span>
                                    <span class="badge {{ $badgeClass }} fs-8">{{ ucfirst($log->tipe_log) }}</span>
                                </div>

                                @if($log->keterangan)
                                    <span class="text-muted fs-7 mb-2">
                                        <i class="ki-duotone ki-message-text-2 fs-6 me-1">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                            <span class="path3"></span>
                                        </i>
                                        {{ Str::limit($log->keterangan, 80) }}
                                    </span>
                                @endif

                                @if($log->tipe_log == 'attendance' && $log->waktu_masuk)
                                    <div class="d-flex gap-4 text-muted fs-8">
                                        <span>
                                            <i class="ki-duotone ki-entrance-right fs-6 text-success me-1">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                            Masuk: {{ \Carbon\Carbon::parse($log->waktu_masuk)->format('H:i') }}
                                        </span>
                                        @if($log->waktu_keluar)
                                            <span>
                                                <i class="ki-duotone ki-entrance-left fs-6 text-danger me-1">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                Keluar: {{ \Carbon\Carbon::parse($log->waktu_keluar)->format('H:i') }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="separator separator-dashed my-5"></div>
                <div class="text-center">
                    <a href="{{ route('manage-dailylog.index', ['karyawan_id' => Auth::user()->karyawan_id]) }}"
                    class="btn btn-sm btn-light-primary">
                        Lihat Riwayat Lengkap
                        <i class="ki-duotone ki-arrow-right fs-5 ms-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function updateClock() {
    const now = new Date();
    let timeString = now.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        timeZone: 'Asia/Jakarta'
    });

    timeString = timeString.replaceAll('.', ':');

    const timeElements = document.querySelectorAll('[data-time]');
    timeElements.forEach(element => {
        element.style.transition = 'opacity 0.3s ease';
        element.style.opacity = '0.5';

        setTimeout(() => {
            element.textContent = timeString + ' WIB';
            element.style.opacity = '1';
        }, 150);
    });
}

updateClock();
setInterval(updateClock, 1000);

// Toggle Activity Card
document.getElementById('toggleActivityBtn').addEventListener('click', function() {
    const card = document.getElementById('activityCard');
    const btn = this;
    const icon = btn.querySelector('i');

    if (card.style.display === 'none') {
        card.style.display = 'block';
        btn.innerHTML = '<i class="ki-duotone ki-eye-slash fs-5 me-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i>Sembunyikan Aktivitas';

        // Smooth scroll ke card
        setTimeout(() => {
            card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 100);
    } else {
        card.style.display = 'none';
        btn.innerHTML = '<i class="ki-duotone ki-eye fs-5 me-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>Lihat Aktivitas 7 Hari Terakhir';
    }
});

// ✅ Birthday Popup - Hanya muncul 1x per hari
@if($isBirthday && $birthdayMessage)
    // Cek localStorage apakah sudah ditampilkan hari ini
    const today = '{{ date("Y-m-d") }}';
    const birthdayShownKey = 'birthday_popup_shown_' + today;

    if (!localStorage.getItem(birthdayShownKey)) {
        // Delay 1 detik supaya halaman load dulu
        setTimeout(function() {
            Swal.fire({
                title: '🎉 Selamat Ulang Tahun! 🎉',
                html: `
                    <div class="text-center">
                        <div class="mb-4">
                            <i class="ki-duotone ki-cup fs-5x text-warning mb-3">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </div>
                        <h2 class="fs-2 fw-bold text-gray-900 mb-3">{{ $birthdayMessage['name'] }}</h2>
                        <p class="fs-4 text-gray-700 mb-2">Selamat ulang tahun yang ke-{{ $birthdayMessage['age'] }}! 🎂</p>
                        <p class="fs-6 text-muted">Semoga panjang umur, sehat selalu, dan sukses dalam segala hal! 🎈</p>
                        <div class="separator separator-dashed my-5"></div>
                        <p class="fs-7 text-gray-600 fst-italic">"Hari ini adalah hari istimewa, karena kamu lahir ke dunia!"</p>
                    </div>
                `,
                icon: 'success',
                iconColor: '#FFC700',
                confirmButtonText: 'Tutup',
                buttonsStyling: false,
                customClass: {
                    confirmButton: "btn btn-primary",
                    popup: 'swal-wide' // Custom class untuk popup lebih lebar
                },
                showClass: {
                    popup: 'animate__animated animate__bounceIn'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOut'
                }
            });

            // Set flag bahwa popup sudah ditampilkan hari ini
            localStorage.setItem(birthdayShownKey, 'true');
        }, 1000);
    }
@endif
</script>
@endpush

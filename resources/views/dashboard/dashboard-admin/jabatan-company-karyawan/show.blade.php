@extends('layouts.master')

@section('title', 'Detail Jabatan & Perusahaan Karyawan')

@section('content')
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-xxl d-flex flex-stack">
            <!--begin::Page title-->
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    Detail Karyawan
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('manage-jabatanperusahaankaryawan.index') }}" class="text-muted text-hover-primary">Data Karyawan</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Detail</li>
                </ul>
            </div>
            <!--end::Page title-->
            
            <!--begin::Actions-->
            <div class="d-flex align-items-center gap-2 gap-lg-3">
                <a href="{{ route('manage-jabatanperusahaankaryawan.index') }}" class="btn btn-sm btn-light-primary">
                    <i class="ki-duotone ki-arrow-left fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Kembali
                </a>
            </div>
            <!--end::Actions-->
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">
            <div class="row g-5 g-xl-10">
                <!--begin::Col - Data Pribadi-->
                <div class="col-xl-6">
                    <!--begin::Card-->
                    <div class="card card-flush h-lg-100">
                        <!--begin::Card header-->
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-gray-800">Data Pribadi</span>
                                <span class="text-gray-500 mt-1 fw-semibold fs-6">Informasi karyawan</span>
                            </h3>
                        </div>
                        <!--end::Card header-->

                        <!--begin::Card body-->
                        <div class="card-body pt-6">
                            <!--begin::Item-->
                            <div class="d-flex flex-stack mb-5">
                                <div class="fw-semibold text-gray-600 fs-6 me-2">NIK:</div>
                                <div class="d-flex align-items-center">
                                    <span class="badge badge-light-primary fs-7 fw-bold">{{ $karyawan->nik }}</span>
                                </div>
                            </div>
                            <!--end::Item-->

                            <!--begin::Separator-->
                            <div class="separator separator-dashed my-4"></div>
                            <!--end::Separator-->

                            <!--begin::Item-->
                            <div class="d-flex flex-stack mb-5">
                                <div class="fw-semibold text-gray-600 fs-6 me-2">Nama Lengkap:</div>
                                <div class="d-flex align-items-center">
                                    <span class="fw-bold text-gray-800 fs-6">{{ $karyawan->nama_lengkap }}</span>
                                </div>
                            </div>
                            <!--end::Item-->

                            <!--begin::Separator-->
                            <div class="separator separator-dashed my-4"></div>
                            <!--end::Separator-->

                            <!--begin::Item-->
                            <div class="d-flex flex-stack mb-5">
                                <div class="fw-semibold text-gray-600 fs-6 me-2">Email:</div>
                                <div class="d-flex align-items-center">
                                    <span class="fw-bold text-gray-800 fs-6">{{ $karyawan->email_pribadi ?? '-' }}</span>
                                </div>
                            </div>
                            <!--end::Item-->

                            <!--begin::Separator-->
                            <div class="separator separator-dashed my-4"></div>
                            <!--end::Separator-->

                            <!--begin::Item-->
                            <div class="d-flex flex-stack">
                                <div class="fw-semibold text-gray-600 fs-6 me-2">Tanggal Bergabung:</div>
                                <div class="d-flex align-items-center">
                                    <span class="fw-bold text-gray-800 fs-6">
                                        @if($karyawan->join_date)
                                            {{ \Carbon\Carbon::parse($karyawan->join_date)->format('d F Y') }}
                                        @else
                                            -
                                        @endif
                                    </span>
                                </div>
                            </div>
                            <!--end::Item-->
                        </div>
                        <!--end::Card body-->
                    </div>
                    <!--end::Card-->
                </div>
                <!--end::Col-->

                <!--begin::Col - Posisi Terbaru-->
                <div class="col-xl-6">
                    <!--begin::Card-->
                    <div class="card card-flush h-lg-100">
                        <!--begin::Card header-->
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-gray-800">Posisi Terbaru</span>
                                <span class="text-gray-500 mt-1 fw-semibold fs-6">Jabatan & Perusahaan saat ini</span>
                            </h3>
                        </div>
                        <!--end::Card header-->

                        <!--begin::Card body-->
                        <div class="card-body pt-6">
                            <!--begin::Item Jabatan-->
                            <div class="mb-7">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="ki-duotone ki-briefcase fs-1 text-primary me-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold text-gray-600 fs-7">Jabatan</div>
                                        @if($karyawan->nama_jabatan_terbaru)
                                            <div class="fw-bold text-gray-800 fs-4">{{ $karyawan->nama_jabatan_terbaru }}</div>
                                            <div class="text-gray-500 fs-7 mt-1">
                                                <i class="ki-duotone ki-calendar fs-6 me-1">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                Mutasi: 
                                                @if($karyawan->tgl_mutasi_jabatan_terakhir)
                                                    {{ \Carbon\Carbon::parse($karyawan->tgl_mutasi_jabatan_terakhir)->format('d F Y') }}
                                                @else
                                                    -
                                                @endif
                                            </div>
                                            @if($karyawan->jenis_mutasi_jabatan_terakhir)
                                                <span class="badge badge-light-info mt-2">{{ $karyawan->jenis_mutasi_jabatan_terakhir }}</span>
                                            @endif
                                        @else
                                            <div class="fw-bold text-warning fs-5">Belum Ada Jabatan</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <!--end::Item Jabatan-->

                            <!--begin::Separator-->
                            <div class="separator separator-dashed my-5"></div>
                            <!--end::Separator-->

                            <!--begin::Item Perusahaan-->
                            <div class="mb-0">
                                <div class="d-flex align-items-center">
                                    <i class="ki-duotone ki-abstract-26 fs-1 text-success me-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold text-gray-600 fs-7">Perusahaan</div>
                                        @if($karyawan->company_name_terbaru)
                                            <div class="fw-bold text-gray-800 fs-4">{{ $karyawan->company_name_terbaru }}</div>
                                            <div class="text-gray-500 fs-7 mt-1">
                                                <i class="ki-duotone ki-calendar fs-6 me-1">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                Mutasi: 
                                                @if($karyawan->tgl_mutasi_perusahaan_terakhir)
                                                    {{ \Carbon\Carbon::parse($karyawan->tgl_mutasi_perusahaan_terakhir)->format('d F Y') }}
                                                @else
                                                    -
                                                @endif
                                            </div>
                                            @if($karyawan->jenis_mutasi_perusahaan_terakhir)
                                                <span class="badge badge-light-success mt-2">{{ $karyawan->jenis_mutasi_perusahaan_terakhir }}</span>
                                            @endif
                                        @else
                                            <div class="fw-bold text-warning fs-5">Belum Ada Perusahaan</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <!--end::Item Perusahaan-->
                        </div>
                        <!--end::Card body-->
                    </div>
                    <!--end::Card-->
                </div>
                <!--end::Col-->
            </div>

            <!--begin::Row - History Mutasi-->
            <div class="row g-5 g-xl-10 mt-5">
                <!--begin::Col - History Jabatan-->
                <div class="col-xl-6">
                    <!--begin::Card-->
                    <div class="card card-flush">
                        <!--begin::Card header-->
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-gray-800">History Mutasi Jabatan</span>
                                <span class="text-gray-500 mt-1 fw-semibold fs-6">Riwayat perubahan jabatan</span>
                            </h3>
                        </div>
                        <!--end::Card header-->

                        <!--begin::Card body-->
                        <div class="card-body pt-6">
                            @if($historyJabatan->count() > 0)
                                <!--begin::Timeline-->
                                <div class="timeline-label">
                                    @foreach($historyJabatan as $index => $history)
                                        <!--begin::Item-->
                                        <div class="timeline-item">
                                            <!--begin::Label-->
                                            <div class="timeline-label fw-bold text-gray-800 fs-7">
                                                {{ \Carbon\Carbon::parse($history->tgl_mutasi)->format('d M Y') }}
                                            </div>
                                            <!--end::Label-->

                                            <!--begin::Badge-->
                                            <div class="timeline-badge">
                                                <i class="fa fa-genderless text-{{ $index === 0 ? 'success' : 'primary' }} fs-1"></i>
                                            </div>
                                            <!--end::Badge-->

                                            <!--begin::Content-->
                                            <div class="timeline-content d-flex">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge badge-light-info me-2">{{ $history->jenis_mutasi }}</span>
                                                        @if($index === 0)
                                                            <span class="badge badge-success">Terbaru</span>
                                                        @endif
                                                    </div>
                                                    
                                                    @if($history->nama_jabatan_lama)
                                                        <div class="text-gray-600 fs-7 mb-1">
                                                            Dari: <span class="fw-semibold text-gray-800">{{ $history->nama_jabatan_lama }}</span>
                                                            <span class="text-gray-500">({{ $history->kode_jabatan_lama }})</span>
                                                        </div>
                                                    @endif
                                                    
                                                    <div class="text-gray-800 fw-bold fs-6">
                                                        Ke: {{ $history->nama_jabatan_baru }}
                                                        <span class="text-gray-500 fs-7">({{ $history->kode_jabatan_baru }})</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <!--end::Content-->
                                        </div>
                                        <!--end::Item-->
                                    @endforeach
                                </div>
                                <!--end::Timeline-->
                            @else
                                <div class="text-center py-10">
                                    <i class="ki-duotone ki-information-5 fs-5x text-gray-400 mb-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                    </i>
                                    <div class="text-gray-600 fw-semibold fs-6">Belum ada history mutasi jabatan</div>
                                </div>
                            @endif
                        </div>
                        <!--end::Card body-->
                    </div>
                    <!--end::Card-->
                </div>
                <!--end::Col-->

                <!--begin::Col - History Perusahaan-->
                <div class="col-xl-6">
                    <!--begin::Card-->
                    <div class="card card-flush">
                        <!--begin::Card header-->
                        <div class="card-header pt-7">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-gray-800">History Mutasi Perusahaan</span>
                                <span class="text-gray-500 mt-1 fw-semibold fs-6">Riwayat perubahan perusahaan</span>
                            </h3>
                        </div>
                        <!--end::Card header-->

                        <!--begin::Card body-->
                        <div class="card-body pt-6">
                            @if($historyPerusahaan->count() > 0)
                                <!--begin::Timeline-->
                                <div class="timeline-label">
                                    @foreach($historyPerusahaan as $index => $history)
                                        <!--begin::Item-->
                                        <div class="timeline-item">
                                            <!--begin::Label-->
                                            <div class="timeline-label fw-bold text-gray-800 fs-7">
                                                {{ \Carbon\Carbon::parse($history->tgl_mutasi)->format('d M Y') }}
                                            </div>
                                            <!--end::Label-->

                                            <!--begin::Badge-->
                                            <div class="timeline-badge">
                                                <i class="fa fa-genderless text-{{ $index === 0 ? 'success' : 'primary' }} fs-1"></i>
                                            </div>
                                            <!--end::Badge-->

                                            <!--begin::Content-->
                                            <div class="timeline-content d-flex">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge badge-light-info me-2">{{ $history->jenis_mutasi }}</span>
                                                        @if($index === 0)
                                                            <span class="badge badge-success">Terbaru</span>
                                                        @endif
                                                    </div>
                                                    
                                                    @if($history->company_name_lama)
                                                        <div class="text-gray-600 fs-7 mb-1">
                                                            Dari: <span class="fw-semibold text-gray-800">{{ $history->company_name_lama }}</span>
                                                            <span class="text-gray-500">({{ $history->company_code_lama }})</span>
                                                        </div>
                                                    @endif
                                                    
                                                    <div class="text-gray-800 fw-bold fs-6">
                                                        Ke: {{ $history->company_name_baru }}
                                                        <span class="text-gray-500 fs-7">({{ $history->company_code_baru }})</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <!--end::Content-->
                                        </div>
                                        <!--end::Item-->
                                    @endforeach
                                </div>
                                <!--end::Timeline-->
                            @else
                                <div class="text-center py-10">
                                    <i class="ki-duotone ki-information-5 fs-5x text-gray-400 mb-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                    </i>
                                    <div class="text-gray-600 fw-semibold fs-6">Belum ada history mutasi perusahaan</div>
                                </div>
                            @endif
                        </div>
                        <!--end::Card body-->
                    </div>
                    <!--end::Card-->
                </div>
                <!--end::Col-->
            </div>
            <!--end::Row-->
        </div>
    </div>
    <!--end::Content-->
</div>
<!--end::Content wrapper-->
@endsection
@extends('layouts.master')

@section('title', 'Profile Saya')

@section('content')
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0">Profile Saya</h1>
                
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.user') }}" class="text-muted text-hover-primary">Dashboard</a>
                    </li>
                    
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-400 w-5px h-2px"></span>
                    </li>
                    
                    <li class="breadcrumb-item text-muted">Profile</li>
                    
                </ul>
            </div>
        </div>
    </div>
    <!--end::Toolbar-->
    
    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="">
            
            @if(session('success'))
                <div class="alert alert-success d-flex align-items-center p-5 mb-10">
                    <i class="ki-duotone ki-shield-tick fs-2hx text-success me-4">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    <div class="d-flex flex-column">
                        <h4 class="mb-1 text-success">Berhasil!</h4>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif
            
            <!--begin::Layout-->
            <div class="d-flex flex-column flex-lg-row">
                <!--begin::Sidebar-->
                
                <!--end::Sidebar-->
                
                <!--begin::Content-->
                <div class="flex-lg-row-fluid ">
                    <!--begin:::Tabs-->
                    <div class="d-flex overflow-auto w-100"> 
                        <ul class="nav nav-custom nav-tabs nav-line-tabs nav-line-tabs-2x border-0 fs-4 fw-semibold mb-8 flex-nowrap">
                            <li class="nav-item">
                                <a class="nav-link text-active-primary pb-4 active" data-bs-toggle="tab" href="#kt_user_view_overview_tab">Data Karyawan</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-active-primary pb-4" data-bs-toggle="tab" href="#kt_user_view_settings_tab">Edit Profile</a>
                            </li>
                        </ul>
                    </div>
                    <!--end:::Tabs-->
                    
                    <!--begin:::Tab content-->
                    <div class="tab-content" id="myTabContent">
                        <!--begin:::Tab pane-->
                        <div class="tab-pane fade show active" id="kt_user_view_overview_tab" role="tabpanel">
                            <!--begin::Card-->
                            {{-- profile karyawan yang dari tabel karyawans --}}
                            @if($user->karyawan)
                                <div class="card mb-5 mb-xl-10">
                                    <div class="card-header">
                                        <div class="card-title">
                                            <h2>Informasi Karyawan</h2>
                                        </div>
                                    </div>
                                    <div class="card-body p-9">
                                        <div class="row">
                                            {{-- Kolom Kiri --}}
                                            <div class="col-lg-6">
                                                {{-- Data Identitas --}}
                                                <div class="mb-10">
                                                    <h3 class="fw-bold text-dark mb-5">Data Identitas</h3>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">NIK</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->nik }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Nama Lengkap</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->nama_lengkap }}</span>
                                                        </div>
                                                    </div>

                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Join Date</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->join_date }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">No. KTP</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->no_ktp }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Tempat, Tanggal Lahir</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->tempat_tanggal_lahir ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Agama</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->agama ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Golongan Darah</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->gol_darah ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Kewarganegaraan</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->kewarganegaraan }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Status Pernikahan</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ ucfirst($user->karyawan->status_pernikahan) }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Hobby</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->hobby ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Informasi Kontak --}}
                                                <div class="mb-10">
                                                    <h3 class="fw-bold text-dark mb-5">Informasi Kontak</h3>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Email Pribadi</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->email_pribadi ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">No. Telepon</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->telp_pribadi ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Alamat</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->alamat ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Alamat Orang Tua</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->alamat_tinggal_ortu ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Kolom Kanan --}}
                                            <div class="col-lg-6">
                                                {{-- Informasi Bank & Pajak --}}
                                                <div class="mb-10">
                                                    <h3 class="fw-bold text-dark mb-5">Informasi Bank & Pajak</h3>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Nama Bank</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->nama_bank ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">No. Rekening</label>
                                                        <div class="col-7">
                                                            <span class="fw-semibold fs-6 text-gray-800">{{ $user->karyawan->no_rek ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Dokumen --}}
                                                <div class="mb-10">
                                                    <h3 class="fw-bold text-dark mb-5">Dokumen</h3>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">NPWP</label>
                                                        <div class="col-7">
                                                            @if($user->karyawan->file_npwp)
                                                                <a href="{{ asset('storage/' . $user->karyawan->file_npwp) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                                    <i class="ki-duotone ki-file fs-5"><span class="path1"></span><span class="path2"></span></i>
                                                                    Lihat Dokumen
                                                                </a>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">SKCK</label>
                                                        <div class="col-7">
                                                            @if($user->karyawan->file_skck)
                                                                <a href="{{ asset('storage/' . $user->karyawan->file_skck) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                                    <i class="ki-duotone ki-file fs-5"><span class="path1"></span><span class="path2"></span></i>
                                                                    Lihat Dokumen
                                                                </a>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">KTP</label>
                                                        <div class="col-7">
                                                            @if($user->karyawan->file_ktp)
                                                                <a href="{{ asset('storage/' . $user->karyawan->file_ktp) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                                    <i class="ki-duotone ki-file fs-5"><span class="path1"></span><span class="path2"></span></i>
                                                                    Lihat Dokumen
                                                                </a>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Kartu Keluarga</label>
                                                        <div class="col-7">
                                                            @if($user->karyawan->file_kk)
                                                                <a href="{{ asset('storage/' . $user->karyawan->file_kk) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                                    <i class="ki-duotone ki-file fs-5"><span class="path1"></span><span class="path2"></span></i>
                                                                    Lihat Dokumen
                                                                </a>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Ijazah</label>
                                                        <div class="col-7">
                                                            @if($user->karyawan->file_ijazah)
                                                                <a href="{{ asset('storage/' . $user->karyawan->file_ijazah) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                                    <i class="ki-duotone ki-file fs-5"><span class="path1"></span><span class="path2"></span></i>
                                                                    Lihat Dokumen
                                                                </a>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-5">
                                                        <label class="col-5 fw-semibold text-muted">Pas Foto</label>
                                                        <div class="col-7">
                                                            @if($user->karyawan->file_pas_foto)
                                                                <a href="{{ asset('storage/' . $user->karyawan->file_pas_foto) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                                    <i class="ki-duotone ki-file fs-5"><span class="path1"></span><span class="path2"></span></i>
                                                                    Lihat Dokumen
                                                                </a>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if($jabatanPerusahaan)
                                    <div class="card mb-5 mb-xl-10">
                                        {{-- HEADER --}}
                                        <div class="card-header">
                                            <div class="card-title">
                                                <h2>
                                                    <i class="ki-duotone ki-profile-circle fs-2 me-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Jabatan & Perusahaan
                                                </h2>
                                            </div>
                                        </div>

                                        <div class="card-body p-9">
                                            {{-- SECTION 1: Current Info (2 Columns Highlighted) --}}
                                            <div class="row g-6 mb-9">
                                                {{-- Jabatan Aktif --}}
                                                <div class="col-lg-6">
                                                    <div class="notice d-flex bg-light-success rounded border-success border border-dashed p-6 h-100">
                                                        <i class="ki-duotone ki-badge fs-2tx text-success me-4">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                            <span class="path3"></span>
                                                            <span class="path4"></span>
                                                            <span class="path5"></span>
                                                        </i>
                                                        <div class="d-flex flex-column flex-grow-1">
                                                            <h4 class="text-gray-900 fw-bold mb-4">Jabatan Aktif</h4>
                                                            <div class="fs-6 text-gray-700">
                                                                <div class="mb-3">
                                                                    <span class="text-gray-600 fs-7 d-block mb-1">Nama Jabatan</span>
                                                                    <span class="text-gray-900 fw-bold fs-5">{{ $jabatanPerusahaan->nama_jabatan_terbaru ?? '-' }}</span>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <span class="text-gray-600 fs-7 d-block mb-1">Kode Jabatan</span>
                                                                    <span class="badge badge-success fs-7">{{ $jabatanPerusahaan->kode_jabatan_terbaru ?? '-' }}</span>
                                                                </div>
                                                                @if($jabatanPerusahaan->tgl_mutasi_jabatan_terakhir)
                                                                    <div class="mb-2">
                                                                        <span class="text-gray-600 fs-7">Mutasi Terakhir: </span>
                                                                        <span class="text-gray-900 fw-semibold fs-7">
                                                                            {{ \Carbon\Carbon::parse($jabatanPerusahaan->tgl_mutasi_jabatan_terakhir)->format('d M Y') }}
                                                                        </span>
                                                                    </div>
                                                                @endif
                                                                @if($jabatanPerusahaan->jenis_mutasi_jabatan_terakhir)
                                                                    <span class="badge badge-light-success fs-8">{{ $jabatanPerusahaan->jenis_mutasi_jabatan_terakhir }}</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Perusahaan Aktif --}}
                                                <div class="col-lg-6">
                                                    <div class="notice d-flex bg-light-primary rounded border-primary border border-dashed p-6 h-100">
                                                        <i class="ki-duotone ki-bank fs-2tx text-primary me-4">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>
                                                        <div class="d-flex flex-column flex-grow-1">
                                                            <h4 class="text-gray-900 fw-bold mb-4">Perusahaan Aktif</h4>
                                                            <div class="fs-6 text-gray-700">
                                                                <div class="mb-3">
                                                                    <span class="text-gray-600 fs-7 d-block mb-1">Nama Perusahaan</span>
                                                                    <span class="text-gray-900 fw-bold fs-5">{{ $jabatanPerusahaan->company_name_terbaru ?? '-' }}</span>
                                                                </div>
                                                                <div class="mb-3 d-flex align-items-center">
                                                                    <div class="flex-grow-1">
                                                                        <span class="text-gray-600 fs-7 d-block mb-1">Kode Perusahaan</span>
                                                                        <span class="badge badge-primary fs-7">{{ $jabatanPerusahaan->company_code_terbaru ?? '-' }}</span>
                                                                    </div>
                                                                    @if($jabatanPerusahaan->company_logo_terbaru)
                                                                        <img src="{{ asset('storage/' . $jabatanPerusahaan->company_logo_terbaru) }}" 
                                                                            alt="Logo" 
                                                                            class="h-50px ms-3">
                                                                    @endif
                                                                </div>
                                                                @if($jabatanPerusahaan->tgl_mutasi_perusahaan_terakhir)
                                                                    <div class="mb-2">
                                                                        <span class="text-gray-600 fs-7">Mutasi Terakhir: </span>
                                                                        <span class="text-gray-900 fw-semibold fs-7">
                                                                            {{ \Carbon\Carbon::parse($jabatanPerusahaan->tgl_mutasi_perusahaan_terakhir)->format('d M Y') }}
                                                                        </span>
                                                                    </div>
                                                                @endif
                                                                @if($jabatanPerusahaan->jenis_mutasi_perusahaan_terakhir)
                                                                    <span class="badge badge-light-primary fs-8">{{ $jabatanPerusahaan->jenis_mutasi_perusahaan_terakhir }}</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- SEPARATOR --}}
                                            <div class="separator separator-dashed mb-9"></div>

                                            {{-- SECTION 2: Riwayat dengan Tabs --}}
                                            <div class="mb-0">
                                                <h3 class="text-gray-900 fw-bold mb-7">
                                                    <i class="ki-duotone ki-chart-line-up-2 fs-2 me-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    Riwayat Karir
                                                </h3>

                                                {{-- Nav Tabs --}}
                                                <ul class="nav nav-tabs nav-line-tabs nav-line-tabs-2x mb-7 fs-6">
                                                    <li class="nav-item">
                                                        <a class="nav-link active" data-bs-toggle="tab" href="#tab_mutasi_jabatan">
                                                            <i class="ki-duotone ki-arrow-up-right fs-3 me-2">
                                                                <span class="path1"></span>
                                                                <span class="path2"></span>
                                                            </i>
                                                            Mutasi Jabatan
                                                        </a>
                                                    </li>
                                                    <li class="nav-item">
                                                        <a class="nav-link" data-bs-toggle="tab" href="#tab_mutasi_perusahaan">
                                                            <i class="ki-duotone ki-switch fs-3 me-2">
                                                                <span class="path1"></span>
                                                                <span class="path2"></span>
                                                            </i>
                                                            Mutasi Perusahaan
                                                        </a>
                                                    </li>
                                                </ul>

                                                {{-- Tab Content --}}
                                                <div class="tab-content" id="tabContent">
                                                    {{-- TAB 1: Mutasi Jabatan --}}
                                                    <div class="tab-pane fade show active" id="tab_mutasi_jabatan" role="tabpanel">
                                                        <div class="timeline timeline-compact">
                                                            @forelse($historyMutasiJabatan as $item)
                                                                <div class="timeline-item">
                                                                    <div class="timeline-line"></div>
                                                                    <div class="timeline-icon">
                                                                        <i class="ki-duotone ki-rocket fs-2 text-success">
                                                                            <span class="path1"></span>
                                                                            <span class="path2"></span>
                                                                        </i>
                                                                    </div>
                                                                    <div class="timeline-content mb-10 mt-n1">
                                                                        <div class="overflow-hidden pe-3">
                                                                            {{-- Header --}}
                                                                            <div class="d-flex align-items-center mb-3">
                                                                                <span class="badge badge-light-success fs-7 me-2">{{ $item->jenis_mutasi }}</span>
                                                                                <span class="text-gray-900 fw-bold fs-6">{{ $item->nama_jabatan_baru }}</span>
                                                                            </div>

                                                                            {{-- Details --}}
                                                                            <div class="d-flex flex-column gap-3 mb-3">
                                                                                <div>
                                                                                    <span class="text-gray-600 fs-7">Tanggal Mutasi:</span>
                                                                                    <span class="text-gray-900 fw-semibold fs-7 ms-1">
                                                                                        {{ \Carbon\Carbon::parse($item->tgl_mutasi)->format('d M Y') }}
                                                                                    </span>
                                                                                </div>
                                                                                @if($item->nama_jabatan_lama)
                                                                                    <div class="d-flex align-items-center">
                                                                                        <span class="badge badge-light-secondary fs-8 me-2">Dari:</span>
                                                                                        <span class="text-gray-700 fs-7">{{ $item->nama_jabatan_lama }}</span>
                                                                                    </div>
                                                                                @endif
                                                                                <div class="d-flex align-items-center">
                                                                                    <span class="badge badge-light-success fs-8 me-2">Ke:</span>
                                                                                    <span class="text-gray-900 fw-semibold fs-7">{{ $item->nama_jabatan_baru }}</span>
                                                                                </div>
                                                                            </div>

                                                                            {{-- Timestamp --}}
                                                                            <span class="text-gray-500 fs-8">
                                                                                <i class="ki-duotone ki-time fs-7 me-1">
                                                                                    <span class="path1"></span>
                                                                                    <span class="path2"></span>
                                                                                </i>
                                                                                Dicatat: {{ \Carbon\Carbon::parse($item->created_at)->format('d M Y') }}
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @empty
                                                                <div class="text-center py-10">
                                                                    <i class="ki-duotone ki-information-2 fs-5x text-gray-400 mb-3">
                                                                        <span class="path1"></span>
                                                                        <span class="path2"></span>
                                                                        <span class="path3"></span>
                                                                    </i>
                                                                    <p class="text-gray-600 fs-6">Belum ada riwayat mutasi jabatan</p>
                                                                </div>
                                                            @endforelse
                                                        </div>
                                                    </div>

                                                    {{-- TAB 2: Mutasi Perusahaan --}}
                                                    <div class="tab-pane fade" id="tab_mutasi_perusahaan" role="tabpanel">
                                                        <div class="timeline timeline-compact">
                                                            @forelse($historyMutasiPerusahaan as $item)
                                                                <div class="timeline-item">
                                                                    <div class="timeline-line"></div>
                                                                    <div class="timeline-icon">
                                                                        <i class="ki-duotone ki-delivery-3 fs-2 text-primary">
                                                                            <span class="path1"></span>
                                                                            <span class="path2"></span>
                                                                            <span class="path3"></span>
                                                                            <span class="path4"></span>
                                                                            <span class="path5"></span>
                                                                        </i>
                                                                    </div>
                                                                    <div class="timeline-content mb-10 mt-n1">
                                                                        <div class="overflow-hidden pe-3">
                                                                            {{-- Header --}}
                                                                            <div class="d-flex align-items-center mb-3">
                                                                                <span class="badge badge-light-primary fs-7 me-2">{{ $item->jenis_mutasi }}</span>
                                                                                <span class="text-gray-900 fw-bold fs-6">{{ $item->company_name_baru }}</span>
                                                                                @if($item->logo_baru)
                                                                                    <img src="{{ asset('storage/' . $item->logo_baru) }}" 
                                                                                        alt="Logo" 
                                                                                        class="h-25px ms-3">
                                                                                @endif
                                                                            </div>

                                                                            {{-- Details --}}
                                                                            <div class="d-flex flex-column gap-3 mb-3">
                                                                                <div>
                                                                                    <span class="text-gray-600 fs-7">Tanggal Mutasi:</span>
                                                                                    <span class="text-gray-900 fw-semibold fs-7 ms-1">
                                                                                        {{ \Carbon\Carbon::parse($item->tgl_mutasi)->format('d M Y') }}
                                                                                    </span>
                                                                                </div>
                                                                                @if($item->company_name_lama)
                                                                                    <div class="d-flex align-items-center">
                                                                                        <span class="badge badge-light-secondary fs-8 me-2">Dari:</span>
                                                                                        <span class="text-gray-700 fs-7">{{ $item->company_name_lama }}</span>
                                                                                    </div>
                                                                                @endif
                                                                                <div class="d-flex align-items-center">
                                                                                    <span class="badge badge-light-primary fs-8 me-2">Ke:</span>
                                                                                    <span class="text-gray-900 fw-semibold fs-7">
                                                                                        {{ $item->company_name_baru }} 
                                                                                        <span class="badge badge-secondary fs-9 ms-2">{{ $item->code_baru }}</span>
                                                                                    </span>
                                                                                </div>
                                                                            </div>

                                                                            {{-- Timestamp --}}
                                                                            <span class="text-gray-500 fs-8">
                                                                                <i class="ki-duotone ki-time fs-7 me-1">
                                                                                    <span class="path1"></span>
                                                                                    <span class="path2"></span>
                                                                                </i>
                                                                                Dicatat: {{ \Carbon\Carbon::parse($item->created_at)->format('d M Y') }}
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @empty
                                                                <div class="text-center py-10">
                                                                    <i class="ki-duotone ki-information-2 fs-5x text-gray-400 mb-3">
                                                                        <span class="path1"></span>
                                                                        <span class="path2"></span>
                                                                        <span class="path3"></span>
                                                                    </i>
                                                                    <p class="text-gray-600 fs-6">Belum ada riwayat mutasi perusahaan</p>
                                                                </div>
                                                            @endforelse
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                {{-- END SECTION BARU --}}

                                {{-- SECTION BARU: Informasi Kontrak --}}
                                @if($kontrak)
                                    <div class="card mb-5 mb-xl-10">
                                        {{-- HEADER --}}
                                        <div class="card-header">
                                            <div class="card-title">
                                                <h2>
                                                    <i class="ki-duotone ki-briefcase fs-2 me-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    Kontrak Kerja
                                                </h2>
                                            </div>
                                        </div>

                                        <div class="card-body p-9">
                                            {{-- SECTION 1: Kontrak Aktif (Highlighted) --}}
                                            <div class="notice d-flex bg-light-primary rounded border-primary border border-dashed mb-9 p-6">
                                                <i class="ki-duotone ki-shield-tick fs-2tx text-primary me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="d-flex flex-stack flex-grow-1 flex-wrap flex-md-nowrap">
                                                    <div class="mb-3 mb-md-0 fw-semibold w-100 pe-3">
                                                        <h4 class="text-gray-900 fw-bold">Kontrak Aktif Saat Ini</h4>
                                                        <div class="fs-6 text-gray-700">
                                                            <div class="row g-5 mt-2">
                                                                {{-- Jenis Kontrak --}}
                                                                <div class="col-md-4 col-12">
                                                                    <div class="mb-3">
                                                                        <span class="text-gray-600 d-block mb-1">Jenis Kontrak:</span>
                                                                        <span class="text-gray-900 fw-bold fs-6">{{ $kontrak->jenis_kontrak }}</span>
                                                                    </div>
                                                                </div>

                                                                {{-- Status --}}
                                                                <div class="col-md-4 col-6">
                                                                    <div class="mb-3">
                                                                        <span class="text-gray-600 d-block mb-1">Status:</span>
                                                                        @php
                                                                            $statusBadge = match($kontrak->status_kontrak) {
                                                                                'Aktif' => 'badge-success',
                                                                                'Expired' => 'badge-danger',
                                                                                default => 'badge-secondary'
                                                                            };
                                                                        @endphp
                                                                        <span class="badge {{ $statusBadge }} fs-7">{{ $kontrak->status_kontrak }}</span>
                                                                    </div>
                                                                </div>

                                                                {{-- Periode --}}
                                                                <div class="col-md-4 col-12">
                                                                    <div class="mb-2">
                                                                        <span class="text-gray-600 d-block mb-1">Periode:</span>
                                                                        <span class="text-gray-900 fw-bold d-block">
                                                                            {{ $kontrak->start_date_kontrak ? \Carbon\Carbon::parse($kontrak->start_date_kontrak)->format('d M Y') : '-' }}
                                                                        </span>
                                                                        <span class="text-gray-600 fw-normal">s/d</span>
                                                                        <span class="text-gray-900 fw-bold d-block">
                                                                            {{ $kontrak->end_date_kontrak ? \Carbon\Carbon::parse($kontrak->end_date_kontrak)->format('d M Y') : '-' }}
                                                                        </span>
                                                                    </div>
                                                                    @if($kontrak->end_date_kontrak)
                                                                        @php
                                                                            $endDate = \Carbon\Carbon::parse($kontrak->end_date_kontrak);
                                                                            $now = \Carbon\Carbon::now();
                                                                            $daysLeft = $now->diffInDays($endDate, false);
                                                                            $isWarning = $daysLeft >= 0 && $daysLeft <= 30;
                                                                        @endphp
                                                                        @if($isWarning && $kontrak->status_kontrak === 'Aktif')
                                                                            <div class="alert alert-warning d-flex align-items-center p-3 mt-3">
                                                                                <i class="ki-duotone ki-information-5 fs-2 me-2">
                                                                                    <span class="path1"></span>
                                                                                    <span class="path2"></span>
                                                                                    <span class="path3"></span>
                                                                                </i>
                                                                                <span class="fs-7">Berakhir dalam <strong>{{ $daysLeft }} hari</strong></span>
                                                                            </div>
                                                                        @endif
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    {{-- Action Button --}}
                                                    @if($kontrak->file_kontrak)
                                                        <a href="{{ asset('storage/' . $kontrak->file_kontrak) }}" 
                                                        target="_blank" 
                                                        class="btn btn-primary px-6 align-self-center text-nowrap mt-3 mt-md-0">
                                                            <i class="ki-duotone ki-file-down fs-3">
                                                                <span class="path1"></span>
                                                                <span class="path2"></span>
                                                            </i>
                                                            Lihat Kontrak
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- SECTION 2: Detail Informasi (Grid) --}}
                                            <div class="row mb-9">
                                                <div class="col-md-6">
                                                    <div class="d-flex flex-stack mb-5">
                                                        <div class="fw-semibold pe-5">
                                                            <span class="fs-6 text-gray-600 d-block">No. Kontrak</span>
                                                            <span class="fs-5 text-gray-900 fw-bold">{{ $kontrak->no_kontrak ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex flex-stack mb-5">
                                                        <div class="fw-semibold pe-5">
                                                            <span class="fs-6 text-gray-600 d-block">Tanggal Mulai</span>
                                                            <span class="fs-5 text-gray-900 fw-bold">
                                                                {{ $kontrak->start_date_kontrak ? \Carbon\Carbon::parse($kontrak->start_date_kontrak)->format('d M Y') : '-' }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="d-flex flex-stack mb-5">
                                                        <div class="fw-semibold pe-5">
                                                            <span class="fs-6 text-gray-600 d-block">Durasi Kontrak</span>
                                                            @if($kontrak->start_date_kontrak && $kontrak->end_date_kontrak)
                                                                @php
                                                                    $startDate = \Carbon\Carbon::parse($kontrak->start_date_kontrak);
                                                                    $endDate = \Carbon\Carbon::parse($kontrak->end_date_kontrak);
                                                                    $duration = $startDate->diffInMonths($endDate);
                                                                @endphp
                                                                <span class="fs-5 text-gray-900 fw-bold">{{ $duration }} Bulan</span>
                                                            @else
                                                                <span class="fs-5 text-gray-900 fw-bold">-</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="d-flex flex-stack mb-5">
                                                        <div class="fw-semibold pe-5">
                                                            <span class="fs-6 text-gray-600 d-block">Tanggal Berakhir</span>
                                                            <span class="fs-5 text-gray-900 fw-bold">
                                                                {{ $kontrak->end_date_kontrak ? \Carbon\Carbon::parse($kontrak->end_date_kontrak)->format('d M Y') : '-' }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- SEPARATOR --}}
                                            <div class="separator separator-dashed mb-9"></div>

                                            {{-- SECTION 3: Riwayat Kontrak (Timeline Compact) --}}
                                            <div class="mb-0">
                                                <h3 class="text-gray-900 fw-bold mb-7">
                                                    <i class="ki-duotone ki-calendar-2 fs-2 me-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                        <span class="path4"></span>
                                                        <span class="path5"></span>
                                                    </i>
                                                    Riwayat Kontrak
                                                </h3>

                                                {{-- Timeline Compact --}}
                                                <div class="timeline timeline-compact">
                                                    @forelse($historyKontrak as $index => $item)
                                                        <div class="timeline-item">
                                                            {{-- Timeline Line --}}
                                                            <div class="timeline-line"></div>

                                                            {{-- Timeline Icon --}}
                                                            <div class="timeline-icon">
                                                                @php
                                                                    $isActive = $item->status_kontrak === 'Aktif';
                                                                @endphp
                                                                <i class="ki-duotone ki-{{ $isActive ? 'abstract-26' : 'document' }} fs-2 text-{{ $isActive ? 'primary' : 'gray-500' }}">
                                                                    <span class="path1"></span>
                                                                    <span class="path2"></span>
                                                                </i>
                                                            </div>

                                                            {{-- Timeline Content --}}
                                                            <div class="timeline-content mb-10 mt-n1">
                                                                <div class="overflow-hidden pe-3">
                                                                    {{-- Header --}}
                                                                    <div class="d-flex align-items-center flex-wrap mb-3">
                                                                        <span class="text-gray-900 fw-bold fs-6 me-3">{{ $item->jenis_kontrak }}</span>
                                                                        
                                                                        @php
                                                                            $statusBadge = match($item->status_kontrak) {
                                                                                'Aktif' => 'badge-light-success',
                                                                                'Expired' => 'badge-light-secondary',
                                                                                default => 'badge-light-secondary'
                                                                            };
                                                                        @endphp
                                                                        <span class="badge {{ $statusBadge }}">{{ $item->status_kontrak }}</span>

                                                                        {{-- Warning Badge --}}
                                                                        @if($item->end_date_kontrak)
                                                                            @php
                                                                                $endDate = \Carbon\Carbon::parse($item->end_date_kontrak);
                                                                                $now = \Carbon\Carbon::now();
                                                                                $daysLeft = $now->diffInDays($endDate, false);
                                                                                $isWarning = $daysLeft >= 0 && $daysLeft <= 30;
                                                                            @endphp
                                                                            @if($isWarning && $item->status_kontrak === 'Aktif')
                                                                                <span class="badge badge-light-warning ms-2">
                                                                                    <i class="ki-duotone ki-information-5 fs-7">
                                                                                        <span class="path1"></span>
                                                                                        <span class="path2"></span>
                                                                                        <span class="path3"></span>
                                                                                    </i>
                                                                                    {{ $daysLeft }} hari
                                                                                </span>
                                                                            @endif
                                                                        @endif
                                                                    </div>

                                                                    {{-- Details --}}
                                                                    <div class="d-flex flex-wrap gap-5 mb-3">
                                                                        <div>
                                                                            <span class="text-gray-600 fs-7">No. Kontrak:</span>
                                                                            <span class="text-gray-900 fw-semibold fs-7 ms-1">{{ $item->no_kontrak ?? '-' }}</span>
                                                                        </div>
                                                                        <div>
                                                                            <span class="text-gray-600 fs-7">Periode:</span>
                                                                            <span class="text-gray-900 fw-semibold fs-7 ms-1">
                                                                                {{ $item->start_date_kontrak ? \Carbon\Carbon::parse($item->start_date_kontrak)->format('d M Y') : '-' }}
                                                                                -
                                                                                {{ $item->end_date_kontrak ? \Carbon\Carbon::parse($item->end_date_kontrak)->format('d M Y') : '-' }}
                                                                            </span>
                                                                        </div>
                                                                        @if($item->start_date_kontrak && $item->end_date_kontrak)
                                                                            <div>
                                                                                <span class="text-gray-600 fs-7">Durasi:</span>
                                                                                @php
                                                                                    $startDate = \Carbon\Carbon::parse($item->start_date_kontrak);
                                                                                    $endDate = \Carbon\Carbon::parse($item->end_date_kontrak);
                                                                                    $duration = $startDate->diffInMonths($endDate);
                                                                                @endphp
                                                                                <span class="text-gray-900 fw-semibold fs-7 ms-1">{{ $duration }} Bulan</span>
                                                                            </div>
                                                                        @endif
                                                                    </div>

                                                                    {{-- Action --}}
                                                                    <div class="d-flex align-items-center flex-wrap">
                                                                        @if($item->file_kontrak)
                                                                            <a href="{{ asset('storage/' . $item->file_kontrak) }}" 
                                                                            target="_blank" 
                                                                            class="btn btn-sm btn-light-primary">
                                                                                <i class="ki-duotone ki-file fs-5">
                                                                                    <span class="path1"></span>
                                                                                    <span class="path2"></span>
                                                                                </i>
                                                                                Lihat File
                                                                            </a>
                                                                        @endif
                                                                        <span class="text-gray-500 fs-8 ms-auto mt-2 mt-md-0">
                                                                            Dibuat: {{ \Carbon\Carbon::parse($item->created_at)->format('d M Y') }}
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @empty
                                                        <div class="text-center py-5">
                                                            <i class="ki-duotone ki-information-2 fs-5x text-gray-400 mb-3">
                                                                <span class="path1"></span>
                                                                <span class="path2"></span>
                                                                <span class="path3"></span>
                                                            </i>
                                                            <p class="text-gray-600 fs-6">Belum ada riwayat kontrak lainnya</p>
                                                        </div>
                                                    @endforelse
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <div class="card mb-5 mb-xl-10">
                                    <div class="card-body">
                                        <div class="d-flex flex-column flex-center">
                                            <img src="{{ asset('assets/media/illustrations/sketchy-1/5.png') }}" alt="" class="mw-300px">
                                            <div class="fs-3 fw-bolder text-dark mb-4">Data Karyawan Tidak Ditemukan</div>
                                            <div class="fs-6">Akun Anda belum terhubung dengan data karyawan</div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Tabs untuk Data Keluarga, Pendidikan, dll --}}
                            @if($user->karyawan)
                                <div class="card mb-5 mb-xl-10">
                                    <div class="card-body p-9">
                                        <!--begin::Navs-->
                                        <div class="d-flex overflow-auto w-100"> 
                                            <ul class="nav nav-tabs nav-line-tabs mb-5 fs-6 flex-nowrap">
                                                <li class="nav-item">
                                                    <a class="nav-link active" data-bs-toggle="tab" href="#kt_tab_data_keluarga">Data Keluarga</a>
                                                </li>
                                                <li class="nav-item">
                                                    <a class="nav-link" data-bs-toggle="tab" href="#kt_tab_pendidikan">Riwayat Pendidikan</a>
                                                </li>
                                                <li class="nav-item">
                                                    <a class="nav-link" data-bs-toggle="tab" href="#kt_tab_pengalaman">Pengalaman Kerja</a>
                                                </li>
                                                <li class="nav-item">
                                                    <a class="nav-link" data-bs-toggle="tab" href="#kt_tab_emergency">Emergency Information</a>
                                                </li>
                                            </ul>
                                        </div>
                                        <!--end::Navs-->

                                        <!--begin::Tab Content-->
                                        <div class="tab-content" id="myTabContent">
                                            
                                            {{-- Tab Data Keluarga --}}
                                            <div class="tab-pane fade show active" id="kt_tab_data_keluarga" role="tabpanel">
                                                {{-- <div class="d-flex justify-content-end mb-5">
                                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal_add_keluarga">
                                                        <i class="ki-duotone ki-plus fs-2"></i>
                                                        Tambah Data Keluarga
                                                    </button>
                                                </div> --}}
                                                
                                                 @if($user->karyawan->dataKeluarga->count() > 0)
                                                    <div class="table-responsive">
                                                        <table class="table table-row-bordered table-row-gray-100 align-middle gs-0 gy-3">
                                                            <thead>
                                                                <tr class="fw-bold text-muted">
                                                                    <th class="min-w-120px">Hubungan</th>
                                                                    <th class="min-w-150px">Nama</th>
                                                                    <th class="min-w-100px">Jenis Kelamin</th>
                                                                    <th class="min-w-150px">TTL</th>
                                                                    <th class="min-w-100px">Pendidikan</th>
                                                                    <th class="min-w-100px">Pekerjaan</th>
                                                                    {{-- <th class="text-end min-w-100px">Aksi</th> --}}
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($user->karyawan->dataKeluarga as $keluarga)
                                                                <tr>
                                                                    <td>{{ $keluarga->hub_keluarga }}</td>
                                                                    <td>{{ $keluarga->name }}</td>
                                                                    <td>{{ $keluarga->jenis_kelamin }}</td>
                                                                    <td>{{ $keluarga->tempat_tanggal_lahir ?? '-' }}</td>
                                                                    <td>{{ $keluarga->pendidikan ?? '-' }}</td>
                                                                    <td>{{ $keluarga->pekerjaan ?? '-' }}</td>
                                                                    {{-- <td class="text-end">
                                                                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary" data-bs-toggle="modal" data-bs-target="#modal_edit_keluarga" onclick="editKeluarga({{ $keluarga->id }})">
                                                                            <i class="ki-duotone ki-pencil fs-5">
                                                                                <span class="path1"></span>
                                                                                <span class="path2"></span>
                                                                            </i>
                                                                        </button>
                                                                        <form action="{{ route('data-keluarga.destroy', $keluarga->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit" class="btn btn-sm btn-icon btn-light btn-active-light-danger">
                                                                                <i class="ki-duotone ki-trash fs-5">
                                                                                    <span class="path1"></span>
                                                                                    <span class="path2"></span>
                                                                                    <span class="path3"></span>
                                                                                    <span class="path4"></span>
                                                                                    <span class="path5"></span>
                                                                                </i>
                                                                            </button>
                                                                        </form>
                                                                    </td> --}}
                                                                </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @else
                                                    <div class="text-center py-10">
                                                        <span class="text-muted">Belum ada data keluarga</span>
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- Modal Add Data Keluarga --}}
                                            <div class="modal fade" id="modal_add_keluarga" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-xl">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h2 class="fw-bold">Tambah Data Keluarga</h2>
                                                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                                                            </div>
                                                        </div>
                                                        <form action="{{ route('data-keluarga.store') }}" method="POST">
                                                            @csrf
                                                            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                                                                <div id="keluarga-wrapper">
                                                                    <div class="keluarga-item border border-dashed border-gray-300 rounded p-5 mb-5">
                                                                        <div class="row g-5">
                                                                            <div class="col-md-6">
                                                                                <label class="required form-label">Hubungan Keluarga</label>
                                                                                <select name="keluarga[0][hub_keluarga]" class="form-select" required>
                                                                                    <option value="">Pilih Hubungan</option>
                                                                                    <option value="Ayah">Ayah</option>
                                                                                    <option value="Ibu">Ibu</option>
                                                                                    <option value="Suami">Suami</option>
                                                                                    <option value="Istri">Istri</option>
                                                                                    <option value="Anak">Anak</option>
                                                                                    <option value="Kakak">Kakak</option>
                                                                                    <option value="Adik">Adik</option>
                                                                                    <option value="Lainnya">Lainnya</option>
                                                                                </select>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="required form-label">Nama Lengkap</label>
                                                                                <input type="text" name="keluarga[0][name]" class="form-control" required>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="required form-label">Jenis Kelamin</label>
                                                                                <select name="keluarga[0][jenis_kelamin]" class="form-select" required>
                                                                                    <option value="">Pilih Jenis Kelamin</option>
                                                                                    <option value="Laki-laki">Laki-laki</option>
                                                                                    <option value="Perempuan">Perempuan</option>
                                                                                </select>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="form-label">Tempat, Tanggal Lahir</label>
                                                                                <input type="text" name="keluarga[0][tempat_tanggal_lahir]" class="form-control" placeholder="Jakarta, 01 Januari 1990">
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="form-label">Pendidikan Terakhir</label>
                                                                                <input type="text" name="keluarga[0][pendidikan]" class="form-control">
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="form-label">Pekerjaan</label>
                                                                                <input type="text" name="keluarga[0][pekerjaan]" class="form-control">
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                
                                                                <button type="button" class="btn btn-light-primary" onclick="addKeluargaForm()">
                                                                    <i class="ki-duotone ki-plus fs-2"></i>
                                                                    Tambah Form Lainnya
                                                                </button>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Simpan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Modal Edit Data Keluarga --}}
                                            <div class="modal fade" id="modal_edit_keluarga" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h2 class="fw-bold">Edit Data Keluarga</h2>
                                                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                                                            </div>
                                                        </div>
                                                        <form id="form_edit_keluarga" method="POST">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                                                                <div class="row g-5">
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Hubungan Keluarga</label>
                                                                        <select name="hub_keluarga" id="edit_hub_keluarga" class="form-select" required>
                                                                            <option value="">Pilih Hubungan</option>
                                                                            <option value="Ayah">Ayah</option>
                                                                            <option value="Ibu">Ibu</option>
                                                                            <option value="Suami">Suami</option>
                                                                            <option value="Istri">Istri</option>
                                                                            <option value="Anak">Anak</option>
                                                                            <option value="Kakak">Kakak</option>
                                                                            <option value="Adik">Adik</option>
                                                                            <option value="Lainnya">Lainnya</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Nama Lengkap</label>
                                                                        <input type="text" name="name" id="edit_name" class="form-control" required>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Jenis Kelamin</label>
                                                                        <select name="jenis_kelamin" id="edit_jenis_kelamin" class="form-select" required>
                                                                            <option value="">Pilih Jenis Kelamin</option>
                                                                            <option value="Laki-laki">Laki-laki</option>
                                                                            <option value="Perempuan">Perempuan</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Tempat, Tanggal Lahir</label>
                                                                        <input type="text" name="tempat_tanggal_lahir" id="edit_tempat_tanggal_lahir" class="form-control">
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Pendidikan Terakhir</label>
                                                                        <input type="text" name="pendidikan" id="edit_pendidikan" class="form-control">
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Pekerjaan</label>
                                                                        <input type="text" name="pekerjaan" id="edit_pekerjaan" class="form-control">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Update</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                       


                                            {{-- Tab Riwayat Pendidikan --}}
                                            <div class="tab-pane fade" id="kt_tab_pendidikan" role="tabpanel">
                                                {{-- <div class="d-flex justify-content-end mb-5">
                                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal_add_pendidikan">
                                                        <i class="ki-duotone ki-plus fs-2"></i>
                                                        Tambah Riwayat Pendidikan
                                                    </button>
                                                </div> --}}
                                                
                                                @if($user->karyawan->riwayatPendidikan->count() > 0)
                                                    <div class="table-responsive">
                                                        <table class="table table-row-bordered table-row-gray-100 align-middle gs-0 gy-3">
                                                            <thead>
                                                                <tr class="fw-bold text-muted">
                                                                    <th class="min-w-100px">Jenjang</th>
                                                                    <th class="min-w-200px">Nama Sekolah/Institusi</th>
                                                                    <th class="min-w-100px">Periode</th>
                                                                    <th class="min-w-120px">Jurusan</th>
                                                                    <th class="min-w-100px">Peringkat/IPK</th>
                                                                    {{-- <th class="text-end min-w-100px">Aksi</th> --}}
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($user->karyawan->riwayatPendidikan as $pendidikan)
                                                                <tr>
                                                                    <td>{{ $pendidikan->jenjang_pendidikan }}</td>
                                                                    <td>{{ $pendidikan->nama_sekolah }}</td>
                                                                    <td>{{ $pendidikan->periode ?? '-' }}</td>
                                                                    <td>{{ $pendidikan->jurusan ?? '-' }}</td>
                                                                    <td>{{ $pendidikan->peringkat ?? '-' }}</td>
                                                                    {{-- <td class="text-end">
                                                                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary" data-bs-toggle="modal" data-bs-target="#modal_edit_pendidikan" onclick="editPendidikan({{ $pendidikan->id }})">
                                                                            <i class="ki-duotone ki-pencil fs-5">
                                                                                <span class="path1"></span>
                                                                                <span class="path2"></span>
                                                                            </i>
                                                                        </button>
                                                                        <form action="{{ route('riwayat-pendidikan.destroy', $pendidikan->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit" class="btn btn-sm btn-icon btn-light btn-active-light-danger">
                                                                                <i class="ki-duotone ki-trash fs-5">
                                                                                    <span class="path1"></span>
                                                                                    <span class="path2"></span>
                                                                                    <span class="path3"></span>
                                                                                    <span class="path4"></span>
                                                                                    <span class="path5"></span>
                                                                                </i>
                                                                            </button>
                                                                        </form>
                                                                    </td> --}}
                                                                </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @else
                                                    <div class="text-center py-10">
                                                        <span class="text-muted">Belum ada data riwayat pendidikan</span>
                                                    </div>
                                                @endif
                                            </div>


                                            {{-- Modal Add Riwayat Pendidikan --}}
                                            <div class="modal fade" id="modal_add_pendidikan" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-xl">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h2 class="fw-bold">Tambah Riwayat Pendidikan</h2>
                                                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                                                            </div>
                                                        </div>
                                                        <form action="{{ route('riwayat-pendidikan.store') }}" method="POST">
                                                            @csrf
                                                            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                                                                <div id="pendidikan-wrapper">
                                                                    <div class="pendidikan-item border border-dashed border-gray-300 rounded p-5 mb-5">
                                                                        <div class="row g-5">
                                                                            <div class="col-md-6">
                                                                                <label class="required form-label">Jenjang Pendidikan</label>
                                                                                <select name="pendidikan[0][jenjang_pendidikan]" class="form-select" required>
                                                                                    <option value="">Pilih Jenjang</option>
                                                                                    <option value="SD">SD</option>
                                                                                    <option value="SMP">SMP</option>
                                                                                    <option value="SMA/SMK">SMA/SMK</option>
                                                                                    <option value="D1">D1</option>
                                                                                    <option value="D2">D2</option>
                                                                                    <option value="D3">D3</option>
                                                                                    <option value="S1">S1</option>
                                                                                    <option value="S2">S2</option>
                                                                                    <option value="S3">S3</option>
                                                                                    <option value="Lainnya">Lainnya</option>
                                                                                </select>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="required form-label">Nama Sekolah/Institusi</label>
                                                                                <input type="text" name="pendidikan[0][nama_sekolah]" class="form-control" required>
                                                                            </div>
                                                                            <div class="col-md-4">
                                                                                <label class="form-label">Periode</label>
                                                                                <input type="text" name="pendidikan[0][periode]" class="form-control" placeholder="2010-2016">
                                                                            </div>
                                                                            <div class="col-md-4">
                                                                                <label class="form-label">Jurusan</label>
                                                                                <input type="text" name="pendidikan[0][jurusan]" class="form-control">
                                                                            </div>
                                                                            <div class="col-md-4">
                                                                                <label class="form-label">Peringkat/IPK</label>
                                                                                <input type="text" name="pendidikan[0][peringkat]" class="form-control" placeholder="3.75 / Peringkat 1">
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                
                                                                <button type="button" class="btn btn-light-primary" onclick="addPendidikanForm()">
                                                                    <i class="ki-duotone ki-plus fs-2"></i>
                                                                    Tambah Form Lainnya
                                                                </button>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Simpan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Modal Edit Riwayat Pendidikan --}}
                                            <div class="modal fade" id="modal_edit_pendidikan" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h2 class="fw-bold">Edit Riwayat Pendidikan</h2>
                                                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                                                            </div>
                                                        </div>
                                                        <form id="form_edit_pendidikan" method="POST">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                                                                <div class="row g-5">
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Jenjang Pendidikan</label>
                                                                        <select name="jenjang_pendidikan" id="edit_jenjang_pendidikan" class="form-select" required>
                                                                            <option value="">Pilih Jenjang</option>
                                                                            <option value="SD">SD</option>
                                                                            <option value="SMP">SMP</option>
                                                                            <option value="SMA/SMK">SMA/SMK</option>
                                                                            <option value="D1">D1</option>
                                                                            <option value="D2">D2</option>
                                                                            <option value="D3">D3</option>
                                                                            <option value="S1">S1</option>
                                                                            <option value="S2">S2</option>
                                                                            <option value="S3">S3</option>
                                                                            <option value="Lainnya">Lainnya</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Nama Sekolah/Institusi</label>
                                                                        <input type="text" name="nama_sekolah" id="edit_nama_sekolah" class="form-control" required>
                                                                    </div>
                                                                    <div class="col-md-4">
                                                                        <label class="form-label">Periode</label>
                                                                        <input type="text" name="periode" id="edit_periode" class="form-control" placeholder="2010-2016">
                                                                    </div>
                                                                    <div class="col-md-4">
                                                                        <label class="form-label">Jurusan</label>
                                                                        <input type="text" name="jurusan" id="edit_jurusan" class="form-control">
                                                                    </div>
                                                                    <div class="col-md-4">
                                                                        <label class="form-label">Peringkat/IPK</label>
                                                                        <input type="text" name="peringkat" id="edit_peringkat" class="form-control" placeholder="3.75 / Peringkat 1">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Update</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>


                                            {{-- Tab Pengalaman Kerja --}}
                                            <div class="tab-pane fade" id="kt_tab_pengalaman" role="tabpanel">
                                                {{-- <div class="d-flex justify-content-end mb-5">
                                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal_add_pengalaman">
                                                        <i class="ki-duotone ki-plus fs-2"></i>
                                                        Tambah Pengalaman Kerja
                                                    </button>
                                                </div> --}}
                                                
                                                @if($user->karyawan->pengalamanKerja->count() > 0)
                                                    <div class="table-responsive">
                                                        <table class="table table-row-bordered table-row-gray-100 align-middle gs-0 gy-3">
                                                            <thead>
                                                                <tr class="fw-bold text-muted">
                                                                    <th class="min-w-150px">Nama Perusahaan</th>
                                                                    <th class="min-w-100px">Periode</th>
                                                                    <th class="min-w-120px">Jabatan Awal</th>
                                                                    <th class="min-w-120px">Jabatan Akhir</th>
                                                                    <th class="min-w-120px">Gaji Terakhir</th>
                                                                    <th class="min-w-150px">Alasan Berhenti</th>
                                                                    {{-- <th class="text-end min-w-100px">Aksi</th> --}}
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($user->karyawan->pengalamanKerja as $pengalaman)
                                                                <tr>
                                                                    <td>
                                                                        <div class="fw-bold">{{ $pengalaman->nama_perusahaan }}</div>
                                                                        <div class="text-muted fs-7">{{ $pengalaman->alamat_perusahaan ?? '-' }}</div>
                                                                    </td>
                                                                    <td>{{ $pengalaman->periode_kerja }}</td>
                                                                    <td>{{ $pengalaman->jabatan_awal }}</td>
                                                                    <td>{{ $pengalaman->jabatan_akhir }}</td>
                                                                    <td>{{ $pengalaman->gaji_terakhir ? 'Rp ' . number_format($pengalaman->gaji_terakhir, 0, ',', '.') : '-' }}</td>
                                                                    <td>{{ $pengalaman->alasan_berhenti ?? '-' }}</td>
                                                                    {{-- <td class="text-end">
                                                                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary" data-bs-toggle="modal" data-bs-target="#modal_edit_pengalaman" onclick="editPengalaman({{ $pengalaman->id }})">
                                                                            <i class="ki-duotone ki-pencil fs-5">
                                                                                <span class="path1"></span>
                                                                                <span class="path2"></span>
                                                                            </i>
                                                                        </button>
                                                                        <form action="{{ route('pengalaman-kerja.destroy', $pengalaman->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit" class="btn btn-sm btn-icon btn-light btn-active-light-danger">
                                                                                <i class="ki-duotone ki-trash fs-5">
                                                                                    <span class="path1"></span>
                                                                                    <span class="path2"></span>
                                                                                    <span class="path3"></span>
                                                                                    <span class="path4"></span>
                                                                                    <span class="path5"></span>
                                                                                </i>
                                                                            </button>
                                                                        </form>
                                                                    </td> --}}
                                                                </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @else
                                                    <div class="text-center py-10">
                                                        <span class="text-muted">Belum ada data pengalaman kerja</span>
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- Modal Add Pengalaman Kerja --}}
                                            <div class="modal fade" id="modal_add_pengalaman" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-xl">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h2 class="fw-bold">Tambah Pengalaman Kerja</h2>
                                                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                                                            </div>
                                                        </div>
                                                        <form action="{{ route('pengalaman-kerja.store') }}" method="POST">
                                                            @csrf
                                                            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                                                                <div id="pengalaman-wrapper">
                                                                    <div class="pengalaman-item border border-dashed border-gray-300 rounded p-5 mb-5">
                                                                        <div class="row g-5">
                                                                            <div class="col-md-6">
                                                                                <label class="required form-label">Nama Perusahaan</label>
                                                                                <input type="text" name="pengalaman[0][nama_perusahaan]" class="form-control" required>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="required form-label">Periode Kerja</label>
                                                                                <input type="text" name="pengalaman[0][periode_kerja]" class="form-control" placeholder="Jan 2018 - Des 2020" required>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="form-label">Alamat Perusahaan</label>
                                                                                <textarea name="pengalaman[0][alamat_perusahaan]" class="form-control" rows="2"></textarea>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="form-label">No. Telepon Perusahaan</label>
                                                                                <input type="text" name="pengalaman[0][no_telp_perusahaan]" class="form-control" placeholder="021-1234567">
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="required form-label">Jabatan Awal</label>
                                                                                <input type="text" name="pengalaman[0][jabatan_awal]" class="form-control" required>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="required form-label">Jabatan Akhir</label>
                                                                                <input type="text" name="pengalaman[0][jabatan_akhir]" class="form-control" required>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="form-label">Gaji Terakhir</label>
                                                                                <input type="number" name="pengalaman[0][gaji_terakhir]" class="form-control" placeholder="5000000">
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <label class="form-label">Alasan Berhenti</label>
                                                                                <input type="text" name="pengalaman[0][alasan_berhenti]" class="form-control">
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                
                                                                <button type="button" class="btn btn-light-primary" onclick="addPengalamanForm()">
                                                                    <i class="ki-duotone ki-plus fs-2"></i>
                                                                    Tambah Form Lainnya
                                                                </button>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Simpan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Modal Edit Pengalaman Kerja --}}
                                            <div class="modal fade" id="modal_edit_pengalaman" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-xl">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h2 class="fw-bold">Edit Pengalaman Kerja</h2>
                                                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                                                            </div>
                                                        </div>
                                                        <form id="form_edit_pengalaman" method="POST">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                                                                <div class="row g-5">
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Nama Perusahaan</label>
                                                                        <input type="text" name="nama_perusahaan" id="edit_nama_perusahaan" class="form-control" required>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Periode Kerja</label>
                                                                        <input type="text" name="periode_kerja" id="edit_periode_kerja" class="form-control" placeholder="Jan 2018 - Des 2020" required>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Alamat Perusahaan</label>
                                                                        <textarea name="alamat_perusahaan" id="edit_alamat_perusahaan" class="form-control" rows="2"></textarea>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">No. Telepon Perusahaan</label>
                                                                        <input type="text" name="no_telp_perusahaan" id="edit_no_telp_perusahaan" class="form-control" placeholder="021-1234567">
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Jabatan Awal</label>
                                                                        <input type="text" name="jabatan_awal" id="edit_jabatan_awal" class="form-control" required>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Jabatan Akhir</label>
                                                                        <input type="text" name="jabatan_akhir" id="edit_jabatan_akhir" class="form-control" required>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Gaji Terakhir</label>
                                                                        <input type="number" name="gaji_terakhir" id="edit_gaji_terakhir" class="form-control" placeholder="5000000">
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Alasan Berhenti</label>
                                                                        <input type="text" name="alasan_berhenti" id="edit_alasan_berhenti" class="form-control">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Update</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                           <div class="tab-pane fade" id="kt_tab_emergency" role="tabpanel">
                                                {{-- <div class="d-flex justify-content-end mb-5">
                                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal_add_emergency">
                                                        <i class="ki-duotone ki-plus fs-2"></i>
                                                        Tambah Kontak Darurat
                                                    </button>
                                                </div> --}}
                                                
                                                @if($user->karyawan->emergencyInformation->count() > 0)
                                                    <div class="table-responsive">
                                                        <table class="table table-row-bordered table-row-gray-100 align-middle gs-0 gy-3">
                                                            <thead>
                                                                <tr class="fw-bold text-muted">
                                                                    <th class="min-w-150px">Nama</th>
                                                                    <th class="min-w-120px">Hubungan</th>
                                                                    <th class="min-w-200px">Alamat</th>
                                                                    <th class="min-w-120px">No. Telepon</th>
                                                                    {{-- <th class="text-end min-w-100px">Aksi</th> --}}
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($user->karyawan->emergencyInformation as $emergency)
                                                                <tr>
                                                                    <td>{{ $emergency->name }}</td>
                                                                    <td>{{ $emergency->relationship }}</td>
                                                                    <td>{{ $emergency->alamat ?? '-' }}</td>
                                                                    <td>{{ $emergency->telp }}</td>
                                                                    {{-- <td class="text-end">
                                                                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary" data-bs-toggle="modal" data-bs-target="#modal_edit_emergency" onclick="editEmergency({{ $emergency->id }})">
                                                                            <i class="ki-duotone ki-pencil fs-5">
                                                                                <span class="path1"></span>
                                                                                <span class="path2"></span>
                                                                            </i>
                                                                        </button>
                                                                        <form action="{{ route('emergency-information.destroy', $emergency->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit" class="btn btn-sm btn-icon btn-light btn-active-light-danger">
                                                                                <i class="ki-duotone ki-trash fs-5">
                                                                                    <span class="path1"></span>
                                                                                    <span class="path2"></span>
                                                                                    <span class="path3"></span>
                                                                                    <span class="path4"></span>
                                                                                    <span class="path5"></span>
                                                                                </i>
                                                                            </button>
                                                                        </form>
                                                                    </td> --}}
                                                                </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @else
                                                    <div class="text-center py-10">
                                                        <span class="text-muted">Belum ada kontak darurat</span>
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- Modal Add Emergency Information --}}
                                            <div class="modal fade" id="modal_add_emergency" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h2 class="fw-bold">Tambah Kontak Darurat</h2>
                                                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                                                            </div>
                                                        </div>
                                                        <form action="{{ route('emergency-information.store') }}" method="POST">
                                                            @csrf
                                                            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                                                                <div class="row g-5">
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Nama Lengkap</label>
                                                                        <input type="text" name="name" class="form-control" required>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Hubungan</label>
                                                                        <select name="relationship" class="form-select" required>
                                                                            <option value="">Pilih Hubungan</option>
                                                                            <option value="Ayah">Ayah</option>
                                                                            <option value="Ibu">Ibu</option>
                                                                            <option value="Suami">Suami</option>
                                                                            <option value="Istri">Istri</option>
                                                                            <option value="Anak">Anak</option>
                                                                            <option value="Kakak">Kakak</option>
                                                                            <option value="Adik">Adik</option>
                                                                            <option value="Saudara">Saudara</option>
                                                                            <option value="Teman">Teman</option>
                                                                            <option value="Lainnya">Lainnya</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-12">
                                                                        <label class="form-label">Alamat</label>
                                                                        <textarea name="alamat" class="form-control" rows="3"></textarea>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">No. Telepon</label>
                                                                        <input type="text" name="telp" class="form-control" required placeholder="08xxxxxxxxxx">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Simpan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Modal Edit Emergency Information --}}
                                            <div class="modal fade" id="modal_edit_emergency" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h2 class="fw-bold">Edit Kontak Darurat</h2>
                                                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                                                            </div>
                                                        </div>
                                                        <form id="form_edit_emergency" method="POST">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                                                                <div class="row g-5">
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Nama Lengkap</label>
                                                                        <input type="text" name="name" id="edit_emergency_name" class="form-control" required>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">Hubungan</label>
                                                                        <select name="relationship" id="edit_emergency_relationship" class="form-select" required>
                                                                            <option value="">Pilih Hubungan</option>
                                                                            <option value="Ayah">Ayah</option>
                                                                            <option value="Ibu">Ibu</option>
                                                                            <option value="Suami">Suami</option>
                                                                            <option value="Istri">Istri</option>
                                                                            <option value="Anak">Anak</option>
                                                                            <option value="Kakak">Kakak</option>
                                                                            <option value="Adik">Adik</option>
                                                                            <option value="Saudara">Saudara</option>
                                                                            <option value="Teman">Teman</option>
                                                                            <option value="Lainnya">Lainnya</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-12">
                                                                        <label class="form-label">Alamat</label>
                                                                        <textarea name="alamat" id="edit_emergency_alamat" class="form-control" rows="3"></textarea>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="required form-label">No. Telepon</label>
                                                                        <input type="text" name="telp" id="edit_emergency_telp" class="form-control" required>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Update</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>
                                        <!--end::Tab Content-->
                                    </div>
                                </div>
                            @endif
                            <!--end::Card-->
                        </div>
                        <!--end:::Tab pane-->
                        
                        <!--begin:::Tab pane-->
                        <div class="tab-pane fade" id="kt_user_view_settings_tab" role="tabpanel">
                            <!--begin::Card-->
                            <div class="card card-flush">
                                <!--begin::Card header-->
                                <div class="card-header">
                                    <div class="card-title">
                                        <h2>Edit Profile</h2>
                                    </div>
                                </div>
                                <!--end::Card header-->
                                
                                <!--begin::Card body-->
                                <div class="card-body">
                                    <!--begin::Form-->
                                    <form method="POST" action="{{ route('user.profile') }}" enctype="multipart/form-data" class="form">
                                        @csrf
                                        @method('PUT')
                                        
                                        <!--begin::Input group-->
                                        <div class="row mb-6">
                                            <label class="col-lg-4 col-form-label required fw-semibold fs-6">Foto Profile</label>
                                            <div class="col-lg-8">
                                                <!--begin::Image input-->
                                                <div class="image-input image-input-outline" data-kt-image-input="true" style="background-image: url('{{ asset('assets/media/svg/avatars/blank.svg') }}')">
                                                    <!--begin::Preview existing avatar-->
                                                    <div class="image-input-wrapper w-125px h-125px" style="background-image: url('{{ $user->photo ? asset('storage/' . $user->photo) : asset('assets/media/svg/avatars/blank.svg') }}')"></div>
                                                    <!--end::Preview existing avatar-->
                                                    
                                                    <!--begin::Label-->
                                                    <label class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" data-kt-image-input-action="change" data-bs-toggle="tooltip" title="Ubah foto">
                                                        <i class="ki-duotone ki-pencil fs-7">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>
                                                        <input type="file" name="photo" accept=".png, .jpg, .jpeg" />
                                                        <input type="hidden" name="avatar_remove" />
                                                    </label>
                                                    <!--end::Label-->
                                                    
                                                    <!--begin::Cancel-->
                                                    <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" data-kt-image-input-action="cancel" data-bs-toggle="tooltip" title="Batal">
                                                        <i class="ki-duotone ki-cross fs-2">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>
                                                    </span>
                                                    <!--end::Cancel-->
                                                    
                                                    <!--begin::Remove-->
                                                    <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" data-kt-image-input-action="remove" data-bs-toggle="tooltip" title="Hapus foto">
                                                        <i class="ki-duotone ki-cross fs-2">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>
                                                    </span>
                                                    <!--end::Remove-->
                                                </div>
                                                <!--end::Image input-->
                                                
                                                <!--begin::Hint-->
                                                <div class="form-text">Format yang diizinkan: png, jpg, jpeg.</div>
                                                <!--end::Hint-->
                                                @error('photo')
                                                    <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <!--end::Input group-->
                                        
                                        <!--begin::Input group-->
                                        <div class="row mb-6">
                                            <label class="col-lg-4 col-form-label required fw-semibold fs-6">Nama Lengkap</label>
                                            <div class="col-lg-8">
                                                <input type="text" name="name" class="form-control form-control-lg form-control-solid @error('name') is-invalid @enderror" placeholder="Nama lengkap" value="{{ old('name', $user->name) }}" />
                                                @error('name')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <!--end::Input group-->
                                        
                                        <!--begin::Input group-->
                                        <div class="row mb-6">
                                            <label class="col-lg-4 col-form-label required fw-semibold fs-6">Email</label>
                                            <div class="col-lg-8">
                                                <input type="email" name="email" class="form-control form-control-lg form-control-solid @error('email') is-invalid @enderror" placeholder="Email" value="{{ old('email', $user->email) }}" />
                                                @error('email')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <!--end::Input group-->
                                        
                                        <!--begin::Input group-->
                                        <div class="row mb-6">
                                            <label class="col-lg-4 col-form-label fw-semibold fs-6">Password Saat Ini</label>
                                            <div class="col-lg-8">
                                                <input type="password" name="current_password" class="form-control form-control-lg form-control-solid @error('current_password') is-invalid @enderror" placeholder="Masukkan password saat ini" />
                                                @error('current_password')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                                <div class="form-text">Wajib diisi jika ingin mengubah password</div>
                                            </div>
                                        </div>
                                        <!--end::Input group-->
                                        
                                        <!--begin::Input group-->
                                        <div class="row mb-6">
                                            <label class="col-lg-4 col-form-label fw-semibold fs-6">Password Baru</label>
                                            <div class="col-lg-8">
                                                <input type="password" name="new_password" class="form-control form-control-lg form-control-solid @error('new_password') is-invalid @enderror" placeholder="Password baru" />
                                                @error('new_password')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <!--end::Input group-->
                                        
                                        <!--begin::Input group-->
                                        <div class="row mb-6">
                                            <label class="col-lg-4 col-form-label fw-semibold fs-6">Konfirmasi Password Baru</label>
                                            <div class="col-lg-8">
                                                <input type="password" name="new_password_confirmation" class="form-control form-control-lg form-control-solid" placeholder="Konfirmasi password baru" />
                                            </div>
                                        </div>
                                        <!--end::Input group-->
                                        
                                        <!--begin::Actions-->
                                        <div class="card-footer d-flex justify-content-end py-6 px-9">
                                            <button type="reset" class="btn btn-light btn-active-light-primary me-2">Reset</button>
                                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                        </div>
                                        <!--end::Actions-->
                                    </form>
                                    <!--end::Form-->
                                </div>
                                <!--end::Card body-->
                            </div>
                            <!--end::Card-->
                        </div>
                        <!--end:::Tab pane-->
                        
                        
                        <!--end:::Tab pane-->
                    </div>
                    <!--end:::Tab content-->
                </div>
                <!--end::Content-->
            </div>
            <!--end::Layout-->
        </div>
    </div>
    <!--end::Content-->
</div>
<!--end::Content wrapper-->

@push('scripts')
<script>
    // Image input handler
    var KTImageInputDemo = function () {
        var initImageInput = function () {
            // Avatar input
            const imageInput = document.querySelector('[data-kt-image-input]');
            if (imageInput) {
                KTImageInput.createInstances();
            }
        }

        return {
            init: function () {
                initImageInput();
            }
        };
    }();

    KTUtil.onDOMContentLoaded(function () {
        KTImageInputDemo.init();
    });


    // form add data keluarga
    let keluargaIndex = 1;

    function addKeluargaForm() {
        const wrapper = document.getElementById('keluarga-wrapper');
        const newForm = `
            <div class="keluarga-item border border-dashed border-gray-300 rounded p-5 mb-5 position-relative">
                <button type="button" class="btn btn-icon btn-sm btn-light-danger position-absolute" style="top: 10px; right: 10px;" onclick="removeKeluargaForm(this)">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </button>
                <div class="row g-5">
                    <div class="col-md-6">
                        <label class="required form-label">Hubungan Keluarga</label>
                        <select name="keluarga[${keluargaIndex}][hub_keluarga]" class="form-select" required>
                            <option value="">Pilih Hubungan</option>
                            <option value="Ayah">Ayah</option>
                            <option value="Ibu">Ibu</option>
                            <option value="Suami">Suami</option>
                            <option value="Istri">Istri</option>
                            <option value="Anak">Anak</option>
                            <option value="Kakak">Kakak</option>
                            <option value="Adik">Adik</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="required form-label">Nama Lengkap</label>
                        <input type="text" name="keluarga[${keluargaIndex}][name]" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="required form-label">Jenis Kelamin</label>
                        <select name="keluarga[${keluargaIndex}][jenis_kelamin]" class="form-select" required>
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tempat, Tanggal Lahir</label>
                        <input type="text" name="keluarga[${keluargaIndex}][tempat_tanggal_lahir]" class="form-control" placeholder="Jakarta, 01 Januari 1990">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pendidikan Terakhir</label>
                        <input type="text" name="keluarga[${keluargaIndex}][pendidikan]" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pekerjaan</label>
                        <input type="text" name="keluarga[${keluargaIndex}][pekerjaan]" class="form-control">
                    </div>
                </div>
            </div>
        `;
        wrapper.insertAdjacentHTML('beforeend', newForm);
        keluargaIndex++;
    }

    function removeKeluargaForm(button) {
        button.closest('.keluarga-item').remove();
    }

    function editKeluarga(id) {
        fetch(`/data-keluarga/${id}/edit`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('form_edit_keluarga').action = `/data-keluarga/${id}`;
                document.getElementById('edit_hub_keluarga').value = data.hub_keluarga;
                document.getElementById('edit_name').value = data.name;
                document.getElementById('edit_jenis_kelamin').value = data.jenis_kelamin;
                document.getElementById('edit_tempat_tanggal_lahir').value = data.tempat_tanggal_lahir || '';
                document.getElementById('edit_pendidikan').value = data.pendidikan || '';
                document.getElementById('edit_pekerjaan').value = data.pekerjaan || '';
            });
    }


    // form add data pendidikan
    let pendidikanIndex = 1;

    function addPendidikanForm() {
        const wrapper = document.getElementById('pendidikan-wrapper');
        const newForm = `
            <div class="pendidikan-item border border-dashed border-gray-300 rounded p-5 mb-5 position-relative">
                <button type="button" class="btn btn-icon btn-sm btn-light-danger position-absolute" style="top: 10px; right: 10px;" onclick="removePendidikanForm(this)">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </button>
                <div class="row g-5">
                    <div class="col-md-6">
                        <label class="required form-label">Jenjang Pendidikan</label>
                        <select name="pendidikan[${pendidikanIndex}][jenjang_pendidikan]" class="form-select" required>
                            <option value="">Pilih Jenjang</option>
                            <option value="SD">SD</option>
                            <option value="SMP">SMP</option>
                            <option value="SMA/SMK">SMA/SMK</option>
                            <option value="D1">D1</option>
                            <option value="D2">D2</option>
                            <option value="D3">D3</option>
                            <option value="S1">S1</option>
                            <option value="S2">S2</option>
                            <option value="S3">S3</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="required form-label">Nama Sekolah/Institusi</label>
                        <input type="text" name="pendidikan[${pendidikanIndex}][nama_sekolah]" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Periode</label>
                        <input type="text" name="pendidikan[${pendidikanIndex}][periode]" class="form-control" placeholder="2010-2016">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jurusan</label>
                        <input type="text" name="pendidikan[${pendidikanIndex}][jurusan]" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Peringkat/IPK</label>
                        <input type="text" name="pendidikan[${pendidikanIndex}][peringkat]" class="form-control" placeholder="3.75 / Peringkat 1">
                    </div>
                </div>
            </div>
        `;
        wrapper.insertAdjacentHTML('beforeend', newForm);
        pendidikanIndex++;
    }

    function removePendidikanForm(button) {
        button.closest('.pendidikan-item').remove();
    }

    function editPendidikan(id) {
        fetch(`/riwayat-pendidikan/${id}/edit`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('form_edit_pendidikan').action = `/riwayat-pendidikan/${id}`;
                document.getElementById('edit_jenjang_pendidikan').value = data.jenjang_pendidikan;
                document.getElementById('edit_nama_sekolah').value = data.nama_sekolah;
                document.getElementById('edit_periode').value = data.periode || '';
                document.getElementById('edit_jurusan').value = data.jurusan || '';
                document.getElementById('edit_peringkat').value = data.peringkat || '';
            });
    }

    let pengalamanIndex = 1;

    function addPengalamanForm() {
        const wrapper = document.getElementById('pengalaman-wrapper');
        const newForm = `
            <div class="pengalaman-item border border-dashed border-gray-300 rounded p-5 mb-5 position-relative">
                <button type="button" class="btn btn-icon btn-sm btn-light-danger position-absolute" style="top: 10px; right: 10px;" onclick="removePengalamanForm(this)">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </button>
                <div class="row g-5">
                    <div class="col-md-6">
                        <label class="required form-label">Nama Perusahaan</label>
                        <input type="text" name="pengalaman[${pengalamanIndex}][nama_perusahaan]" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="required form-label">Periode Kerja</label>
                        <input type="text" name="pengalaman[${pengalamanIndex}][periode_kerja]" class="form-control" placeholder="Jan 2018 - Des 2020" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Alamat Perusahaan</label>
                        <textarea name="pengalaman[${pengalamanIndex}][alamat_perusahaan]" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">No. Telepon Perusahaan</label>
                        <input type="text" name="pengalaman[${pengalamanIndex}][no_telp_perusahaan]" class="form-control" placeholder="021-1234567">
                    </div>
                    <div class="col-md-6">
                        <label class="required form-label">Jabatan Awal</label>
                        <input type="text" name="pengalaman[${pengalamanIndex}][jabatan_awal]" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="required form-label">Jabatan Akhir</label>
                        <input type="text" name="pengalaman[${pengalamanIndex}][jabatan_akhir]" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Gaji Terakhir</label>
                        <input type="number" name="pengalaman[${pengalamanIndex}][gaji_terakhir]" class="form-control" placeholder="5000000">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Alasan Berhenti</label>
                        <input type="text" name="pengalaman[${pengalamanIndex}][alasan_berhenti]" class="form-control">
                    </div>
                </div>
            </div>
        `;
        wrapper.insertAdjacentHTML('beforeend', newForm);
        pengalamanIndex++;
    }

    function removePengalamanForm(button) {
        button.closest('.pengalaman-item').remove();
    }

    function editPengalaman(id) {
        fetch(`/pengalaman-kerja/${id}/edit`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('form_edit_pengalaman').action = `/pengalaman-kerja/${id}`;
                document.getElementById('edit_nama_perusahaan').value = data.nama_perusahaan;
                document.getElementById('edit_periode_kerja').value = data.periode_kerja;
                document.getElementById('edit_alamat_perusahaan').value = data.alamat_perusahaan || '';
                document.getElementById('edit_no_telp_perusahaan').value = data.no_telp_perusahaan || '';
                document.getElementById('edit_jabatan_awal').value = data.jabatan_awal;
                document.getElementById('edit_jabatan_akhir').value = data.jabatan_akhir;
                document.getElementById('edit_gaji_terakhir').value = data.gaji_terakhir || '';
                document.getElementById('edit_alasan_berhenti').value = data.alasan_berhenti || '';
            });
    }

    function editEmergency(id) {
        fetch(`/emergency-information/${id}/edit`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('form_edit_emergency').action = `/emergency-information/${id}`;
                document.getElementById('edit_emergency_name').value = data.name;
                document.getElementById('edit_emergency_relationship').value = data.relationship;
                document.getElementById('edit_emergency_alamat').value = data.alamat || '';
                document.getElementById('edit_emergency_telp').value = data.telp;
            });
    }

     document.addEventListener("DOMContentLoaded", function() {
        // Tangani form create dan edit
        const forms = document.querySelectorAll('form');

        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    // Disable tombol biar gak bisa diklik dua kali
                    submitBtn.disabled = true;

                    // Ganti isi tombol jadi spinner
                    const originalText = submitBtn.innerHTML;
                    submitBtn.setAttribute('data-original-text', originalText);
                    submitBtn.innerHTML = `
                        <span class="spinner-border spinner-border-sm align-middle me-2"></span>
                        Sedang menyimpan...
                    `;
                }
            });
        });
    });

</script>
@endpush
@endsection
@extends('layouts.master')

@section('content')
<!--begin::Toolbar-->
<div class="toolbar py-5 py-lg-15" id="kt_toolbar">
    <div id="kt_toolbar_container" class="d-flex flex-stack flex-wrap">
        <div class="page-title d-flex flex-column me-3">
            <h1 class="d-flex text-dark fw-bold my-1 fs-3">Detail Karyawan</h1>
            <ul class="breadcrumb breadcrumb-dot fw-semibold text-gray-600 fs-7 my-1">
                <li class="breadcrumb-item text-gray-600">
                    <a href="{{ route('dashboard.admin') }}" class="text-gray-600 text-hover-primary">Dashboard</a>
                </li>
                <li class="breadcrumb-item text-gray-600">
                    <a href="{{ route('manage-karyawan.index') }}" class="text-gray-600 text-hover-primary">Manajemen Karyawan</a>
                </li>
                <li class="breadcrumb-item text-gray-500">Detail</li>
            </ul>
        </div>
        {{-- Di bagian toolbar, ganti button group --}}
     <div class="d-flex align-items-center py-3 py-md-1">
        <input type="hidden" id="karyawan-id" value="{{ $karyawan->id }}">
        
        {{-- Button group untuk mode view --}}
        <div id="btn-edit-group" class="d-flex">
            <button type="button" onclick="toggleEditMode()" class="btn btn-warning btn-sm me-3">
                <i class="ki-duotone ki-pencil fs-3">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                Edit
            </button>
            <a href="{{ route('manage-karyawan.index') }}" class="btn btn-light btn-sm">
                <i class="ki-duotone ki-arrow-left fs-3">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                Kembali
            </a>
        </div>
        
        {{-- Button group untuk mode edit (hidden by default) --}}
        <div id="btn-save-group" class="d-none">
            <button type="button" onclick="saveChanges()" class="btn btn-success btn-sm me-3">
                    <i class="ki-duotone ki-check fs-3">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Simpan
                </button>
                <button type="button" onclick="cancelEdit()" class="btn btn-light btn-sm">
                    <i class="ki-duotone ki-cross fs-3">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Batal
                </button>
            </div>
        </div>
    </div>
</div>
<!--end::Toolbar-->

<!--begin::Container-->
<div id="kt_content_container">
    <div class="row g-5 g-xxl-8">
        <!--begin::Col Kiri-->
        <div class="col-xl-4">
            <!--begin::Profile Card-->
            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-body pt-15">
                    <!--begin::Avatar-->
                    <div class="d-flex flex-center flex-column mb-5">
                        @if($karyawan->file_pas_foto)
                            <div class="symbol symbol-150px symbol-circle mb-7">
                                <img src="{{ asset('storage/' . $karyawan->file_pas_foto) }}" alt="{{ $karyawan->nama_lengkap }}" />
                            </div>
                        @else
                            <div class="symbol symbol-150px symbol-circle mb-7">
                                <div class="symbol-label fs-2 fw-semibold text-info bg-light-info">
                                    {{ substr($karyawan->nama_lengkap, 0, 1) }}
                                </div>
                            </div>
                        @endif
                        <a href="#" class="fs-3 text-gray-800 text-hover-primary fw-bold mb-1">
                            {{ $karyawan->nama_lengkap }}
                        </a>
                        <div class="fs-5 fw-semibold text-muted mb-6">NIK: {{ $karyawan->nik }}</div>
                        <span class="badge badge-light-primary fs-7 fw-bold">{{ ucfirst($karyawan->status_pernikahan) }}</span>
                    </div>
                    <!--end::Avatar-->
                </div>
            </div>
            <!--end::Profile Card-->

            <!--begin::Informasi Kontak-->
            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-dark">Informasi Kontak</span>
                    </h3>
                </div>
                <div class="card-body pt-5">
                    <div class="d-flex flex-stack mb-5">
                        <div class="d-flex align-items-center me-2">
                            <div class="symbol symbol-40px me-3">
                                <div class="symbol-label bg-light-primary">
                                    <i class="ki-duotone ki-sms fs-2x text-primary">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                            </div>
                            <div>
                                <span class="text-muted fs-7 fw-semibold d-block">Email Pribadi</span>
                                <div class="fw-bold fs-6 text-gray-800" data-field="email_pribadi" data-type="email">
                                    {{ $karyawan->email_pribadi ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-stack mb-5">
                        <div class="d-flex align-items-center me-2">
                            <div class="symbol symbol-40px me-3">
                                <div class="symbol-label bg-light-success">
                                    <i class="ki-duotone ki-phone fs-2x text-success">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                            </div>
                            <div>
                                <span class="text-muted fs-7 fw-semibold d-block">Telepon Pribadi</span>
                                <div class="fw-bold fs-6 text-gray-800" data-field="telp_pribadi" data-type="text">
                                    {{ $karyawan->telp_pribadi ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-stack">
                        <div class="d-flex align-items-center me-2">
                            <div class="symbol symbol-40px me-3">
                                <div class="symbol-label bg-light-info">
                                    <i class="ki-duotone ki-map fs-2x text-info">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                    </i>
                                </div>
                            </div>
                            <div>
                                <span class="text-muted fs-7 fw-semibold d-block">Alamat</span>
                                <div class="fw-bold fs-6 text-gray-800" data-field="alamat" data-type="textarea">
                                    {{ $karyawan->alamat ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!--end::Informasi Kontak-->

            <!--begin::Informasi Bank-->
            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-dark">Informasi Bank</span>
                    </h3>
                </div>
                <div class="card-body pt-5">
                    <div class="mb-7">
                        <div class="d-flex align-items-center mb-2">
                            <span class="text-muted fs-7 fw-semibold me-2">Nama Bank:</span>
                            <div class="fw-bold fs-6 text-gray-800" data-field="nama_bank" data-type="text">
                                {{ $karyawan->nama_bank ?? '-' }}
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="text-muted fs-7 fw-semibold me-2">Nomor Rekening:</span>
                             <div class="fw-bold fs-6 text-gray-800" data-field="no_rek" data-type="text">
                                {{ $karyawan->no_rek ?? '-' }}
                            </div>
                        </div>
                        <div class="mb-7">
                            <div class="d-flex align-items-center">
                                <span class="text-muted fs-7 fw-semibold me-2">No. NPWP:</span>
                                <div class="fw-bold fs-6 text-gray-800" data-field="no_npwp" data-type="text">
                                    {{ $karyawan->no_npwp ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!--end::Informasi Bank-->

             <!--begin::Dokumen-->
            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-dark">Dokumen</span>
                        <span class="text-muted mt-1 fw-semibold fs-7">Dokumen persyaratan karyawan</span>
                    </h3>
                </div>
                <div class="card-body pt-5">
                    <div class="table-responsive">
                        <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                            <thead>
                                <tr class="fw-bold text-muted">
                                    <th class="min-w-200px">Jenis Dokumen</th>
                                    <th class="min-w-100px">Status</th>
                                    <th class="min-w-150px text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- NPWP --}}
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="symbol symbol-45px me-5">
                                                <div class="symbol-label bg-light-danger">
                                                    <i class="ki-duotone ki-file fs-2x text-danger">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-start flex-column">
                                                <span class="text-gray-800 fw-bold fs-6">NPWP</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($karyawan->file_npwp)
                                            <span class="badge badge-light-success">Tersedia</span>
                                        @else
                                            <span class="badge badge-light-secondary">Tidak Ada</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end align-items-center">
                                            @if($karyawan->file_npwp)
                                                <a href="{{ asset('storage/' . $karyawan->file_npwp) }}" target="_blank" class="btn btn-sm btn-light-primary btn-active-primary me-2">
                                                    <i class="ki-duotone ki-eye fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                                <a href="{{ asset('storage/' . $karyawan->file_npwp) }}" download class="btn btn-sm btn-light-success btn-active-success me-2">
                                                    <i class="ki-duotone ki-cloud-download fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    Unduh
                                                </a>
                                            @else
                                                <span class="text-muted me-2">-</span>
                                            @endif
                                            
                                            
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="3">
                                            <div class="file-upload-container" style="display: none;">
                                            <div class="mt-2">
                                                <label class="form-label fw-semibold">Upload File NPWP</label>
                                                <input type="file" name="file_npwp" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                                <small class="text-muted">Max 2MB (PDF, JPG, PNG)</small>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                {{-- SKCK --}}
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="symbol symbol-45px me-5">
                                                <div class="symbol-label bg-light-warning">
                                                    <i class="ki-duotone ki-file fs-2x text-warning">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-start flex-column">
                                                <span class="text-gray-800 fw-bold fs-6">SKCK</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($karyawan->file_skck)
                                            <span class="badge badge-light-success">Tersedia</span>
                                        @else
                                            <span class="badge badge-light-secondary">Tidak Ada</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end align-items-center">
                                            @if($karyawan->file_skck)
                                                <a href="{{ asset('storage/' . $karyawan->file_skck) }}" target="_blank" class="btn btn-sm btn-light-primary btn-active-primary me-2">
                                                    <i class="ki-duotone ki-eye fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                                <a href="{{ asset('storage/' . $karyawan->file_skck) }}" download class="btn btn-sm btn-light-success btn-active-success me-2">
                                                    <i class="ki-duotone ki-cloud-download fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    Unduh
                                                </a>
                                            @else
                                                <span class="text-muted me-2">-</span>
                                            @endif
                                            
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="3">
                                            <div class="file-upload-container" style="display: none;">
                                            <div class="mt-2">
                                                <label class="form-label fw-semibold">Upload File SKCK</label>
                                                <input type="file" name="file_skck" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                                <small class="text-muted">Max 2MB (PDF, JPG, PNG)</small>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                {{-- KTP --}}
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="symbol symbol-45px me-5">
                                                <div class="symbol-label bg-light-info">
                                                    <i class="ki-duotone ki-file fs-2x text-info">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-start flex-column">
                                                <span class="text-gray-800 fw-bold fs-6">KTP</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($karyawan->file_ktp)
                                            <span class="badge badge-light-success">Tersedia</span>
                                        @else
                                            <span class="badge badge-light-secondary">Tidak Ada</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end align-items-center">
                                            @if($karyawan->file_ktp)
                                                <a href="{{ asset('storage/' . $karyawan->file_ktp) }}" target="_blank" class="btn btn-sm btn-light-primary btn-active-primary me-2">
                                                    <i class="ki-duotone ki-eye fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                                <a href="{{ asset('storage/' . $karyawan->file_ktp) }}" download class="btn btn-sm btn-light-success btn-active-success me-2">
                                                    <i class="ki-duotone ki-cloud-download fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    Unduh
                                                </a>
                                            @else
                                                <span class="text-muted me-2">-</span>
                                            @endif
                                            
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="3">
                                            <div class="file-upload-container" style="display: none;">
                                            <div class="mt-2">
                                                <label class="form-label fw-semibold">Upload File KTP</label>
                                                <input type="file" name="file_ktp" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                                <small class="text-muted">Max 2MB (PDF, JPG, PNG)</small>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                {{-- Kartu Keluarga --}}
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="symbol symbol-45px me-5">
                                                <div class="symbol-label bg-light-primary">
                                                    <i class="ki-duotone ki-file fs-2x text-primary">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-start flex-column">
                                                <span class="text-gray-800 fw-bold fs-6">Kartu Keluarga</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($karyawan->file_kk)
                                            <span class="badge badge-light-success">Tersedia</span>
                                        @else
                                            <span class="badge badge-light-secondary">Tidak Ada</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end align-items-center">
                                            @if($karyawan->file_kk)
                                                <a href="{{ asset('storage/' . $karyawan->file_kk) }}" target="_blank" class="btn btn-sm btn-light-primary btn-active-primary me-2">
                                                    <i class="ki-duotone ki-eye fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                                <a href="{{ asset('storage/' . $karyawan->file_kk) }}" download class="btn btn-sm btn-light-success btn-active-success me-2">
                                                    <i class="ki-duotone ki-cloud-download fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    Unduh
                                                </a>
                                            @else
                                                <span class="text-muted me-2">-</span>
                                            @endif
                                            
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="3">
                                            <div class="file-upload-container" style="display: none;">
                                            <div class="mt-2">
                                                <label class="form-label fw-semibold">Upload File KK</label>
                                                <input type="file" name="file_kk" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                                <small class="text-muted">Max 2MB (PDF, JPG, PNG)</small>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                {{-- Ijazah --}}
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="symbol symbol-45px me-5">
                                                <div class="symbol-label bg-light-success">
                                                    <i class="ki-duotone ki-file fs-2x text-success">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-start flex-column">
                                                <span class="text-gray-800 fw-bold fs-6">Ijazah</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($karyawan->file_ijazah)
                                            <span class="badge badge-light-success">Tersedia</span>
                                        @else
                                            <span class="badge badge-light-secondary">Tidak Ada</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end align-items-center">
                                            @if($karyawan->file_ijazah)
                                                <a href="{{ asset('storage/' . $karyawan->file_ijazah) }}" target="_blank" class="btn btn-sm btn-light-primary btn-active-primary me-2">
                                                    <i class="ki-duotone ki-eye fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                                <a href="{{ asset('storage/' . $karyawan->file_ijazah) }}" download class="btn btn-sm btn-light-success btn-active-success me-2">
                                                    <i class="ki-duotone ki-cloud-download fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    Unduh
                                                </a>
                                            @else
                                                <span class="text-muted me-2">-</span>
                                            @endif
                                            
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="3">
                                            <div class="file-upload-container" style="display: none;">
                                            <div class="mt-2">
                                                <label class="form-label fw-semibold">Upload File Ijazah</label>
                                                <input type="file" name="file_ijazah" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                                <small class="text-muted">Max 2MB (PDF, JPG, PNG)</small>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                {{-- Pas Foto --}}
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="symbol symbol-45px me-5">
                                                <div class="symbol-label bg-light-dark">
                                                    <i class="ki-duotone ki-user fs-2x text-dark">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-start flex-column">
                                                <span class="text-gray-800 fw-bold fs-6">Pas Foto</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($karyawan->file_pas_foto)
                                            <span class="badge badge-light-success">Tersedia</span>
                                        @else
                                            <span class="badge badge-light-secondary">Tidak Ada</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end align-items-center">
                                            @if($karyawan->file_pas_foto)
                                                <a href="{{ asset('storage/' . $karyawan->file_pas_foto) }}" target="_blank" class="btn btn-sm btn-light-primary btn-active-primary me-2">
                                                    <i class="ki-duotone ki-eye fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                                <a href="{{ asset('storage/' . $karyawan->file_pas_foto) }}" download class="btn btn-sm btn-light-success btn-active-success me-2">
                                                    <i class="ki-duotone ki-cloud-download fs-5">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    Unduh
                                                </a>
                                            @else
                                                <span class="text-muted me-2">-</span>
                                            @endif
                                            
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="3">
                                            <div class="file-upload-container" style="display: none;">
                                            <div class="mt-2">
                                                <label class="form-label fw-semibold">Upload Pas Foto</label>
                                                <input type="file" name="file_pas_foto" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                                <small class="text-muted">Max 2MB (PDF, JPG, PNG)</small>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!--end::Dokumen-->
        </div>
        <!--end::Col Kiri-->

        <!--begin::Col Kanan-->
        <div class="col-xl-8">
            <!--begin::Data Pribadi-->
            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-dark">Data Pribadi</span>
                    </h3>
                </div>
                <div class="card-body pt-5">
                    <div class="row">
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Nama Lengkap</label>
                            <div class="fw-bold fs-6 text-gray-800" data-field="nama_lengkap" data-type="text">
                                {{ $karyawan->nama_lengkap }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Jenis Kelamin</label>
                            <div class="fw-bold fs-6 text-gray-800" data-field="jenis_kelamin" data-type="select" data-options="L,P">
                                {{ $karyawan->jenis_kelamin == 'L' ? 'Laki-laki' : ($karyawan->jenis_kelamin == 'P' ? 'Perempuan' : '-') }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">NIK</label>
                            <div class="fw-bold fs-6 text-gray-800">{{ $karyawan->nik }}</div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">No. KTP</label>
                             <div class="fw-bold fs-6 text-gray-800" data-field="no_ktp" data-type="text">
                                {{ $karyawan->no_ktp }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Tempat, Tanggal Lahir</label>
                             <div class="fw-bold fs-6 text-gray-800" data-field="tempat_tanggal_lahir" data-type="text">
                                {{ $karyawan->tempat_tanggal_lahir ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Agama</label>
                             <div class="fw-bold fs-6 text-gray-800" data-field="agama" data-type="select" data-options="Islam,Kristen,Katolik,Hindu,Buddha,Konghucu,Lainnya">
                                {{ $karyawan->agama ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Golongan Darah</label>
                            <div class="fw-bold fs-6 text-gray-800" data-field="gol_darah" data-type="select" data-options="A,B,AB,O,A+,A-,B+,B-,AB+,AB-,O+,O-">
                                {{ $karyawan->gol_darah ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Kewarganegaraan</label>
                             <div class="fw-bold fs-6 text-gray-800" data-field="kewarganegaraan" data-type="text">
                                {{ $karyawan->kewarganegaraan ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Status Pernikahan</label>
                             <div class="fw-bold fs-6 text-gray-800" data-field="status_pernikahan" data-type="select" data-options="belum menikah,menikah,janda/duda">
                                {{ ucfirst($karyawan->status_pernikahan) }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Hobby</label>
                             <div class="fw-bold fs-6 text-gray-800" data-field="hobby" data-type="text">
                                {{ $karyawan->hobby ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Alamat Tinggal Orang Tua</label>
                            <div class="fw-bold fs-6 text-gray-800" data-field="alamat_tinggal_ortu" data-type="textarea">
                                {{ $karyawan->alamat_tinggal_ortu ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Atasan</label>
                            <div class="fw-bold fs-6 text-gray-800" 
                                data-field="atasan_id" 
                                data-type="select" 
                                data-options-dynamic="karyawans"
                                data-current-value="{{ $karyawan->atasan_id ?? '' }}">
                                {{ $karyawan->atasan->nama_lengkap ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Join Date</label>
                            <div class="fw-bold fs-6 text-gray-800" data-field="join_date" data-type="date">
                                {{ $karyawan->join_date ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-7">
                            <label class="fw-semibold fs-7 text-muted">Start Date Cuti <span class="text-muted fw-normal fs-8">(Patokan Cuti PKWT/PKWTT)</span></label>
                            <div class="fw-bold fs-6 text-gray-800" data-field="start_date_cuti" data-type="date">
                                {{ $karyawan->start_date_cuti ?? '-' }}
                            </div>
                        </div>
                        
                    </div>
                </div>
            </div>
            <!--end::Data Pribadi-->

           

            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-dark">Data Keluarga</span>
                    </h3>
                    <div class="d-flex justify-content-end mb-5">
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal_add_keluarga">
                            <i class="ki-duotone ki-plus fs-2"></i>
                            Tambah Data Keluarga
                        </button>
                    </div>
                </div>
                <div class="card-body pt-5">
                    <div class="table-responsive">
                        <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                            <thead>
                                <tr class="fw-bold text-muted">
                                    <th>Nama</th>
                                    <th>Hubungan</th>
                                    <th>J. Kelamin</th>
                                    <th>TTL</th>
                                    <th>Pekerjaan</th>
                                    <th>Pendidikan</th>
                                    <th>Dibuat Oleh</th>
                                    <th>Last Update</th>
                                    <th class="text-end min-w-100px">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($karyawan->dataKeluarga as $anggota)
                                <tr>
                                    <td>
                                        {{-- Kolom: name (dari data_keluargas) --}}
                                        <span class="text-gray-800 fw-bold fs-6">{{ $anggota->name }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: hub_keluarga (dari data_keluargas) --}}
                                        <span class="badge badge-light-info">{{ $anggota->hub_keluarga }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: jenis_kelamin (dari data_keluargas) --}}
                                        <span class="text-gray-800 fs-6">{{ $anggota->jenis_kelamin }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: tempat_tanggal_lahir (dari data_keluargas) --}}
                                        <span class="text-gray-800 fs-6">{{ $anggota->tempat_tanggal_lahir ?? '-' }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: pekerjaan (dari data_keluargas) --}}
                                        <span class="text-gray-800 fs-6">{{ $anggota->pekerjaan ?? '-' }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: pendidikan (dari data_keluargas) --}}
                                        <span class="text-gray-800 fs-6">{{ $anggota->pendidikan ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-gray-800 fs-6">{{ $anggota->createdBy->name ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-gray-800 fs-6">{{ $anggota->updatedBy->name ?? '-' }}</span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary" data-bs-toggle="modal" data-bs-target="#modal_edit_keluarga" onclick="editKeluarga({{ $anggota->id }})">
                                            <i class="ki-duotone ki-pencil fs-5">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                        </button>
                                        <form action="{{ route('data-keluarga.destroy', $anggota->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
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
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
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
                                            {{-- ✅ Tambahkan ini --}}
                                            @if(Auth::user()->role === 'admin')
                                                <div class="mb-5">
                                                    <label class="required form-label">Pilih Karyawan</label>
                                                    <select name="karyawan_id" class="form-select form-select-solid select2-keluarga" data-control="select2" data-placeholder="Pilih Karyawan" required>
                                                        <option value="">Pilih Karyawan</option>
                                                        @foreach($karyawans as $kar)
                                                            <option value="{{ $kar->id }}">{{ $kar->nama_lengkap }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @else
                                                <input type="hidden" name="karyawan_id" value="{{ Auth::user()->karyawan->id }}">
                                            @endif
                                            {{-- ✅ END Tambahan --}}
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
                                    {{-- ✅ Tambahkan field karyawan_id untuk admin --}}
                                    @if(Auth::user()->role === 'admin')
                                        <div class="col-12 mb-3">
                                            <label class="required form-label">Pilih Karyawan</label>
                                            <select name="karyawan_id" id="edit_keluarga_karyawan_id" class="form-select form-select-solid select2-keluarga" data-control="select2" data-placeholder="Pilih Karyawan" required>
                                                <option value="">Pilih Karyawan</option>
                                                @foreach($karyawans as $kar)
                                                    <option value="{{ $kar->id }}">{{ $kar->nama_lengkap }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @else
                                        <input type="hidden" name="karyawan_id" id="edit_keluarga_karyawan_id" value="{{ Auth::user()->karyawan->id }}">
                                    @endif
                                    {{-- ✅ END Tambahan --}}
                                    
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

            {{-- Struktur Blade ini mengasumsikan ada tabel 'emergency_informations' dengan kolom: nama, hubungan, no_telp, alamat --}}
            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-dark">Kontak Darurat</span>
                    </h3>
                    <div class="d-flex justify-content-end mb-5">
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal_add_emergency">
                            <i class="ki-duotone ki-plus fs-2"></i>
                            Tambah Kontak Darurat
                        </button>
                    </div>
                </div>
                <div class="card-body pt-5">
                    <div class="table-responsive">
                        <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                            <thead>
                                <tr class="fw-bold text-muted">
                                    <th>Nama</th>
                                    <th>Hubungan</th>
                                    <th>No. Telepon</th>
                                    <th>Alamat</th>
                                    <th>Dibuat Oleh</th>
                                    <th>Last Update</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($karyawan->emergencyInformation as $darurat)
                                <tr>
                                    <td>
                                        {{-- Asumsi: Kolom 'nama' --}}
                                        <span class="text-gray-800 fw-bold fs-6">{{ $darurat->name }}</span>
                                    </td>
                                    <td>
                                        {{-- Asumsi: Kolom 'hubungan' --}}
                                        <span class="badge badge-light-danger">{{ $darurat->relationship }}</span>
                                    </td>
                                    <td>
                                        {{-- Asumsi: Kolom 'no_telp' --}}
                                        <span class="text-gray-800 fs-6">{{ $darurat->telp }}</span>
                                    </td>
                                    <td>
                                        {{-- Asumsi: Kolom 'alamat' --}}
                                        <span class="text-gray-800 fs-6">{{ $darurat->alamat ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-gray-800 fs-6">{{ $anggota->createdBy->name ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-gray-800 fs-6">{{ $anggota->updatedBy->name ?? '-' }}</span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary" data-bs-toggle="modal" data-bs-target="#modal_edit_emergency" onclick="editEmergency({{ $darurat->id }})">
                                            <i class="ki-duotone ki-pencil fs-5">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                        </button>
                                        <form action="{{ route('emergency-information.destroy', $darurat->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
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
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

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
                                    @if(Auth::user()->role === 'admin')
                                        <div class="mb-5">
                                            <label class="required form-label">Pilih Karyawan</label>
                                            <select name="karyawan_id" class="form-select form-select-solid select2-emergency" data-control="select2" data-placeholder="Pilih Karyawan" required>
                                                <option value="">Pilih Karyawan</option>
                                                @foreach($karyawans as $kar)
                                                    <option value="{{ $kar->id }}">{{ $kar->nama_lengkap }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @else
                                        <input type="hidden" name="karyawan_id" value="{{ Auth::user()->karyawan->id }}">
                                    @endif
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
                                    @if(Auth::user()->role === 'admin')
                                        <div class="col-12 mb-3">
                                            <label class="required form-label">Pilih Karyawan</label>
                                            <select name="karyawan_id" id="edit_emergency_karyawan_id" class="form-select form-select-solid select2-emergency" data-control="select2" data-placeholder="Pilih Karyawan" required>
                                                <option value="">Pilih Karyawan</option>
                                                @foreach($karyawans as $kar)
                                                    <option value="{{ $kar->id }}">{{ $kar->nama_lengkap }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @else
                                        <input type="hidden" name="karyawan_id" id="edit_emergency_karyawan_id" value="{{ Auth::user()->karyawan->id }}">
                                    @endif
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
            

            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-dark">Riwayat Pendidikan</span>
                    </h3>
                    <div class="d-flex justify-content-end mb-5">
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal_add_pendidikan">
                            <i class="ki-duotone ki-plus fs-2"></i>
                            Tambah Riwayat Pendidikan
                        </button>
                    </div>
                </div>
                <div class="card-body pt-5">
                    <div class="table-responsive">
                        <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                            <thead>
                                <tr class="fw-bold text-muted">
                                    <th>Jenjang</th>
                                    <th>Institusi (Sekolah)</th>
                                    <th>Jurusan</th>
                                    <th>Periode</th>
                                    <th>Peringkat</th>
                                    <th>Dibuat Oleh</th>
                                    <th>Last Update</th>
                                    <th class="text-end min-w-100px">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($karyawan->riwayatPendidikan as $pendidikan)
                                <tr>
                                    <td>
                                        {{-- Kolom: jenjang_pendidikan (dari riwayat_pendidikans) --}}
                                        <span class="badge badge-light-primary">{{ $pendidikan->jenjang_pendidikan }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: nama_sekolah (dari riwayat_pendidikans) --}}
                                        <span class="text-gray-800 fw-bold fs-6">{{ $pendidikan->nama_sekolah }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: jurusan (dari riwayat_pendidikans) --}}
                                        <span class="text-gray-800 fs-6">{{ $pendidikan->jurusan ?? '-' }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: periode (dari riwayat_pendidikans) --}}
                                        <span class="text-gray-800 fs-6">{{ $pendidikan->periode }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: peringkat (dari riwayat_pendidikans) --}}
                                        <span class="text-gray-800 fs-6">{{ $pendidikan->peringkat ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-gray-800 fs-6">{{ $anggota->createdBy->name ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-gray-800 fs-6">{{ $anggota->updatedBy->name ?? '-' }}</span>
                                    </td>
                                    <td class="text-end">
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
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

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
                                             @if(Auth::user()->role === 'admin')
                                                <div class="mb-5">
                                                    <label class="required form-label">Pilih Karyawan</label>
                                                    <select name="karyawan_id" class="form-select form-select-solid select2-pendidikan" data-control="select2" data-placeholder="Pilih Karyawan" required>
                                                        <option value="">Pilih Karyawan</option>
                                                        @foreach($karyawans as $kar)
                                                            <option value="{{ $kar->id }}">{{ $kar->nama_lengkap }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @else
                                                <input type="hidden" name="karyawan_id" value="{{ Auth::user()->karyawan->id }}">
                                            @endif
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
                                     @if(Auth::user()->role === 'admin')
                                        <div class="col-12 mb-3">
                                            <label class="required form-label">Pilih Karyawan</label>
                                            <select name="karyawan_id" id="edit_pendidikan_karyawan_id" class="form-select form-select-solid select2-pendidikan" data-control="select2" data-placeholder="Pilih Karyawan" required>
                                                <option value="">Pilih Karyawan</option>
                                                @foreach($karyawans as $kar)
                                                    <option value="{{ $kar->id }}">{{ $kar->nama_lengkap }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @else
                                        <input type="hidden" name="karyawan_id" id="edit_pendidikan_karyawan_id" value="{{ Auth::user()->karyawan->id }}">
                                    @endif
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


            

            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-dark">Pengalaman Kerja</span>
                    </h3>
                    <div class="d-flex justify-content-end mb-5">
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal_add_pengalaman">
                            <i class="ki-duotone ki-plus fs-2"></i>
                            Tambah Pengalaman Kerja
                        </button>
                    </div>
                </div>
                <div class="card-body pt-5">
                    <div class="table-responsive">
                        <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                            <thead>
                                <tr class="fw-bold text-muted">
                                    <th>Perusahaan</th>
                                    <th>Jabatan Awal</th>
                                    <th>Jabatan Akhir</th>
                                    <th>Periode</th>
                                    <th>Gaji Terakhir</th>
                                    <th>Alasan Berhenti</th>
                                    <th>Dibuat Oleh</th>
                                    <th>Last Update</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($karyawan->pengalamanKerja as $kerja)
                                <tr>
                                     <td>
                                        <div class="fw-bold">{{ $kerja->nama_perusahaan }}</div>
                                        <div class="text-muted fs-7">{{ $kerja->alamat_perusahaan ?? '-' }}</div>
                                    </td>
                                    <td>
                                        {{-- Kolom: jabatan_awal (dari pengalaman_kerjas) --}}
                                        <span class="badge badge-light-primary">{{ $kerja->jabatan_awal }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: jabatan_akhir (dari pengalaman_kerjas) --}}
                                        <span class="badge badge-light-warning">{{ $kerja->jabatan_akhir }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: periode_kerja (dari pengalaman_kerjas) --}}
                                        <span class="text-gray-800 fs-6">{{ $kerja->periode_kerja }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: gaji_terakhir (dari pengalaman_kerjas) --}}
                                        <span class="text-gray-800 fs-6">{{ number_format($kerja->gaji_terakhir ?? 0, 0, ',', '.') }}</span>
                                    </td>
                                    <td>
                                        {{-- Kolom: alasan_berhenti (dari pengalaman_kerjas) --}}
                                        <span class="text-gray-800 fs-6">{{ $kerja->alasan_berhenti ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-gray-800 fs-6">{{ $anggota->createdBy->name ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-gray-800 fs-6">{{ $anggota->updatedBy->name ?? '-' }}</span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary" data-bs-toggle="modal" data-bs-target="#modal_edit_pengalaman" onclick="editPengalaman({{ $kerja->id }})">
                                            <i class="ki-duotone ki-pencil fs-5">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                        </button>
                                        <form action="{{ route('pengalaman-kerja.destroy', $kerja->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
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
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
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
                                            @if(Auth::user()->role === 'admin')
                                                <div class="mb-5">
                                                    <label class="required form-label">Pilih Karyawan</label>
                                                    <select name="karyawan_id" class="form-select form-select-solid select2-pengalaman" data-control="select2" data-placeholder="Pilih Karyawan" required>
                                                        <option value="">Pilih Karyawan</option>
                                                        @foreach($karyawans as $kar)
                                                            <option value="{{ $kar->id }}">{{ $kar->nama_lengkap }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @else
                                                <input type="hidden" name="karyawan_id" value="{{ Auth::user()->karyawan->id }}">
                                            @endif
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
                                     @if(Auth::user()->role === 'admin')
                                        <div class="col-12 mb-3">
                                            <label class="required form-label">Pilih Karyawan</label>
                                            <select name="karyawan_id" id="edit_pengalaman_karyawan_id" class="form-select form-select-solid select2-pengalaman" data-control="select2" data-placeholder="Pilih Karyawan" required>
                                                <option value="">Pilih Karyawan</option>
                                                @foreach($karyawans as $kar)
                                                    <option value="{{ $kar->id }}">{{ $kar->nama_lengkap }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @else
                                        <input type="hidden" name="karyawan_id" id="edit_pengalaman_karyawan_id" value="{{ Auth::user()->karyawan->id }}">
                                    @endif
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

            

            <!--begin::Informasi Sistem-->
            {{-- SECTION: Jabatan & Perusahaan --}}
            @if($jabatanPerusahaan)
                <div class="card card-flush mb-5 mb-xl-8">
                    {{-- HEADER --}}
                    <div class="card-header border-0 pt-5">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bold text-dark">
                                <i class="ki-duotone ki-profile-circle fs-2 me-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                </i>
                                Jabatan & Perusahaan
                            </span>
                        </h3>
                        <div class="card-toolbar">
                            {{-- ⬇️ UPDATE JADI 2 BUTTON DENGAN GAP --}}
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-light-success" id="btnAddMutasiJabatan">
                                    <i class="ki-duotone ki-plus fs-2"></i>
                                    Tambah Mutasi Jabatan
                                </button>
                                <button class="btn btn-sm btn-light-primary" id="btnAddMutasiPerusahaan">
                                    <i class="ki-duotone ki-plus fs-2"></i>
                                    Tambah Mutasi Perusahaan
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="card-body pt-5">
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
                                               {{-- Timeline Content --}}
                                                <div class="timeline-content mb-10 mt-n1">
                                                    <div class="overflow-hidden pe-3">
                                                        {{-- Header dengan Action Buttons --}}
                                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                                            <div class="d-flex align-items-center">
                                                                <span class="badge badge-light-success fs-7 me-2">{{ $item->jenis_mutasi }}</span>
                                                                <span class="text-gray-900 fw-bold fs-6">{{ $item->nama_jabatan_baru }}</span>
                                                            </div>
                                                            {{-- ⬇️ TAMBAH ACTION BUTTONS INI --}}
                                                            <div class="d-flex gap-2">
                                                                <button class="btn btn-icon btn-light-primary btn-sm editMutasiJabatanBtn" data-id="{{ $item->id }}">
                                                                    <i class="ki-outline ki-pencil fs-4"></i>
                                                                </button>
                                                                <button class="btn btn-icon btn-light-danger btn-sm deleteMutasiJabatanBtn" data-id="{{ $item->id }}">
                                                                    <i class="ki-outline ki-trash fs-4"></i>
                                                                </button>
                                                            </div>
                                                        </div>

                                                        {{-- Details (sisanya tetep sama) --}}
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
                                                        {{-- Header dengan Action Buttons --}}
                                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                                            <div class="d-flex align-items-center">
                                                                <span class="badge badge-light-primary fs-7 me-2">{{ $item->jenis_mutasi }}</span>
                                                                <span class="text-gray-900 fw-bold fs-6">{{ $item->company_name_baru }}</span>
                                                                @if($item->logo_baru)
                                                                    <img src="{{ asset('storage/' . $item->logo_baru) }}" 
                                                                        alt="Logo" 
                                                                        class="h-25px ms-3">
                                                                @endif
                                                            </div>
                                                            {{-- ⬇️ TAMBAH ACTION BUTTONS INI --}}
                                                            <div class="d-flex gap-2">
                                                                <button class="btn btn-icon btn-light-primary btn-sm editMutasiPerusahaanBtn" data-id="{{ $item->id }}">
                                                                    <i class="ki-outline ki-pencil fs-4"></i>
                                                                </button>
                                                                <button class="btn btn-icon btn-light-danger btn-sm deleteMutasiPerusahaanBtn" data-id="{{ $item->id }}">
                                                                    <i class="ki-outline ki-trash fs-4"></i>
                                                                </button>
                                                            </div>
                                                        </div>

                                                        {{-- Details (sisanya tetep sama) --}}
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
            {{-- Modal Create/Edit Mutasi Jabatan --}}
            <div class="modal fade" id="modalMutasiJabatan" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered mw-650px">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="fw-bold" id="modalMutasiTitle">Tambah Mutasi Jabatan</h2>
                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                <i class="ki-duotone ki-cross fs-1"></i>
                            </div>
                        </div>

                        <form id="formMutasiJabatan">
                            @csrf
                            <input type="hidden" id="mutasi_jabatan_id">
                            <input type="hidden" id="mutasi_method" value="POST">
                            <input type="hidden" name="karyawan_id" value="{{ $karyawan->id }}">

                            <div class="modal-body py-10 px-lg-17">
                                <div class="row g-5">

                                    {{-- Tanggal Mutasi --}}
                                    <div class="col-md-6">
                                        <label class="required fs-6 fw-semibold mb-2">Tanggal Mutasi</label>
                                        <input type="date" name="tgl_mutasi" id="mutasi_tgl_mutasi" class="form-control form-control-solid">
                                        <div class="invalid-feedback" id="error-mutasi-tgl_mutasi"></div>
                                    </div>

                                    {{-- Jenis Mutasi --}}
                                    <div class="col-md-6">
                                        <label class="required fs-6 fw-semibold mb-2">Jenis Mutasi</label>
                                        <select name="jenis_mutasi" id="mutasi_jenis_mutasi" class="form-select form-select-solid">
                                            <option value="">Pilih Jenis</option>
                                            <option value="Promosi">Promosi</option>
                                            <option value="Demosi">Demosi</option>
                                            <option value="Rotasi">Rotasi</option>
                                        </select>
                                        <div class="invalid-feedback" id="error-mutasi-jenis_mutasi"></div>
                                    </div>

                                    {{-- Jabatan Lama --}}
                                    <div class="col-md-6">
                                        <label class="fs-6 fw-semibold mb-2">Jabatan Lama</label>
                                        <select name="jabatan_lama_id" id="mutasi_jabatan_lama_id"
                                            class="form-select form-select-solid"
                                            data-control="select2"
                                            data-dropdown-parent="#modalMutasiJabatan"
                                            data-placeholder="Pilih Jabatan Lama">
                                            <option value="">Pilih Jabatan Lama</option>
                                            @foreach ($jabatans as $j)
                                                <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback" id="error-mutasi-jabatan_lama_id"></div>
                                    </div>

                                    {{-- Jabatan Baru --}}
                                    <div class="col-md-6">
                                        <label class="required fs-6 fw-semibold mb-2">Jabatan Baru</label>
                                        <select name="jabatan_baru_id" id="mutasi_jabatan_baru_id"
                                            class="form-select form-select-solid"
                                            data-control="select2"
                                            data-dropdown-parent="#modalMutasiJabatan"
                                            data-placeholder="Pilih Jabatan Baru">
                                            <option value="">Pilih Jabatan Baru</option>
                                            @foreach ($jabatans as $j)
                                                <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback" id="error-mutasi-jabatan_baru_id"></div>
                                    </div>

                                </div>
                            </div>

                            <div class="modal-footer flex-center">
                                <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <span class="indicator-label">Simpan</span>
                                    <span class="indicator-progress">Menyimpan...
                                        <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal Create/Edit Mutasi Perusahaan --}}
            <div class="modal fade" id="modalMutasiPerusahaan" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered mw-650px">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="fw-bold" id="modalMutasiPerusahaanTitle">Tambah Mutasi Perusahaan</h2>
                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                <i class="ki-duotone ki-cross fs-1"></i>
                            </div>
                        </div>

                        <form id="formMutasiPerusahaan">
                            @csrf
                            <input type="hidden" id="mutasi_perusahaan_id">
                            <input type="hidden" id="mutasi_perusahaan_method" value="POST">
                            <input type="hidden" name="karyawan_id" value="{{ $karyawan->id }}">

                            <div class="modal-body py-10 px-lg-17">
                                <div class="row g-5">

                                    {{-- Tanggal Mutasi --}}
                                    <div class="col-md-6">
                                        <label class="required fs-6 fw-semibold mb-2">Tanggal Mutasi</label>
                                        <input type="date" name="tgl_mutasi" id="perusahaan_tgl_mutasi" class="form-control form-control-solid">
                                        <div class="invalid-feedback" id="error-perusahaan-tgl_mutasi"></div>
                                    </div>

                                    {{-- Jenis Mutasi --}}
                                    <div class="col-md-6">
                                        <label class="required fs-6 fw-semibold mb-2">Jenis Mutasi</label>
                                        <select name="jenis_mutasi" id="perusahaan_jenis_mutasi" class="form-select form-select-solid">
                                            <option value="">Pilih Jenis</option>
                                            <option value="Mutasi Internal">Mutasi Internal</option>
                                            <option value="Mutasi Eksternal">Mutasi Eksternal</option>
                                            <option value="Rotasi">Rotasi</option>
                                        </select>
                                        <div class="invalid-feedback" id="error-perusahaan-jenis_mutasi"></div>
                                    </div>

                                    {{-- Perusahaan Lama --}}
                                    <div class="col-md-6">
                                        <label class="fs-6 fw-semibold mb-2">Perusahaan Lama</label>
                                        <select name="company_lama_id" id="perusahaan_company_lama_id"
                                            class="form-select form-select-solid"
                                            data-control="select2"
                                            data-dropdown-parent="#modalMutasiPerusahaan"
                                            data-placeholder="Pilih Perusahaan Lama">
                                            <option value="">Pilih Perusahaan Lama</option>
                                            @foreach ($companies as $c)
                                                <option value="{{ $c->id }}">{{ $c->company_name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback" id="error-perusahaan-company_lama_id"></div>
                                    </div>

                                    {{-- Perusahaan Baru --}}
                                    <div class="col-md-6">
                                        <label class="required fs-6 fw-semibold mb-2">Perusahaan Baru</label>
                                        <select name="company_baru_id" id="perusahaan_company_baru_id"
                                            class="form-select form-select-solid"
                                            data-control="select2"
                                            data-dropdown-parent="#modalMutasiPerusahaan"
                                            data-placeholder="Pilih Perusahaan Baru">
                                            <option value="">Pilih Perusahaan Baru</option>
                                            @foreach ($companies as $c)
                                                <option value="{{ $c->id }}">{{ $c->company_name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback" id="error-perusahaan-company_baru_id"></div>
                                    </div>

                                </div>
                            </div>

                            <div class="modal-footer flex-center">
                                <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <span class="indicator-label">Simpan</span>
                                    <span class="indicator-progress">Menyimpan...
                                        <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            

            {{-- SECTION: Kontrak Kerja --}}
            <div class="card card-flush mb-5 mb-xl-8">
                {{-- HEADER --}}
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-dark">
                            <i class="ki-duotone ki-briefcase fs-2 me-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            Kontrak Kerja
                        </span>
                    </h3>
                    <div class="card-toolbar">
                        <button class="btn btn-sm btn-light-primary" id="btnAddKontrak">
                            <i class="ki-duotone ki-plus fs-2"></i>
                            Tambah Kontrak
                        </button>
                    </div>
                </div>

                <div class="card-body pt-5">
                    @if($kontrak)
                    {{-- SECTION 1: Kontrak Aktif (Highlighted) --}}
                    <div class="notice d-flex bg-light-primary rounded border-primary border border-dashed mb-9 p-6">
                        <i class="ki-duotone ki-shield-tick fs-2tx text-primary me-4">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        <div class="d-flex flex-stack flex-grow-1 flex-wrap flex-md-nowrap">
                            <div class="mb-3 mb-md-0 fw-semibold">
                                <h4 class="text-gray-900 fw-bold">Kontrak Aktif Saat Ini</h4>
                                <div class="fs-6 text-gray-700 pe-7">
                                    <div class="row g-5 mt-2">
                                        {{-- Jenis & Status --}}
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center mb-3">
                                                <span class="text-gray-600 me-2">Jenis:</span>
                                                @php
                                                    $isPermanent = stripos($kontrak->jenis_kontrak, 'tetap') !== false || 
                                                                stripos($kontrak->jenis_kontrak, 'permanent') !== false;
                                                    $badgeClass = $isPermanent ? 'badge-success' : 'badge-primary';
                                                @endphp
                                                <span class="badge {{ $badgeClass }} fs-7">{{ $kontrak->jenis_kontrak }}</span>
                                            </div>
                                            <div class="d-flex align-items-center mb-3">
                                                <span class="text-gray-600 me-2">Status:</span>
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
                                        <div class="col-md-6">
                                            <div class="mb-2">
                                                <span class="text-gray-600">Periode:</span>
                                                <span class="text-gray-900 fw-bold ms-1">
                                                    {{ $kontrak->start_date_kontrak ? \Carbon\Carbon::parse($kontrak->start_date_kontrak)->format('d M Y') : '-' }}
                                                    s/d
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
                                                    <div class="alert alert-warning d-flex align-items-center p-3 mt-2">
                                                        <i class="ki-duotone ki-information-5 fs-2 me-2">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                            <span class="path3"></span>
                                                        </i>
                                                        <span class="fs-7">Kontrak akan berakhir dalam <strong>{{ $daysLeft }} hari</strong></span>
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
                                class="btn btn-primary px-6 align-self-center text-nowrap">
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
                                            <div class="d-flex align-items-center mb-3">
                                                @php
                                                    $isPermanent = stripos($item->jenis_kontrak, 'tetap') !== false || 
                                                                stripos($item->jenis_kontrak, 'permanent') !== false;
                                                    $badgeClass = $isPermanent ? 'badge-light-success' : 'badge-light-primary';
                                                @endphp
                                                <span class="badge {{ $badgeClass }} me-2">{{ $item->jenis_kontrak }}</span>
                                                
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
                                            <div class="d-flex align-items-center">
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
                                                <span class="text-gray-500 fs-8 ms-auto">
                                                    Dibuat: {{ \Carbon\Carbon::parse($item->created_at)->format('d M Y') }}
                                                </span>
                                            </div>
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
                                    <p class="text-gray-600 fs-6">Belum ada riwayat kontrak lainnya</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                    @else
                        {{-- tampilkan placeholder jika belum punya kontrak --}}
                        <div class="text-center py-10">
                            <i class="ki-duotone ki-information-2 fs-5x text-gray-400 mb-3">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                            <p class="text-gray-600 fs-6 mb-0">Belum ada data kontrak kerja</p>
                            <p class="text-gray-500 fs-7">Silakan hubungi HR untuk menambahkan kontrak</p>
                        </div>
                    @endif
                </div>
            </div>
            {{-- END SECTION: Kontrak Kerja --}}

            {{-- Modal Create/Edit Kontrak Karyawan --}}
            <div class="modal fade" id="modalKontrak" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered mw-650px">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="fw-bold" id="modalKontrakTitle">Tambah Kontrak Karyawan</h2>
                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                <i class="ki-duotone ki-cross fs-1"></i>
                            </div>
                        </div>

                        <form id="formKontrak" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" id="kontrak_id">
                            <input type="hidden" id="kontrak_method" value="POST">
                            <input type="hidden" name="karyawan_id" value="{{ $karyawan->id }}">

                            <div class="modal-body py-10 px-lg-17">
                                <div class="row g-5">

                                    {{-- No. Kontrak --}}
                                    <div class="col-md-12">
                                        <label class="fs-6 fw-semibold mb-2">No. Kontrak</label>
                                        <input type="text" name="no_kontrak" id="kontrak_no_kontrak" 
                                            class="form-control form-control-solid" 
                                            placeholder="Masukkan nomor kontrak">
                                        <div class="invalid-feedback" id="error-kontrak-no_kontrak"></div>
                                    </div>

                                    {{-- Jenis Kontrak - FIXED: Menggunakan jenis_kontrak_id --}}
                                    <div class="col-md-6">
                                        <label class="required fs-6 fw-semibold mb-2">Jenis Kontrak</label>
                                        <select name="jenis_kontrak_id" id="kontrak_jenis_kontrak_id" class="form-select form-select-solid">
                                            <option value="">Pilih jenis kontrak</option>
                                            @foreach($jenisKontraks as $jk)
                                                <option value="{{ $jk->id }}">
                                                    {{ $jk->nama_kontrak }}
                                                    @if($jk->kode_kontrak)
                                                        ({{ $jk->kode_kontrak }})
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback" id="error-kontrak-jenis_kontrak_id"></div>
                                    </div>

                                    {{-- File Kontrak --}}
                                    <div class="col-md-6">
                                        <label class="fs-6 fw-semibold mb-2">File Kontrak</label>
                                        <input type="file" name="file_kontrak" id="kontrak_file_kontrak" 
                                            class="form-control form-control-solid" 
                                            accept=".pdf,.doc,.docx">
                                        <div class="form-text">Format: PDF, DOC, DOCX (Max: 2MB)</div>
                                        <div class="invalid-feedback" id="error-kontrak-file_kontrak"></div>
                                        {{-- Preview file lama saat edit --}}
                                        <div id="preview_file_kontrak" class="mt-2"></div>
                                    </div>

                                    {{-- Tanggal Mulai --}}
                                    <div class="col-md-6">
                                        <label class="required fs-6 fw-semibold mb-2">Tanggal Mulai</label>
                                        <input type="date" name="start_date_kontrak" id="kontrak_start_date_kontrak" 
                                            class="form-control form-control-solid">
                                        <div class="invalid-feedback" id="error-kontrak-start_date_kontrak"></div>
                                    </div>

                                    {{-- Tanggal Berakhir --}}
                                    <div class="col-md-6">
                                        <label class="fs-6 fw-semibold mb-2">Tanggal Berakhir</label>
                                        <input type="date" name="end_date_kontrak" id="kontrak_end_date_kontrak" 
                                            class="form-control form-control-solid">
                                        <div class="form-text">Kosongkan jika kontrak tidak terbatas</div>
                                        <div class="invalid-feedback" id="error-kontrak-end_date_kontrak"></div>
                                    </div>

                                </div>
                            </div>

                            <div class="modal-footer flex-center">
                                <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <span class="indicator-label">Simpan</span>
                                    <span class="indicator-progress">Menyimpan...
                                        <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @push('scripts')
                <script>
                    $(function () {
                        // Inisialisasi Select2 untuk modal mutasi jabatan
                        $('#modalMutasiJabatan').on('shown.bs.modal', function () {
                            $('#mutasi_jabatan_lama_id, #mutasi_jabatan_baru_id').select2();
                        });

                        // Tombol Tambah Mutasi Jabatan
                        $('#btnAddMutasiJabatan').on('click', function() {
                            $('#formMutasiJabatan')[0].reset();
                            $('#modalMutasiTitle').text('Tambah Mutasi Jabatan');
                            $('#mutasi_jabatan_id').val('');
                            $('#mutasi_method').val('POST');
                            $('.is-invalid').removeClass('is-invalid');
                            $('.invalid-feedback').text('');
                            $('#mutasi_jabatan_lama_id, #mutasi_jabatan_baru_id').val('').trigger('change');
                            $('#modalMutasiJabatan').modal('show');
                        });

                        // Submit Form Mutasi Jabatan
                        $('#formMutasiJabatan').on('submit', function(e) {
                            e.preventDefault();
                            
                            let id = $('#mutasi_jabatan_id').val();
                            let url = id ? `/manage-mutasijabatan/${id}` : "{{ route('manage-mutasijabatan.store') }}";
                            let formData = new FormData(this);
                            
                            if (id) formData.append('_method', 'PUT');

                            let $submitBtn = $('#formMutasiJabatan button[type="submit"]');
                            $submitBtn.prop('disabled', true);
                            $submitBtn.find('.indicator-label').hide();
                            $submitBtn.find('.indicator-progress').show();

                            // Clear previous errors
                            $('.is-invalid').removeClass('is-invalid');
                            $('.invalid-feedback').text('');

                            $.ajax({
                                url: url,
                                method: 'POST',
                                data: formData,
                                processData: false,
                                contentType: false,
                                success: function(res) {
                                    if (res.success) {
                                        $('#modalMutasiJabatan').modal('hide');
                                        Swal.fire({ 
                                            icon: 'success', 
                                            title: 'Berhasil!', 
                                            text: res.message 
                                        }).then(() => {
                                            location.reload(); // Reload halaman untuk refresh data
                                        });
                                    }
                                    
                                    $submitBtn.prop('disabled', false);
                                    $submitBtn.find('.indicator-label').show();
                                    $submitBtn.find('.indicator-progress').hide();
                                },
                                error: function(xhr) {
                                    if (xhr.status === 422) {
                                        $.each(xhr.responseJSON.errors, function(key, value) {
                                            $(`#mutasi_${key}`).addClass('is-invalid');
                                            $(`#error-mutasi-${key}`).text(value[0]);
                                        });
                                    } else {
                                        Swal.fire({ 
                                            icon: 'error', 
                                            title: 'Gagal!', 
                                            text: 'Terjadi kesalahan server.' 
                                        });
                                    }
                                    
                                    $submitBtn.prop('disabled', false);
                                    $submitBtn.find('.indicator-label').show();
                                    $submitBtn.find('.indicator-progress').hide();
                                }
                            });
                        });

                        // Edit Mutasi Jabatan
                        $(document).on('click', '.editMutasiJabatanBtn', function() {
                            let id = $(this).data('id');
                            
                            $.get(`/manage-mutasijabatan/${id}/edit`, function(res) {
                                $('#modalMutasiTitle').text('Edit Mutasi Jabatan');
                                $('#mutasi_jabatan_id').val(res.id);
                                $('#mutasi_method').val('PUT');
                                $('#mutasi_tgl_mutasi').val(res.tgl_mutasi);
                                $('#mutasi_jenis_mutasi').val(res.jenis_mutasi);
                                $('#mutasi_jabatan_lama_id').val(res.jabatan_lama_id).trigger('change');
                                $('#mutasi_jabatan_baru_id').val(res.jabatan_baru_id).trigger('change');
                                
                                $('.is-invalid').removeClass('is-invalid');
                                $('.invalid-feedback').text('');
                                
                                $('#modalMutasiJabatan').modal('show');
                            });
                        });

                        // Delete Mutasi Jabatan
                        $(document).on('click', '.deleteMutasiJabatanBtn', function() {
                            let id = $(this).data('id');
                            
                            Swal.fire({
                                title: 'Hapus Data?',
                                text: 'Data mutasi jabatan yang dihapus tidak dapat dikembalikan!',
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#d33',
                                confirmButtonText: 'Ya, hapus!',
                                cancelButtonText: 'Batal'
                            }).then(result => {
                                if (result.isConfirmed) {
                                    $.ajax({
                                        url: `/manage-mutasijabatan/${id}`,
                                        method: 'DELETE',
                                        data: { _token: '{{ csrf_token() }}' },
                                        success: function(res) {
                                            Swal.fire({ 
                                                icon: 'success', 
                                                title: 'Berhasil!', 
                                                text: res.message 
                                            }).then(() => {
                                                location.reload(); // Reload halaman untuk refresh data
                                            });
                                        },
                                        error: function() {
                                            Swal.fire({ 
                                                icon: 'error', 
                                                title: 'Gagal!', 
                                                text: 'Terjadi kesalahan saat menghapus data' 
                                            });
                                        }
                                    });
                                }
                            });
                        });

                        // Inisialisasi Select2 untuk modal mutasi perusahaan
                        $('#modalMutasiPerusahaan').on('shown.bs.modal', function () {
                            $('#perusahaan_company_lama_id, #perusahaan_company_baru_id').select2();
                        });

                        // Tombol Tambah Mutasi Perusahaan
                        $('#btnAddMutasiPerusahaan').on('click', function() {
                            $('#formMutasiPerusahaan')[0].reset();
                            $('#modalMutasiPerusahaanTitle').text('Tambah Mutasi Perusahaan');
                            $('#mutasi_perusahaan_id').val('');
                            $('#mutasi_perusahaan_method').val('POST');
                            $('.is-invalid').removeClass('is-invalid');
                            $('.invalid-feedback').text('');
                            $('#perusahaan_company_lama_id, #perusahaan_company_baru_id').val('').trigger('change');
                            $('#modalMutasiPerusahaan').modal('show');
                        });

                        // Submit Form Mutasi Perusahaan
                        $('#formMutasiPerusahaan').on('submit', function(e) {
                            e.preventDefault();
                            
                            let id = $('#mutasi_perusahaan_id').val();
                            let url = id ? `/manage-mutasiperusahaan/${id}` : "{{ route('manage-mutasiperusahaan.store') }}";
                            let formData = new FormData(this);
                            
                            if (id) formData.append('_method', 'PUT');

                            let $submitBtn = $('#formMutasiPerusahaan button[type="submit"]');
                            $submitBtn.prop('disabled', true);
                            $submitBtn.find('.indicator-label').hide();
                            $submitBtn.find('.indicator-progress').show();

                            // Clear previous errors
                            $('.is-invalid').removeClass('is-invalid');
                            $('.invalid-feedback').text('');

                            $.ajax({
                                url: url,
                                method: 'POST',
                                data: formData,
                                processData: false,
                                contentType: false,
                                success: function(res) {
                                    if (res.success) {
                                        $('#modalMutasiPerusahaan').modal('hide');
                                        Swal.fire({ 
                                            icon: 'success', 
                                            title: 'Berhasil!', 
                                            text: res.message 
                                        }).then(() => {
                                            location.reload();
                                        });
                                    }
                                    
                                    $submitBtn.prop('disabled', false);
                                    $submitBtn.find('.indicator-label').show();
                                    $submitBtn.find('.indicator-progress').hide();
                                },
                                error: function(xhr) {
                                    if (xhr.status === 422) {
                                        $.each(xhr.responseJSON.errors, function(key, value) {
                                            $(`#perusahaan_${key}`).addClass('is-invalid');
                                            $(`#error-perusahaan-${key}`).text(value[0]);
                                        });
                                    } else {
                                        Swal.fire({ 
                                            icon: 'error', 
                                            title: 'Gagal!', 
                                            text: 'Terjadi kesalahan server.' 
                                        });
                                    }
                                    
                                    $submitBtn.prop('disabled', false);
                                    $submitBtn.find('.indicator-label').show();
                                    $submitBtn.find('.indicator-progress').hide();
                                }
                            });
                        });

                        // Edit Mutasi Perusahaan
                        $(document).on('click', '.editMutasiPerusahaanBtn', function() {
                            let id = $(this).data('id');
                            
                            $.get(`/manage-mutasiperusahaan/${id}/edit`, function(res) {
                                $('#modalMutasiPerusahaanTitle').text('Edit Mutasi Perusahaan');
                                $('#mutasi_perusahaan_id').val(res.id);
                                $('#mutasi_perusahaan_method').val('PUT');
                                $('#perusahaan_tgl_mutasi').val(res.tgl_mutasi);
                                $('#perusahaan_jenis_mutasi').val(res.jenis_mutasi);
                                $('#perusahaan_company_lama_id').val(res.company_lama_id).trigger('change');
                                $('#perusahaan_company_baru_id').val(res.company_baru_id).trigger('change');
                                
                                $('.is-invalid').removeClass('is-invalid');
                                $('.invalid-feedback').text('');
                                
                                $('#modalMutasiPerusahaan').modal('show');
                            });
                        });

                        // Delete Mutasi Perusahaan
                        $(document).on('click', '.deleteMutasiPerusahaanBtn', function() {
                            let id = $(this).data('id');
                            
                            Swal.fire({
                                title: 'Hapus Data?',
                                text: 'Data mutasi perusahaan yang dihapus tidak dapat dikembalikan!',
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#d33',
                                confirmButtonText: 'Ya, hapus!',
                                cancelButtonText: 'Batal'
                            }).then(result => {
                                if (result.isConfirmed) {
                                    $.ajax({
                                        url: `/manage-mutasiperusahaan/${id}`,
                                        method: 'DELETE',
                                        data: { _token: '{{ csrf_token() }}' },
                                        success: function(res) {
                                            Swal.fire({ 
                                                icon: 'success', 
                                                title: 'Berhasil!', 
                                                text: res.message 
                                            }).then(() => {
                                                location.reload();
                                            });
                                        },
                                        error: function() {
                                            Swal.fire({ 
                                                icon: 'error', 
                                                title: 'Gagal!', 
                                                text: 'Terjadi kesalahan saat menghapus data' 
                                            });
                                        }
                                    });
                                }
                            });
                        });

                        // Tombol Tambah Kontrak
                        $('#btnAddKontrak').on('click', function() {
                            $('#formKontrak')[0].reset();
                            $('#modalKontrakTitle').text('Tambah Kontrak Karyawan');
                            $('#kontrak_id').val('');
                            $('#kontrak_method').val('POST');
                            $('.is-invalid').removeClass('is-invalid');
                            $('.invalid-feedback').text('');
                            $('#preview_file_kontrak').html('');
                            $('#modalKontrak').modal('show');
                        });

                        // Submit Form Kontrak
                        $('#formKontrak').on('submit', function(e) {
                            e.preventDefault();
                            
                            let id = $('#kontrak_id').val();
                            let url = id ? `/manage-kontrak/${id}` : "{{ route('manage-kontrak.store') }}";
                            let formData = new FormData(this);
                            
                            if (id) formData.append('_method', 'PUT');

                            let $submitBtn = $('#formKontrak button[type="submit"]');
                            $submitBtn.prop('disabled', true);
                            $submitBtn.find('.indicator-label').hide();
                            $submitBtn.find('.indicator-progress').show();

                            // Clear previous errors
                            $('.is-invalid').removeClass('is-invalid');
                            $('.invalid-feedback').text('');

                            $.ajax({
                                url: url,
                                method: 'POST',
                                data: formData,
                                processData: false,
                                contentType: false,
                                success: function(res) {
                                    if (res.success) {
                                        $('#modalKontrak').modal('hide');
                                        Swal.fire({ 
                                            icon: 'success', 
                                            title: 'Berhasil!', 
                                            text: res.message 
                                        }).then(() => {
                                            location.reload();
                                        });
                                    }
                                    
                                    $submitBtn.prop('disabled', false);
                                    $submitBtn.find('.indicator-label').show();
                                    $submitBtn.find('.indicator-progress').hide();
                                },
                                error: function(xhr) {
                                    if (xhr.status === 422) {
                                        $.each(xhr.responseJSON.errors, function(key, value) {
                                            $(`#kontrak_${key}`).addClass('is-invalid');
                                            $(`#error-kontrak-${key}`).text(value[0]);
                                        });
                                    } else {
                                        Swal.fire({ 
                                            icon: 'error', 
                                            title: 'Gagal!', 
                                            text: 'Terjadi kesalahan server.' 
                                        });
                                    }
                                    
                                    $submitBtn.prop('disabled', false);
                                    $submitBtn.find('.indicator-label').show();
                                    $submitBtn.find('.indicator-progress').hide();
                                }
                            });
                        });

                        // Edit Kontrak - FIXED: Set jenis_kontrak_id
                        $(document).on('click', '.editKontrakBtn', function() {
                            let id = $(this).data('id');
                            
                            $.get(`/manage-kontrak/${id}/edit`, function(res) {
                                $('#modalKontrakTitle').text('Edit Kontrak Karyawan');
                                $('#kontrak_id').val(res.id);
                                $('#kontrak_method').val('PUT');
                                $('#kontrak_no_kontrak').val(res.no_kontrak);
                                $('#kontrak_jenis_kontrak_id').val(res.jenis_kontrak_id); // ✅ FIXED: jenis_kontrak_id
                                $('#kontrak_start_date_kontrak').val(res.start_date_kontrak);
                                $('#kontrak_end_date_kontrak').val(res.end_date_kontrak);
                                
                                // Preview file lama
                                if (res.file_kontrak) {
                                    let fileName = res.file_kontrak.split('/').pop();
                                    $('#preview_file_kontrak').html(`
                                        <div class="alert alert-info d-flex align-items-center p-3">
                                            <i class="ki-duotone ki-file fs-2 me-2">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                            <div>
                                                <span class="fs-7">File saat ini: <strong>${fileName}</strong></span>
                                                <br>
                                                <small class="text-muted">Upload file baru untuk menggantinya</small>
                                            </div>
                                        </div>
                                    `);
                                }
                                
                                $('.is-invalid').removeClass('is-invalid');
                                $('.invalid-feedback').text('');
                                
                                $('#modalKontrak').modal('show');
                            });
                        });

                        // Delete Kontrak
                        $(document).on('click', '.deleteKontrakBtn', function() {
                            let id = $(this).data('id');
                            
                            Swal.fire({
                                title: 'Hapus Data?',
                                text: 'Data kontrak yang dihapus tidak dapat dikembalikan!',
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#d33',
                                confirmButtonText: 'Ya, hapus!',
                                cancelButtonText: 'Batal'
                            }).then(result => {
                                if (result.isConfirmed) {
                                    $.ajax({
                                        url: `/manage-kontrak/${id}`,
                                        method: 'DELETE',
                                        data: { _token: '{{ csrf_token() }}' },
                                        success: function(res) {
                                            Swal.fire({ 
                                                icon: 'success', 
                                                title: 'Berhasil!', 
                                                text: res.message 
                                            }).then(() => {
                                                location.reload();
                                            });
                                        },
                                        error: function() {
                                            Swal.fire({ 
                                                icon: 'error', 
                                                title: 'Gagal!', 
                                                text: 'Terjadi kesalahan saat menghapus data' 
                                            });
                                        }
                                    });
                                }
                            });
                        });
                    });
                </script>
            @endpush
            {{-- END SECTION: Jabatan & Perusahaan --}}
        </div>
        <!--end::Col Kanan-->
    </div>
</div>


@push('scripts')
<script>
    let isEditMode = false;
    window.karyawansList = @json($karyawans);

    function toggleEditMode() {
        isEditMode = !isEditMode;
        
        if (isEditMode) {
            enableEditMode();
        } else {
            disableEditMode();
        }
    }

    function enableEditMode() {
    document.getElementById('btn-edit-group').classList.add('d-none');
    const saveGroup = document.getElementById('btn-save-group');
    saveGroup.classList.remove('d-none');
    saveGroup.classList.add('d-flex');

    // Convert text fields to inputs
    const editableFields = document.querySelectorAll('[data-field]');
    editableFields.forEach(field => {
        const fieldName = field.getAttribute('data-field');
        const currentValue = field.textContent.trim();
        const inputType = field.getAttribute('data-type') || 'text';
        
        // ✅ TAMBAHKAN KONDISI KHUSUS UNTUK tempat_tanggal_lahir
        if (fieldName === 'tempat_tanggal_lahir') {
            // Parse value "Depok, 2025-08-20" menjadi 2 bagian
            let tempat = '';
            let tanggal = '';
            
            if (currentValue && currentValue !== '-') {
                const parts = currentValue.split(',').map(s => s.trim());
                if (parts.length >= 2) {
                    tempat = parts[0]; // "Depok"
                    tanggal = parts[1]; // "2025-08-20"
                } else if (parts.length === 1) {
                    // Cek apakah format tanggal atau tempat
                    if (/^\d{4}-\d{2}-\d{2}$/.test(parts[0])) {
                        tanggal = parts[0];
                    } else {
                        tempat = parts[0];
                    }
                }
            }
            
            // Buat 2 input terpisah
            field.innerHTML = `
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="tempat_lahir" class="form-control form-control-sm" 
                               value="${tempat}" placeholder="Tempat Lahir">
                    </div>
                    <div class="col-md-6">
                        <input type="date" name="tanggal_lahir" class="form-control form-control-sm" 
                               value="${tanggal}">
                    </div>
                </div>
            `;
            return; // Skip logic selanjutnya untuk field ini
        }
        
        // ✅ CEK DYNAMIC SELECT DULU (dengan Select2)
        if (inputType === 'select' && field.hasAttribute('data-options-dynamic')) {
            const dynamicType = field.getAttribute('data-options-dynamic');
            const currentId = field.getAttribute('data-current-value');
            
            if (dynamicType === 'karyawans') {
                const karyawans = window.karyawansList;
                let selectHtml = `<select name="atasan_id" class="form-select form-select-sm" data-control="select2" data-placeholder="Pilih Atasan...">`;
                selectHtml += `<option value=""></option>`;
                karyawans.forEach(k => {
                    const selected = k.id == currentId ? 'selected' : '';
                    selectHtml += `<option value="${k.id}" ${selected}>${k.nama_lengkap}</option>`;
                });
                selectHtml += '</select>';
                field.innerHTML = selectHtml;
                
                // Initialize Select2
                $(field).find('select[data-control="select2"]').select2({
                    minimumResultsForSearch: 0
                });
            } 
            
        }
        // ✅ SELECT BIASA (dengan Select2)
       // SELECT BIASA (dengan Select2)
        else if (inputType === 'select') {
            const options = field.getAttribute('data-options').split(',');
            let selectHtml = `<select name="${fieldName}" class="form-select form-select-sm" data-control="select2" data-placeholder="Pilih...">`;
            selectHtml += `<option value=""></option>`;
            
            // ✅ PERBAIKAN: Parse currentValue untuk jenis_kelamin dan status_pernikahan
            let currentValueNormalized = currentValue;
            
            if (fieldName === 'jenis_kelamin') {
                // Ubah "Laki-laki" → "L", "Perempuan" → "P"
                if (currentValue === 'Laki-laki') currentValueNormalized = 'L';
                else if (currentValue === 'Perempuan') currentValueNormalized = 'P';
            } else if (fieldName === 'status_pernikahan') {
                // Ubah "Belum Menikah" → "belum menikah" (case-insensitive match)
                currentValueNormalized = currentValue.toLowerCase();
            }
            
            options.forEach(opt => {
                const optValue = opt.trim();
                
                // Display text untuk jenis_kelamin
                let displayText = optValue;
                if (fieldName === 'jenis_kelamin') {
                    displayText = optValue === 'L' ? 'Laki-laki' : 'Perempuan';
                } else if (fieldName === 'status_pernikahan') {
                    // Capitalize first letter untuk status_pernikahan
                    displayText = optValue.charAt(0).toUpperCase() + optValue.slice(1);
                }
                
                // ✅ PERBAIKAN: Bandingkan dengan currentValueNormalized
                const selected = optValue === currentValueNormalized ? 'selected' : '';
                selectHtml += `<option value="${optValue}" ${selected}>${displayText}</option>`;
            });
            selectHtml += '</select>';
            field.innerHTML = selectHtml;
            
            // Initialize Select2
            $(field).find('select[data-control="select2"]').select2({
                minimumResultsForSearch: Infinity
            });
        }
        else if (inputType === 'textarea') {
            const cleanValue = currentValue === '-' ? '' : currentValue;
            field.innerHTML = `<textarea name="${fieldName}" class="form-control form-control-sm" rows="3">${cleanValue}</textarea>`;
        } 
        else {
            const cleanValue = currentValue === '-' ? '' : currentValue;
            field.innerHTML = `<input type="${inputType}" name="${fieldName}" class="form-control form-control-sm" value="${cleanValue}">`;
        }
    });
    
    // Show file upload inputs for documents
    document.querySelectorAll('.file-upload-container').forEach(container => {
        container.style.display = 'block';
    });
}

    
    function disableEditMode() {
        const saveGroup = document.getElementById('btn-save-group');
        saveGroup.classList.remove('d-flex');
        saveGroup.classList.add('d-none');
        document.getElementById('btn-edit-group').classList.remove('d-none');
        document.getElementById('btn-edit-group').classList.add('d-flex');
        
        // ✅ Destroy Select2 dulu sebelum revert
        document.querySelectorAll('select[data-control="select2"]').forEach(select => {
            if ($(select).hasClass("select2-hidden-accessible")) {
                $(select).select2('destroy');
            }
        });
        
        // Revert text fields
        const editableFields = document.querySelectorAll('[data-field]');
        editableFields.forEach(field => {
            const fieldName = field.getAttribute('data-field');
            const input = field.querySelector('input, select, textarea');
            if (input) {
                let displayValue = input.value || '-';
                
                // ✅ Handle jenis_kelamin
                if (fieldName === 'jenis_kelamin') {
                    displayValue = input.value === 'L' ? 'Laki-laki' : 
                                input.value === 'P' ? 'Perempuan' : '-';
                }
                
                
            }
        });
        
        // Hide file upload inputs
        document.querySelectorAll('.file-upload-container').forEach(container => {
            container.style.display = 'none';
        });
    }

    function displayValidationErrors(errors) {
        // 1. Bersihkan semua pesan error validasi sebelumnya
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        document.querySelectorAll('.text-danger-validation').forEach(el => el.remove());

        // 2. Iterasi setiap field yang bermasalah
        for (const [field, messages] of Object.entries(errors)) {
            // Cari elemen input, select, atau textarea berdasarkan nama (name attribute)
            const inputElement = document.querySelector(`[name="${field}"]`);
            
            if (inputElement) {
                // Tambahkan kelas is-invalid untuk styling
                inputElement.classList.add('is-invalid');

                // Cari container 'data-field' di atas input
                const container = inputElement.closest('[data-field]'); 

                if (container) {
                    // Tampilkan pesan error di dalam container 'data-field' (di bawah input yang sudah dibuat)
                    // Kita gunakan messages[0] untuk pesan pertama dari Laravel
                    container.insertAdjacentHTML('beforeend', `<span class="text-danger-validation" style="font-size: 0.85em; display: block;">${messages[0]}</span>`);
                }
            }
        }
    }


    function saveChanges() {
        const formData = new FormData();
        formData.append('_method', 'PUT');
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);
        
        // ✅ UBAH BAGIAN INI - Collect ALL inputs (bukan cuma 1)
        const editableFields = document.querySelectorAll('[data-field]');
        editableFields.forEach(field => {
            // Ambil SEMUA input/select/textarea dalam container ini
            const inputs = field.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                if (input.name) { // Pastikan ada attribute name
                    formData.append(input.name, input.value);
                }
            });
        });
        
        // Collect file uploads
        const fileInputs = document.querySelectorAll('input[type="file"]');
        fileInputs.forEach(input => {
            if (input.files.length > 0) {
                formData.append(input.name, input.files[0]);
            }
        });

        displayValidationErrors({}); 
        
        const karyawanId = document.getElementById('karyawan-id').value;
        fetch(`/manage-karyawan/${karyawanId}`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(async (response) => {
            const data = await response.json(); 
            
            if (response.status === 422) {
                displayValidationErrors(data.errors); 
                
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi Gagal!',
                    text: 'Periksa kembali kolom-kolom yang disorot.'
                });
                
                throw new Error('Validation Failed'); 
            }

            if (data.success) {
                return data;
            } else {
                throw new Error(data.message || 'Terjadi kesalahan server yang tidak diketahui.');
            }
        })
        .then(data => {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Data berhasil diperbarui',
                timer: 2000,
                showConfirmButton: false
            });
            disableEditMode(); 
            setTimeout(() => location.reload(), 2000); 
        })
        .catch(error => {
            if (error.message !== 'Validation Failed') {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: error.message || 'Terjadi kesalahan saat menyimpan data.'
                });
            }
        });
    }

    function cancelEdit() {
        if (confirm('Batalkan perubahan?')) {
            location.reload();
        }
    }
</script>
@endpush


@push('scripts')
<script>
   $(document).ready(function() {
        $('#modal_add_keluarga').on('shown.bs.modal', function () {
            $('.select2-keluarga', this).select2({
                dropdownParent: $('#modal_add_keluarga')
            });
        });
        
        $('#modal_edit_keluarga').on('shown.bs.modal', function () {
            $('.select2-keluarga', this).select2({
                dropdownParent: $('#modal_edit_keluarga')
            });
        });

        $('#modal_add_emergency').on('shown.bs.modal', function () {
            $('.select2-emergency', this).select2({
                dropdownParent: $('#modal_add_emergency')
            });
        });
        
        $('#modal_edit_emergency').on('shown.bs.modal', function () {
            $('.select2-emergency', this).select2({
                dropdownParent: $('#modal_edit_emergency')
            });
        });
        
        $('#modal_add_pendidikan').on('shown.bs.modal', function () {
            $('.select2-pendidikan', this).select2({
                dropdownParent: $('#modal_add_pendidikan')
            });
        });
        
        $('#modal_edit_pendidikan').on('shown.bs.modal', function () {
            $('.select2-pendidikan', this).select2({
                dropdownParent: $('#modal_edit_pendidikan')
            });
        });

        $('#modal_add_pengalaman').on('shown.bs.modal', function () {
            $('.select2-pengalaman', this).select2({
                dropdownParent: $('#modal_add_pengalaman')
            });
        });
        
        $('#modal_edit_pengalaman').on('shown.bs.modal', function () {
            $('.select2-pengalaman', this).select2({
                dropdownParent: $('#modal_edit_pengalaman')
            });
        });
        
        // Reset saat modal ditutup
        $('.modal').on('hidden.bs.modal', function () {
            $('.select2-keluarga, .select2-emergency', this).select2('destroy');
        });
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

    // GANTI function editKeluarga:
    function editKeluarga(id) {
        fetch(`/data-keluarga/${id}/edit`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('form_edit_keluarga').action = `/data-keluarga/${id}`;
                
                // Set karyawan_id
                const karyawanSelect = document.getElementById('edit_keluarga_karyawan_id');
                if (karyawanSelect) {
                    if (karyawanSelect.tagName === 'SELECT') {
                        $(karyawanSelect).val(data.karyawan_id).trigger('change');
                    } else {
                        karyawanSelect.value = data.karyawan_id;
                    }
                }
                
                // Set field lainnya
                document.getElementById('edit_hub_keluarga').value = data.hub_keluarga;
                document.getElementById('edit_name').value = data.name;
                document.getElementById('edit_jenis_kelamin').value = data.jenis_kelamin;
                document.getElementById('edit_tempat_tanggal_lahir').value = data.tempat_tanggal_lahir || '';
                document.getElementById('edit_pendidikan').value = data.pendidikan || '';
                document.getElementById('edit_pekerjaan').value = data.pekerjaan || '';
                
                $('#modal_edit_keluarga').modal('show');
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal mengambil data keluarga'
                });
            });
    }

    function editEmergency(id) {
        fetch(`/emergency-information/${id}/edit`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('form_edit_emergency').action = `/emergency-information/${id}`;
                
                // ✅ Set karyawan_id (TAMBAHKAN INI)
                const karyawanSelect = document.getElementById('edit_emergency_karyawan_id');
                
                if (karyawanSelect) {
                    if (karyawanSelect.tagName === 'SELECT') {
                        // Untuk admin - gunakan select2
                        $(karyawanSelect).val(data.karyawan_id).trigger('change');
                    } else {
                        // Untuk user - hidden input
                        karyawanSelect.value = data.karyawan_id;
                    }
                }
                
                // Set field lainnya
                document.getElementById('edit_emergency_name').value = data.name;
                document.getElementById('edit_emergency_relationship').value = data.relationship;
                document.getElementById('edit_emergency_alamat').value = data.alamat || '';
                document.getElementById('edit_emergency_telp').value = data.telp;
                
                // ✅ Buka modal (TAMBAHKAN INI JUGA)
                $('#modal_edit_emergency').modal('show');
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal mengambil data kontak darurat'
                });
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
                
                // ✅ Set karyawan_id (TAMBAHKAN INI)
                const karyawanSelect = document.getElementById('edit_pendidikan_karyawan_id');
                
                if (karyawanSelect) {
                    if (karyawanSelect.tagName === 'SELECT') {
                        // Untuk admin - gunakan select2
                        $(karyawanSelect).val(data.karyawan_id).trigger('change');
                    } else {
                        // Untuk user - hidden input
                        karyawanSelect.value = data.karyawan_id;
                    }
                }
                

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
                
                // ✅ Set karyawan_id (TAMBAHKAN INI)
                const karyawanSelect = document.getElementById('edit_pengalaman_karyawan_id');
                
                if (karyawanSelect) {
                    if (karyawanSelect.tagName === 'SELECT') {
                        // Untuk admin - gunakan select2
                        $(karyawanSelect).val(data.karyawan_id).trigger('change');
                    } else {
                        // Untuk user - hidden input
                        karyawanSelect.value = data.karyawan_id;
                    }
                }
                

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

   document.addEventListener("DOMContentLoaded", function() {
        // Tangani form create dan edit
        const forms = document.querySelectorAll('form');

        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                // SKIP form yang menggunakan AJAX (punya class atau attribute khusus)
                if (form.hasAttribute('data-ajax-form') || 
                    form.id === 'formMutasiJabatan' || 
                    form.id === 'formMutasiPerusahaan' || 
                    form.id === 'formKontrak') {
                    return; // Biarkan AJAX handler yang menangani
                }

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

     // Success message
    @if(session('success'))
        Swal.fire({
            title: 'Berhasil!',
            text: "{{ session('success') }}",
            icon: 'success',
            buttonsStyling: false,
            confirmButtonText: "Ok",
            customClass: {
                confirmButton: "btn btn-primary"
            }
        });
    @endif

</script>
@endpush
@endsection
@extends('layouts.master')

@section('title', ' Work From Home')

@section('content')
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
            <!--begin::Page title-->
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                     Work From Home
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Dashboard</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted"> WFH</li>
                </ul>
            </div>
            <!--end::Page title-->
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

            @if(session('error'))
            <div class="alert alert-danger d-flex align-items-center p-5 mb-10">
                <i class="ki-duotone ki-information-5 fs-2hx text-danger me-4">
                    <span class="path1"></span>
                    <span class="path2"></span>
                    <span class="path3"></span>
                </i>
                <div class="d-flex flex-column">
                    <h4 class="mb-1 text-danger">Gagal!</h4>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
            @endif

            <div class="row g-5">
                <!--begin::Form-->
                <div class="col-xl-8">
                    <div class="card mb-5 mb-xl-10">
                        <div class="card-header border-0 cursor-pointer">
                            <div class="card-title m-0">
                                <h3 class="fw-bold m-0">Form  WFH Hari Ini</h3>
                            </div>
                        </div>

                        <form action="{{ route('storewfh.data') }}" method="POST" enctype="multipart/form-data" id="kt_form_wfh">
                            @csrf
                            
                            <div class="card-body border-top p-9">
                                
                                <!--begin::Input group - Alasan-->
                                <div class="row mb-6">
                                    <label class="col-lg-4 col-form-label required fw-semibold fs-6">Alasan WFH</label>
                                    <div class="col-lg-8 fv-row">
                                        <textarea name="alasan" rows="5" 
                                                  class="form-control form-control-lg form-control-solid @error('alasan') is-invalid @enderror" 
                                                  placeholder="Tuliskan alasan mengapa Anda ingin WFH hari ini..." required>{{ old('alasan') }}</textarea>
                                        @error('alasan')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <div class="form-text">Minimal 10 karakter, maksimal 500 karakter</div>
                                    </div>
                                </div>
                                <!--end::Input group-->

                                <!--begin::Input group - Upload Dokumen-->
                                <div class="row mb-6">
                                    <label class="col-lg-4 col-form-label fw-semibold fs-6">
                                        Dokumen Pendukung
                                        <span class="ms-1" data-bs-toggle="tooltip" title="Upload dokumen pendukung jika diperlukan">
                                            <i class="ki-duotone ki-information-5 text-gray-500 fs-6">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                                <span class="path3"></span>
                                            </i>
                                        </span>
                                    </label>
                                    <div class="col-lg-8 fv-row">
                                        <input type="file" name="upload" 
                                               class="form-control form-control-lg form-control-solid @error('upload') is-invalid @enderror" 
                                               accept=".pdf,.jpg,.jpeg,.png" required/>
                                        @error('upload')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <div class="form-text">Format: PDF, JPG, JPEG, PNG (Max: 2MB) - Opsional</div>
                                    </div>
                                </div>
                                <!--end::Input group-->

                            </div>
                            <!--end::Card body-->

                            <!--begin::Actions-->
                            <div class="card-footer d-flex justify-content-end py-6 px-9">
                                <a href="{{ route('dashboard.admin') }}" class="btn btn-light btn-active-light-primary me-2">
                                    Batal
                                </a>
                                <button type="submit" class="btn btn-primary" id="kt_wfh_submit">
                                    <span class="indicator-label">Submit</span>
                                    <span class="indicator-progress">Memproses...
                                        <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                                    </span>
                                </button>
                            </div>
                            <!--end::Actions-->
                        </form>
                    </div>
                </div>
                <!--end::Form-->

                <!--begin::Info Card-->
                <div class="col-xl-4">
                    <div class="card mb-5 mb-xl-10">
                        <div class="card-header border-0">
                            <div class="card-title">
                                <h3 class="fw-bold m-0">Informasi</h3>
                            </div>
                        </div>

                        <div class="card-body pt-2">
                            <!--begin::Info -->
                            <div class="mb-7">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="ki-duotone ki-calendar fs-2x text-primary me-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    <div class="d-flex flex-column">
                                        <span class="text-gray-800 fw-bold fs-6">
                                            Tanggal WFH
                                        </span>
                                        <span class="text-gray-600 fw-semibold fs-7">
                                            {{ date('d F Y') }} (Hari Ini)
                                        </span>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center mb-3">
                                    <i class="ki-duotone ki-profile-user fs-2x text-success me-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                        <span class="path4"></span>
                                    </i>
                                    <div class="d-flex flex-column">
                                        <span class="text-gray-800 fw-bold fs-6">
                                            Diajukan Oleh
                                        </span>
                                        <span class="text-gray-600 fw-semibold fs-7">
                                            {{ $karyawan->nama_lengkap ?? Auth::user()->name }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <!--end::Info -->

                          
                            <!--begin::Data Atasan-->
                            @if($atasan)
                            <div class="mb-7">
                                <h5 class="mb-4">Atasan :</h5>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="symbol symbol-50px me-3">
                                        <div class="symbol-label fs-3 bg-light-success text-success">
                                            {{ substr($atasan->nama_lengkap, 0, 1) }}
                                        </div>
                                    </div>
                                    <div class="d-flex flex-column">
                                        <span class="text-gray-800 fw-bold text-hover-primary fs-6">
                                            {{ $atasan->nama_lengkap }}
                                        </span>
                                        <span class="text-gray-400 fw-semibold d-block fs-7">
                                            NIK: {{ $atasan->nik }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            @else
                            <div class="alert alert-warning d-flex align-items-center p-5">
                                <i class="ki-duotone ki-shield-cross fs-2hx text-warning me-4">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                </i>
                                <div class="d-flex flex-column">
                                    <span>Anda belum memiliki atasan. Hubungi admin untuk pengaturan.</span>
                                </div>
                            </div>
                            @endif
                            <!--end::Data Atasan-->

                        </div>
                    </div>
                </div>
                <!--end::Info Card-->
            </div>

        </div>
    </div>
    <!--end::Content-->
</div>
<!--end::Content wrapper-->
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Form submit handler
    $('#kt_form_wfh').on('submit', function() {
        var submitButton = $('#kt_wfh_submit');
        submitButton.attr('data-kt-indicator', 'on');
        submitButton.prop('disabled', true);
    });

    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();

    // Counter karakter untuk alasan
    $('textarea[name="alasan"]').on('input', function() {
        var length = $(this).val().length;
        var maxLength = 500;
        var minLength = 10;
        
        if (length < minLength) {
            $(this).next('.form-text').html(`Minimal 10 karakter, maksimal 500 karakter. Saat ini: ${length} karakter`);
        } else if (length > maxLength) {
            $(this).val($(this).val().substring(0, maxLength));
            $(this).next('.form-text').html(`Maksimal 500 karakter tercapai`);
        } else {
            $(this).next('.form-text').html(`Minimal 10 karakter, maksimal 500 karakter. Saat ini: ${length} karakter`);
        }
    });

    // Validasi file upload
    $('input[name="upload"]').on('change', function() {
        var file = this.files[0];
        if (file) {
            var fileSize = file.size / 1024 / 1024; // dalam MB
            var allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
            
            if (!allowedTypes.includes(file.type)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Format File Tidak Valid',
                    text: 'Hanya file PDF, JPG, JPEG, dan PNG yang diperbolehkan',
                });
                $(this).val('');
                return;
            }
            
            if (fileSize > 2) {
                Swal.fire({
                    icon: 'error',
                    title: 'Ukuran File Terlalu Besar',
                    text: 'Ukuran file maksimal 2MB',
                });
                $(this).val('');
                return;
            }
        }
    });
});
</script>
@endpush
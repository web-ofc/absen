@extends('layouts.master')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/style.css">
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="d-flex flex-stack">
            <!--begin::Page title-->
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    @if($isAdmin)
                        Manajemen Kesehatan
                    @else
                        Data Kesehatan Saya
                    @endif
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        @if($isAdmin)
                            Data Kesehatan Karyawan
                        @else
                            Riwayat Pemeriksaan Kesehatan
                        @endif
                    </li>
                </ul>
            </div>
            <!--end::Page title-->
            
            <!--begin::Actions (ADMIN ONLY)-->
            @if($isAdmin)
            <div class="d-flex align-items-center gap-2 gap-lg-3">
                <button type="button" class="btn btn-sm btn-light-success" data-bs-toggle="modal" data-bs-target="#modalImport">
                    <i class="ki-outline ki-file-up fs-3"></i>
                    Import Excel
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalKesehatan" id="btnTambah">
                    <i class="ki-outline ki-plus fs-3"></i>
                    Tambah Data
                </button>
            </div>
            @endif
            <!--end::Actions-->
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="">
            
             <!--begin::Card User Info (USER ONLY)-->
            @if(!$isAdmin && auth()->user()->karyawan)
            <div class="card mb-5">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!--begin::Icon-->
                        <div class="symbol symbol-circle symbol-50px me-5">
                            <div class="symbol-label fs-2 fw-bold text-primary bg-light-primary">
                                {{ strtoupper(substr(auth()->user()->karyawan->nama_lengkap, 0, 1)) }}
                            </div>
                        </div>
                        <!--end::Icon-->
                        
                        <!--begin::Info-->
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center mb-2">
                                <span class="text-gray-900 fw-bold fs-4 me-3">{{ auth()->user()->karyawan->nama_lengkap }}</span>
                                @if(auth()->user()->karyawan->jenis_kelamin)
                                    @if(auth()->user()->karyawan->jenis_kelamin === 'L')
                                        <span class="badge badge-light-primary">Laki-laki</span>
                                    @else
                                        <span class="badge badge-light-danger">Perempuan</span>
                                    @endif
                                @endif
                            </div>
                            <div class="d-flex flex-wrap">
                                @if(auth()->user()->karyawan->tempat_tanggal_lahir)
                                    @php
                                        $ttl = auth()->user()->karyawan->tempat_tanggal_lahir;
                                        $parts = explode(', ', $ttl);
                                        $usia = '-';
                                        
                                        if (count($parts) >= 2) {
                                            $tanggalLahir = trim($parts[1]);
                                            try {
                                                $birthDate = \Carbon\Carbon::parse($tanggalLahir);
                                                $now = \Carbon\Carbon::now();
                                                
                                                $years = $now->diffInYears($birthDate);
                                                $months = $now->copy()->subYears($years)->diffInMonths($birthDate);
                                                $days = $now->copy()->subYears($years)->subMonths($months)->diffInDays($birthDate);
                                                
                                                $usia = "{$years} tahun {$months} bulan {$days} hari";
                                            } catch (\Exception $e) {
                                                $usia = '-';
                                            }
                                        }
                                    @endphp
                                    <span class="text-gray-600 fs-6">
                                        <i class="ki-outline ki-calendar fs-5 text-primary me-1"></i>
                                        Usia: <span class="fw-semibold text-gray-800">{{ $usia }}</span>
                                    </span>
                                @endif
                                
                                @if(auth()->user()->karyawan->gol_darah)
                                    <span class="text-gray-600 fs-6 ms-5">
                                        <i class="ki-outline ki-drop fs-5 text-danger me-1"></i>
                                        Gol. Darah: <span class="fw-semibold text-gray-800">{{ auth()->user()->karyawan->gol_darah }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <!--end::Info-->
                    </div>
                </div>
            </div>
            @endif
            <!--end::Card User Info-->
            <!--begin::Card Pending (ADMIN ONLY)-->
            @if($isAdmin)
            <div class="card mb-5" style="display: {{ $pendingCount > 0 ? 'block' : 'none' }};">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bold fs-3 mb-1">Data Pending</span>
                            <span class="text-muted mt-1 fw-semibold fs-7">
                                <span id="pendingCount">{{ $pendingCount }}</span> data menunggu approval
                            </span>
                        </h3>
                    </div>
                    <div class="card-toolbar">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <!-- Search Pending -->
                            <div class="position-relative">
                                <i class="ki-outline ki-magnifier fs-3 position-absolute ms-5" style="top: 50%; transform: translateY(-50%);"></i>
                                <input type="text" id="searchPending" class="form-control form-control-solid w-250px ps-13" placeholder="Cari..." />
                            </div>
                            
                            <!-- Release Selected Button -->
                            <button type="button" class="btn btn-success" id="btnReleaseSelected" style="display: none;">
                                <i class="ki-outline ki-check-circle fs-2"></i>
                                Release (<span id="selectedCount">0</span>)
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body py-4">
                    <div class="table-responsive">
                        <table class="table align-middle table-bordered fs-6 gy-5" id="kt_table_pending">
                            <thead>
                                <!-- Row 1: Main Headers -->
                                <tr class="text-center text-muted fw-bold fs-7 text-uppercase gs-0 bg-light">
                                    <th rowspan="2" class="w-10px align-middle border">
                                        <div class="form-check form-check-sm form-check-custom form-check-solid">
                                            <input class="form-check-input" type="checkbox" id="checkAllPending" />
                                        </div>
                                    </th>
                                    <th rowspan="2" class="min-w-50px align-middle border">No</th>
                                    <th rowspan="2" class="min-w-150px align-middle border">Nama Karyawan</th>
                                    <th rowspan="2" class="min-w-80px align-middle border">Gol. Darah</th>
                                    <th rowspan="2" class="min-w-100px align-middle border">Batch</th>
                                    <th rowspan="2" class="min-w-100px align-middle border">Periode<br>(MM/YYYY)</th>
                                    <th rowspan="2" class="min-w-120px align-middle border">Tgl Periksa<br>(DD/MM/YYYY)</th>
                                    <th rowspan="2" class="min-w-100px align-middle border">Berat Badan<br>(kg)</th>
                                    <th class="min-w-120px border">Tensi Darah</th>
                                    <th colspan="2" class="min-w-200px border">Gula Darah</th>
                                    <th class="min-w-100px border">Asam Urat</th>
                                    <th class="min-w-100px border">Kolestrol</th>
                                    <th rowspan="2" class="min-w-100px align-middle border">Actions</th>
                                </tr>
                                
                               <!-- Row 2: Himbauan -->
                                <tr class="text-center text-muted fw-semibold fs-8 gs-0" style="font-size: 0.75rem;">
                                    <th class="border text-wrap" style="font-weight: normal;">
                                        <div class="text-center">Normal: ≤ 120/80 mmHg</div>
                                        <div class="text-center">Pra Hiper: 120-129/80</div>
                                        <div class="text-center">Hiper 1: 130-139/80-90</div>
                                        <div class="text-center">Hiper 2: ≥140/90</div>
                                    </th>
                                    <th class="border text-wrap" style="font-weight: normal;">
                                        <div class="text-center">A. Puasa: 70-110 mg/dl</div>
                                        <div class="text-center">B. 2jam Sesudah Makan</div>
                                        <div class="text-center">110/150 mg/dl</div>
                                        <div class="text-center">C. Acak: 70-125 mg/dl</div>
                                    </th>
                                    <th class="border" style="font-weight: normal;">
                                        <div class="text-center">Nilai</div>
                                        <div class="text-center">(mg/dL)</div>
                                    </th>
                                    <th class="border text-wrap" style="font-weight: normal;">
                                        <div class="text-center">L: ≤ 7mg/dl</div>
                                        <div class="text-center">P: ≤ 5mg/dl</div>
                                    </th>
                                    <th class="border" style="font-weight: normal;">≤ 200 mg/dl</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold text-center"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
            <!--end::Card Pending-->

            <!--begin::Card Released-->
            <div class="card">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bold fs-3 mb-1">
                                @if($isAdmin)
                                    Data Released
                                @else
                                    Riwayat Pemeriksaan
                                @endif
                            </span>
                            <span class="text-muted mt-1 fw-semibold fs-7">
                                @if($isAdmin)
                                    Data kesehatan yang sudah dirilis
                                @else
                                    Data pemeriksaan kesehatan Anda
                                @endif
                            </span>
                        </h3>
                    </div>
                    <div class="card-toolbar">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <!-- Search Released -->
                            <div class="position-relative">
                                <i class="ki-outline ki-magnifier fs-3 position-absolute ms-5" style="top: 50%; transform: translateY(-50%);"></i>
                                <input type="text" id="searchReleased" class="form-control form-control-solid w-250px ps-13" placeholder="Cari..." />
                            </div>
                            
                            <!-- Filter Periode -->
                            <div class="position-relative">
                                <input type="text" id="filterPeriode" class="form-control form-control-solid w-180px" placeholder="Filter Periode" />
                            </div>
                            
                            <!-- Filter Golongan Darah (ADMIN ONLY) -->
                            @if($isAdmin)
                            <select class="form-select form-select-solid w-150px" id="filterGolDarah" data-control="select2" data-placeholder="Gol. Darah" data-allow-clear="true">
                                <option></option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="AB">AB</option>
                                <option value="O">O</option>
                                <option value="A+">A+</option>
                                <option value="B+">B+</option>
                                <option value="AB+">AB+</option>
                                <option value="O+">O+</option>
                                <option value="A-">A-</option>
                                <option value="B-">B-</option>
                                <option value="AB-">AB-</option>
                                <option value="O-">O-</option>
                            </select>
                            @endif
                            
                            <!-- Reset Filter -->
                            <button type="button" class="btn btn-light-primary btn-sm" id="btnResetFilter">
                                <i class="ki-outline ki-arrows-circle fs-5"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body py-4">
                    <div class="table-responsive">
                        <table class="table align-middle table-bordered fs-6 gy-5" id="kt_table_released">
                            <thead>
                                <!-- Row 1: Main Headers -->
                                <tr class="text-center text-muted fw-bold fs-7 text-uppercase gs-0 bg-light">
                                    <th rowspan="2" class="min-w-50px align-middle border">No</th>
                                    @if($isAdmin)
                                    <th rowspan="2" class="min-w-150px align-middle border">Nama Karyawan</th>
                                    <th rowspan="2" class="min-w-80px align-middle border">Gol. Darah</th>
                                    <th rowspan="2" class="min-w-80px align-middle border">JK</th>
                                    <th rowspan="2" class="min-w-100px align-middle border">Usia</th>
                                    @endif
                                    <th rowspan="2" class="min-w-100px align-middle border">Batch</th>
                                    <th rowspan="2" class="min-w-100px align-middle border">Periode<br>(MM/YYYY)</th>
                                    <th rowspan="2" class="min-w-120px align-middle border">Tgl Periksa<br>(DD/MM/YYYY)</th>
                                    <th rowspan="2" class="min-w-100px align-middle border">Berat Badan<br>(kg)</th>
                                    <th class="min-w-120px border">Tensi Darah</th>
                                    <th colspan="2" class="min-w-200px border">Gula Darah</th>
                                    <th class="min-w-100px border">Asam Urat</th>
                                    <th class="min-w-100px border">Kolestrol</th>
                                    @if($isAdmin)
                                    <th rowspan="2" class="min-w-100px align-middle border">Actions</th>
                                    @endif
                                </tr>
                                
                                <!-- Row 2: Himbauan -->
                                <tr class="text-center text-muted fw-semibold fs-8 gs-0" style="font-size: 0.75rem;">
                                    <th class="border text-wrap" style="font-weight: normal;">
                                        <div class="text-center">Normal: ≤ 120/80 mmHg</div>
                                        <div class="text-center">Pra Hiper: 120-129/80</div>
                                        <div class="text-center">Hiper 1: 130-139/80-90</div>
                                        <div class="text-center">Hiper 2: ≥140/90</div>
                                    </th>
                                    <th class="border text-wrap" style="font-weight: normal;">
                                        <div class="text-center">A. Puasa: 70-110 mg/dl</div>
                                        <div class="text-center">B. 2jam Sesudah Makan</div>
                                        <div class="text-center">110/150 mg/dl</div>
                                        <div class="text-center">C. Acak: 70-125 mg/dl</div>
                                    </th>
                                    <th class="border" style="font-weight: normal;">
                                        <div class="text-center">Nilai</div>
                                        <div class="text-center">(mg/dL)</div>
                                    </th>
                                    <th class="border text-wrap" style="font-weight: normal;">
                                        <div class="text-center">L: ≤ 7mg/dl</div>
                                        <div class="text-center">P: ≤ 5mg/dl</div>
                                    </th>
                                    <th class="border" style="font-weight: normal;">≤ 200 mg/dl</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold text-center"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!--end::Card Released-->
        </div>
    </div>
    <!--end::Content-->
</div>

<!--begin::Modal Import (ADMIN ONLY)-->
@if($isAdmin)
<div class="modal fade" id="modalImport" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Import Data Kesehatan</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-outline ki-cross fs-1"></i>
                </div>
            </div>
            <form id="formImport" enctype="multipart/form-data">
                @csrf
                <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                    <div class="notice d-flex bg-light-primary rounded border-primary border border-dashed mb-9 p-6">
                        <i class="ki-outline ki-information fs-2tx text-primary me-4"></i>
                        <div class="d-flex flex-stack flex-grow-1">
                            <div class="fw-semibold">
                                <h4 class="text-gray-900 fw-bold">Petunjuk Import</h4>
                                <div class="fs-6 text-gray-700">
                                    1. Download template Excel<br>
                                    2. Isi data di Sheet 2<br>
                                    3. Data akan masuk sebagai "Pending"<br>
                                    4. Release untuk aktivasi data
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-10">
                        <a href="{{ route('kesehatan.download-template') }}" class="btn btn-light-primary w-100">
                            <i class="ki-outline ki-file-down fs-2"></i>
                            Download Template Excel
                        </a>
                    </div>
                    <div class="mb-5">
                        <label class="required form-label">Upload File Excel</label>
                        <input type="file" class="form-control form-control-solid" name="file" id="fileImport" accept=".xlsx,.xls" />
                        <div class="form-text">Format: .xlsx atau .xls (Max: 5MB)</div>
                        <div class="invalid-feedback" id="error-file"></div>
                    </div>
                </div>
                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitImport">
                        <span class="indicator-label">
                            <i class="ki-outline ki-file-up fs-2"></i> Import Data
                        </span>
                        <span class="indicator-progress">Importing...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
<!--end::Modal Import-->

<!--begin::Modal Form Data (ADMIN ONLY)-->
@if($isAdmin)
<div class="modal fade" id="modalKesehatan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modalTitle">Tambah Data Kesehatan</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-outline ki-cross fs-1"></i>
                </div>
            </div>
            <form id="formKesehatan">
                @csrf
                <input type="hidden" id="kesehatan_id" name="kesehatan_id">
                <input type="hidden" id="form_method" name="_method" value="POST">
                <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                    <div class="row mb-5">
                        <div class="col-md-6">
                            <label class="required form-label">Karyawan</label>
                            <select class="form-select form-select-solid" name="karyawan_id" id="karyawan_id" data-control="select2" data-placeholder="Pilih Karyawan" data-dropdown-parent="#modalKesehatan">
                                <option></option>
                                @foreach($karyawans as $karyawan)
                                    <option value="{{ $karyawan->id }}">{{ $karyawan->nama_lengkap }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-karyawan_id"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Batch</label>
                            <input type="text" class="form-control form-control-solid" name="batch" id="batch" placeholder="Masukkan batch" />
                            <div class="invalid-feedback" id="error-batch"></div>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <div class="col-md-6">
                            <label class="form-label">Periode</label>
                            <input type="text" class="form-control form-control-solid" name="periode" id="periode" placeholder="Pilih bulan & tahun" />
                            <input type="hidden" id="periode_hidden" name="periode_value" />
                            <div class="invalid-feedback" id="error-periode"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="required form-label">Tanggal Periksa</label>
                            <input type="date" class="form-control form-control-solid" name="tanggal_periksa" id="tanggal_periksa" />
                            <div class="invalid-feedback" id="error-tanggal_periksa"></div>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <div class="col-md-6">
                            <label class="form-label">Berat Badan (kg)</label>
                            <input type="number" step="0.01" class="form-control form-control-solid" name="berat_badan" id="berat_badan" placeholder="0.00" />
                            <div class="invalid-feedback" id="error-berat_badan"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tensi Darah (mmHg)</label>
                            <input type="text" class="form-control form-control-solid" name="tensi_darah" id="tensi_darah" placeholder="120/80" />
                            <div class="invalid-feedback" id="error-tensi_darah"></div>
                        </div>
                    </div>
                    <div class="row mb-5">
                        <div class="row mb-5">
                            <div class="col-md-6">
                                <label class="form-label">Option Gula Darah</label>
                                <select class="form-select form-select-solid" name="option_guladarah" id="option_guladarah">
                                    <option value="">Pilih Option</option>
                                    <option value="A">A - Puasa</option>
                                    <option value="B">B - 2jam Sesudah Makan</option>
                                    <option value="C">C - Acak</option>
                                </select>
                                <div class="invalid-feedback" id="error-option_guladarah"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Gula Darah (mg/dL)</label>
                                <input type="text" class="form-control form-control-solid" name="gula_darah" id="gula_darah" placeholder="70-110" />
                                <div class="invalid-feedback" id="error-gula_darah"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Asam Urat (mg/dL)</label>
                            <input type="text" class="form-control form-control-solid" name="asam_urat" id="asam_urat" placeholder="≤7" />
                            <div class="invalid-feedback" id="error-asam_urat"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kolestrol (mg/dL)</label>
                            <input type="text" class="form-control form-control-solid" name="kolestrol" id="kolestrol" placeholder="≤200" />
                            <div class="invalid-feedback" id="error-kolestrol"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmit">
                        <span class="indicator-label">Simpan</span>
                        <span class="indicator-progress">Please wait...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
<!--end::Modal Form Data-->
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/index.js"></script>

<script>
"use strict";

var KTKesehatanList = function() {
    var dtPending, dtReleased;
    var filterPeriodeInstance, periodeModalInstance;
    var selectedIds = [];
    var isAdmin = {{ $isAdmin ? 'true' : 'false' }};

    // Init Pending Table (ADMIN ONLY)
    var initPendingTable = function() {
        if (!isAdmin) return;
        
        dtPending = $("#kt_table_pending").DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            ajax: {
                url: "{{ route('kesehatan.data') }}",
                type: "GET",
                data: function(d) {
                    d.status = 0;
                }
            },
            columns: [
                { data: 'checkbox', orderable: false, searchable: false },
                { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'nama_karyawan', name: 'karyawan.nama_lengkap' },
                { data: 'gol_darah', name: 'karyawan.gol_darah' },
                { data: 'batch', name: 'batch' },
                { data: 'periode_formatted', name: 'periode' },
                { data: 'tanggal_periksa_formatted', name: 'tanggal_periksa' },
                { 
                    data: 'berat_badan',
                    render: function(data) { return data ? data + ' kg' : '-'; }
                },
                { data: 'tensi_darah' },
                { 
                    data: 'option_guladarah', 
                    name: 'option_guladarah',
                    orderable: false 
                },  // ✅ TAMBAH INI
                { data: 'gula_darah' },
                { data: 'asam_urat' },
                { data: 'kolestrol' },
                { data: 'action', orderable: false, searchable: false }
            ],
            order: [[6, 'desc']],
            columnDefs: [
                { targets: [0, 1], className: 'text-center' },
                { targets: -1, className: 'text-end' }
            ],
            dom: '<"table-responsive"t><"row"<"col-sm-12 col-md-5 d-flex align-items-center justify-content-center justify-content-md-start"li><"col-sm-12 col-md-7 d-flex align-items-center justify-content-center justify-content-md-end"p>>',
            drawCallback: function() {
                updatePendingCount();
                updateSelectedIds();
            }
        });

        $('#searchPending').on('keyup', function() {
            dtPending.search(this.value).draw();
        });
    }

    // Init Released Table
    var initReleasedTable = function() {
        var columns = [];
        
        // Build columns dynamically based on role
        columns.push({ data: 'DT_RowIndex', orderable: false, searchable: false });
        
        if (isAdmin) {
            columns.push({ data: 'nama_karyawan', name: 'karyawan.nama_lengkap' });
            columns.push({ data: 'gol_darah', name: 'karyawan.gol_darah' });
            columns.push({ 
                data: 'jenis_kelamin',
                render: function(data) {
                    if(data === 'L') return '<span class="badge badge-light-primary">L</span>';
                    if(data === 'P') return '<span class="badge badge-light-danger">P</span>';
                    return '-';
                }
            });
            columns.push({ data: 'usia', orderable: false, searchable: false });
        }
        
        columns.push({ data: 'batch', name: 'batch' });
        columns.push({ data: 'periode_formatted', name: 'periode' });
        columns.push({ data: 'tanggal_periksa_formatted', name: 'tanggal_periksa' });
        columns.push({ 
            data: 'berat_badan',
            render: function(data) { return data ? data + ' kg' : '-'; }
        });
        columns.push({ data: 'tensi_darah' });
        columns.push({ 
            data: 'option_guladarah', 
            name: 'option_guladarah',
            orderable: false 
        });
        columns.push({ data: 'gula_darah' });
        columns.push({ data: 'asam_urat' });
        columns.push({ data: 'kolestrol' });
        
        if (isAdmin) {
            columns.push({ data: 'action', orderable: false, searchable: false });
        }

        dtReleased = $("#kt_table_released").DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            ajax: {
                url: "{{ route('kesehatan.data') }}",
                type: "GET",
                data: function(d) {
                    d.status = 1;
                    d.periode = $('#filterPeriode').val();
                    if (isAdmin) {
                        d.gol_darah = $('#filterGolDarah').val();
                    }
                }
            },
            columns: columns,
            order: isAdmin ? [[7, 'desc']] : [[2, 'desc']],
            columnDefs: [
                { targets: 0, className: 'text-center' },
                { targets: -1, className: isAdmin ? 'text-end' : 'text-center' }
            ],
            dom: '<"table-responsive"t><"row"<"col-sm-12 col-md-5 d-flex align-items-center justify-content-center justify-content-md-start"li><"col-sm-12 col-md-7 d-flex align-items-center justify-content-center justify-content-md-end"p>>'
        });

        $('#searchReleased').on('keyup', function() {
            dtReleased.search(this.value).draw();
        });
    }

    var updatePendingCount = function() {
        if (!isAdmin) return;
        
        $.ajax({
            url: "{{ route('kesehatan.data') }}",
            type: "GET",
            data: { status: 0, length: 1 },
            success: function(response) {
                var count = response.recordsFiltered;
                $('#pendingCount').text(count);
                
                // Hide/show card berdasarkan count REALTIME
                var $cardPending = $('#kt_table_pending').closest('.card');
                if (count === 0) {
                    $cardPending.slideUp(300);
                } else {
                    $cardPending.slideDown(300);
                }
            }
        });
    }

    var handleReleaseData = function() {
        if (!isAdmin) return;
        
        $('#btnReleaseSelected').on('click', function() {
            Swal.fire({
                title: "Release Data?",
                text: `${selectedIds.length} data akan dirilis`,
                icon: "question",
                showCancelButton: true,
                confirmButtonText: "Ya, Release!",
                cancelButtonText: "Batal",
                customClass: {
                    confirmButton: "btn btn-success",
                    cancelButton: "btn btn-secondary"
                }
            }).then(function(result) {
                if(result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('kesehatan/release') }}",
                        type: "POST",
                        data: { _token: "{{ csrf_token() }}", ids: selectedIds },
                        success: function(response) {
                            selectedIds = [];
                            $('#checkAllPending').prop('checked', false);
                            
                            // Reload tables
                            dtPending.ajax.reload(function() {
                                // Setelah reload, cek count lagi
                                updatePendingCount();
                            });
                            dtReleased.ajax.reload();
                            
                            Swal.fire({
                                text: response.message,
                                icon: "success",
                                confirmButtonText: "Ok",
                                customClass: { confirmButton: "btn btn-primary" }
                            });
                        }
                    });
                }
            });
        });
    }

    var initCheckboxHandlers = function() {
        if (!isAdmin) return;
        
        $('#checkAllPending').on('change', function() {
            $('.row-checkbox:visible').prop('checked', $(this).is(':checked'));
            updateSelectedIds();
        });

        $(document).on('change', '.row-checkbox', function() {
            updateSelectedIds();
        });
    }

    var updateSelectedIds = function() {
        if (!isAdmin) return;
        
        selectedIds = [];
        $('.row-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });
        $('#selectedCount').text(selectedIds.length);
        $('#btnReleaseSelected').toggle(selectedIds.length > 0);
    }

    
    var handleImport = function() {
        if (!isAdmin) return;
        
        $('#formImport').on('submit', function(e) {
            e.preventDefault();
            
            var btn = $('#btnSubmitImport');
            if (!$('#fileImport')[0].files.length) {
                Swal.fire({
                    text: "Pilih file Excel!",
                    icon: "warning",
                    confirmButtonText: "Ok",
                    customClass: { confirmButton: "btn btn-primary" }
                });
                return;
            }

            btn.attr('data-kt-indicator', 'on').prop('disabled', true);

            $.ajax({
                url: "{{ route('kesehatan.import') }}",
                type: "POST",
                data: new FormData(this),
                contentType: false,
                processData: false,
                success: function(response) {
                    btn.removeAttr('data-kt-indicator').prop('disabled', false);
                    $('#modalImport').modal('hide');
                    $('#formImport')[0].reset();
                    dtPending.ajax.reload();
                    
                    Swal.fire({
                        title: "Import Berhasil!",
                        text: response.message,
                        icon: "success",
                        confirmButtonText: "Ok",
                        customClass: { confirmButton: "btn btn-primary" }
                    });
                },
                error: function(xhr) {
                    btn.removeAttr('data-kt-indicator').prop('disabled', false);
                    Swal.fire({
                        text: xhr.responseJSON?.message || "Terjadi kesalahan!",
                        icon: "error",
                        confirmButtonText: "Ok",
                        customClass: { confirmButton: "btn btn-primary" }
                    });
                }
            });
        });
    }

    var initDatePickers = function() {
        filterPeriodeInstance = flatpickr("#filterPeriode", {
            plugins: [new monthSelectPlugin({ shorthand: true, dateFormat: "m/Y", altFormat: "F Y" })],
            onChange: function(selectedDates, dateStr) {
                dtReleased.ajax.reload();
            }
        });

        if (isAdmin) {
            periodeModalInstance = flatpickr("#periode", {
                plugins: [new monthSelectPlugin({ shorthand: true, dateFormat: "m/Y", altFormat: "F Y" })],
                onChange: function(selectedDates, dateStr) {
                    if (selectedDates.length > 0) {
                        $('#periode_hidden').val(flatpickr.formatDate(selectedDates[0], "Y-m-d"));
                    }
                }
            });
        }
    }

    var initFilters = function() {
        if (isAdmin) {
            $('#filterGolDarah').on('change', function() {
                dtReleased.ajax.reload();
            });
        }

        $('#btnResetFilter').on('click', function() {
            $('#filterPeriode').val('');
            if (isAdmin) {
                $('#filterGolDarah').val('').trigger('change');
            }
            if (filterPeriodeInstance) filterPeriodeInstance.clear();
            dtReleased.ajax.reload();
        });
    }

    var handleFormSubmit = function() {
        if (!isAdmin) return;
        
        $('#formKesehatan').on('submit', function(e) {
            e.preventDefault();
            
            var btn = $('#btnSubmit');
            var id = $('#kesehatan_id').val();
            var url = id ? "{{ url('manage-kesehatan') }}/" + id : "{{ route('manage-kesehatan.store') }}";
            var method = id ? 'PUT' : 'POST';

            // Clear previous errors
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');

            btn.attr('data-kt-indicator', 'on').prop('disabled', true);

            var formData = {
                _token: "{{ csrf_token() }}",
                karyawan_id: $('#karyawan_id').val(),
                batch: $('#batch').val(),
                periode: $('#periode_hidden').val() || $('#periode').val(),
                tanggal_periksa: $('#tanggal_periksa').val(),
                berat_badan: $('#berat_badan').val(),
                tensi_darah: $('#tensi_darah').val(),
                gula_darah: $('#gula_darah').val(),
                option_guladarah: $('#option_guladarah').val(),
                asam_urat: $('#asam_urat').val(),
                kolestrol: $('#kolestrol').val()
            };

            if (method === 'PUT') {
                formData._method = 'PUT';
            }

            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                success: function(response) {
                    btn.removeAttr('data-kt-indicator').prop('disabled', false);
                    $('#modalKesehatan').modal('hide');
                    $('#formKesehatan')[0].reset();
                    
                    if (dtPending) dtPending.ajax.reload();
                    dtReleased.ajax.reload();

                    Swal.fire({
                        text: response.message,
                        icon: "success",
                        confirmButtonText: "Ok",
                        customClass: { confirmButton: "btn btn-primary" }
                    });
                },
                error: function(xhr) {
                    btn.removeAttr('data-kt-indicator').prop('disabled', false);
                    
                    if (xhr.status === 422) {
                        var errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, value) {
                            $('#' + key).addClass('is-invalid');
                            $('#error-' + key).text(value[0]);
                        });
                    } else {
                        Swal.fire({
                            text: xhr.responseJSON?.message || "Terjadi kesalahan!",
                            icon: "error",
                            confirmButtonText: "Ok",
                            customClass: { confirmButton: "btn btn-primary" }
                        });
                    }
                }
            });
        });
    }

    var handleEditClick = function() {
        if (!isAdmin) return;
        
        $(document).on('click', '.btn-edit', function() {
            var id = $(this).data('id');
            
            $('#modalTitle').text('Edit Data Kesehatan');
            $('#kesehatan_id').val(id);
            $('#form_method').val('PUT');

            $.ajax({
                url: "{{ url('manage-kesehatan') }}/" + id + "/edit",
                type: "GET",
                success: function(response) {
                    var data = response.data;
                    
                    $('#karyawan_id').val(data.karyawan_id).trigger('change');
                    $('#batch').val(data.batch);
                    $('#tanggal_periksa').val(data.tanggal_periksa);
                    $('#berat_badan').val(data.berat_badan);
                    $('#tensi_darah').val(data.tensi_darah);
                    $('#gula_darah').val(data.gula_darah);
                    $('#option_guladarah').val(data.option_guladarah);
                    $('#asam_urat').val(data.asam_urat);
                    $('#kolestrol').val(data.kolestrol);

                    if (data.periode) {
                        var periodeDate = new Date(data.periode);
                        var month = String(periodeDate.getMonth() + 1).padStart(2, '0');
                        var year = periodeDate.getFullYear();
                        
                        if (periodeModalInstance) {
                            periodeModalInstance.setDate(periodeDate, false);
                        }
                        $('#periode').val(month + '/' + year);
                        $('#periode_hidden').val(data.periode);
                    }
                }
            });
        });
    }

    var handleDeleteClick = function() {
        if (!isAdmin) return;
        
        $(document).on('click', '.btn-delete', function() {
            var id = $(this).data('id');
            
            Swal.fire({
                title: "Hapus Data?",
                text: "Data yang dihapus tidak dapat dikembalikan!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Ya, Hapus!",
                cancelButtonText: "Batal",
                customClass: {
                    confirmButton: "btn btn-danger",
                    cancelButton: "btn btn-secondary"
                }
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('manage-kesehatan') }}/" + id,
                        type: "POST",
                        data: {
                            _token: "{{ csrf_token() }}",
                            _method: "DELETE"
                        },
                        success: function(response) {
                            if (dtPending) dtPending.ajax.reload();
                            dtReleased.ajax.reload();
                            
                            Swal.fire({
                                text: response.message,
                                icon: "success",
                                confirmButtonText: "Ok",
                                customClass: { confirmButton: "btn btn-primary" }
                            });
                        },
                        error: function(xhr) {
                            Swal.fire({
                                text: xhr.responseJSON?.message || "Terjadi kesalahan!",
                                icon: "error",
                                confirmButtonText: "Ok",
                                customClass: { confirmButton: "btn btn-primary" }
                            });
                        }
                    });
                }
            });
        });
    }

    var handleModalReset = function() {
        if (!isAdmin) return;
        
        $('#btnTambah').on('click', function() {
            $('#modalTitle').text('Tambah Data Kesehatan');
            $('#formKesehatan')[0].reset();
            $('#kesehatan_id').val('');
            $('#form_method').val('POST');
            $('#periode_hidden').val('');
            
            if (periodeModalInstance) {
                periodeModalInstance.clear();
            }
            
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            
            $('#karyawan_id').val('').trigger('change');
        });

        $('#modalKesehatan').on('hidden.bs.modal', function() {
            $('#formKesehatan')[0].reset();
            $('#kesehatan_id').val('');
            $('#form_method').val('POST');
            $('#periode_hidden').val('');
            
            if (periodeModalInstance) {
                periodeModalInstance.clear();
            }
            
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');
        });
    }

    return {
        init: function() {
            initDatePickers();
            
            if (isAdmin) {
                initPendingTable();
                initCheckboxHandlers();
                handleReleaseData();
                handleImport();
                handleFormSubmit();
                handleEditClick();
                handleDeleteClick();
                handleModalReset();
            }
            
            initReleasedTable();
            initFilters();
        }
    };
}();

// Initialize on document ready
$(document).ready(function() {
    KTKesehatanList.init();
});
</script>
@endpush
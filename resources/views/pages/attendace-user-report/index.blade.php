@extends('layouts.master')

@section('title', 'Riwayat Kehadiran')

@push('css')
<link href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
@endpush

@section('content')
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0">
                    Riwayat Kehadiran
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-400 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Kehadiran</li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-400 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Riwayat</li>
                </ul>
            </div>
        </div>
    </div>
    <!--end::Toolbar-->
    
    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class=" ">
            
            <!--begin::Row-->
            <div class="row g-5 g-xl-10 mb-5 mb-xl-10">
                <!--begin::Col-->
               <div class="col-6 col-md-6 col-lg-6 col-xl-6 col-xxl-3 mb-md-5 mb-xl-10">
                    <div class="card card-flush h-100 bgi-no-repeat bgi-size-contain bgi-position-x-end mb-5 mb-xl-10" style="background-color: #F1416C;background-image:url('{{ asset('assets/media/patterns/vector-1.png') }}')">
                        <div class="card-header pt-5">
                            <div class="card-title d-flex flex-column">
                                <span class="fs-2hx fw-bold text-white me-2 lh-1 ls-n2">{{ $stats['total_attendance'] }}</span>
                                <span class="text-white opacity-75 pt-1 fw-semibold fs-6">Total Kehadiran</span>
                            </div>
                        </div>
                        <div class="card-body d-flex align-items-end pt-0">
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="d-flex justify-content-between fw-bold fs-6 text-white opacity-75 w-100 mt-auto mb-2">
                                    <span>Tahun {{ now()->year }}</span>
                                    <span>100%</span>
                                </div>
                                <div class="h-8px mx-3 w-100 bg-white bg-opacity-50 rounded">
                                    <div class="bg-white rounded h-8px" role="progressbar" style="width: 100%;" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Col-->
                
                <!--begin::Col-->
                <div class="col-6 col-md-6 col-lg-6 col-xl-6 col-xxl-3 mb-md-5 mb-xl-10">
                    <div class="card card-flush h-100 bgi-no-repeat bgi-size-contain bgi-position-x-end mb-5 mb-xl-10" style="background-color: #7239EA;background-image:url('{{ asset('assets/media/patterns/vector-2.png') }}')">
                        <div class="card-header pt-5">
                            <div class="card-title d-flex flex-column">
                                <span class="fs-2hx fw-bold text-white me-2 lh-1 ls-n2">{{ $stats['this_month'] }}</span>
                                <span class="text-white opacity-75 pt-1 fw-semibold fs-6">Bulan Ini</span>
                            </div>
                        </div>
                        <div class="card-body d-flex align-items-end pt-0">
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="d-flex justify-content-between fw-bold fs-6 text-white opacity-75 w-100 mt-auto mb-2">
                                    <span>{{ date('F Y') }}</span>
                                    <span>{{ number_format(($stats['this_month'] / max($stats['total_attendance'], 1)) * 100, 1) }}%</span>
                                </div>
                                <div class="h-8px mx-3 w-100 bg-white bg-opacity-50 rounded">
                                    <div class="bg-white rounded h-8px" role="progressbar" style="width: {{ ($stats['this_month'] / max($stats['total_attendance'], 1)) * 100 }}%;" aria-valuenow="{{ ($stats['this_month'] / max($stats['total_attendance'], 1)) * 100 }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Col-->
                
                <!--begin::Col-->
                <div class="col-6 col-md-6 col-lg-6 col-xl-6 col-xxl-3 mb-md-5 mb-xl-10">
                    <div class="card card-flush h-100 bgi-no-repeat bgi-size-contain bgi-position-x-end mb-5 mb-xl-10" style="background-color: #17C653;background-image:url('{{ asset('assets/media/patterns/vector-3.png') }}')">
                        <div class="card-header pt-5">
                            <div class="card-title d-flex flex-column">
                                <span class="fs-2hx fw-bold text-white me-2 lh-1 ls-n2">{{ $stats['completed'] }}</span>
                                <span class="text-white opacity-75 pt-1 fw-semibold fs-6">Selesai</span>
                            </div>
                        </div>
                        <div class="card-body d-flex align-items-end pt-0">
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="d-flex justify-content-between fw-bold fs-6 text-white opacity-75 w-100 mt-auto mb-2">
                                    <span>Check-in & Check-out</span>
                                    <span>{{ number_format(($stats['completed'] / max($stats['total_attendance'], 1)) * 100, 1) }}%</span>
                                </div>
                                <div class="h-8px mx-3 w-100 bg-white bg-opacity-50 rounded">
                                    <div class="bg-white rounded h-8px" role="progressbar" style="width: {{ ($stats['completed'] / max($stats['total_attendance'], 1)) * 100 }}%;" aria-valuenow="{{ ($stats['completed'] / max($stats['total_attendance'], 1)) * 100 }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Col-->
                
                <!--begin::Col-->
                <div class="col-6 col-md-6 col-lg-6 col-xl-6 col-xxl-3 mb-md-5 mb-xl-10">
                    <div class="card card-flush h-100 bgi-no-repeat bgi-size-contain bgi-position-x-end mb-5 mb-xl-10" style="background-color: #FFC700;background-image:url('{{ asset('assets/media/patterns/vector-4.png') }}')">
                        <div class="card-header pt-5">
                            <div class="card-title d-flex flex-column">
                                <span class="fs-2hx fw-bold text-white me-2 lh-1 ls-n2">{{ $stats['incomplete'] }}</span>
                                <span class="text-white opacity-75 pt-1 fw-semibold fs-6">Belum Selesai</span>
                            </div>
                        </div>
                        <div class="card-body d-flex align-items-end pt-0">
                            <div class="d-flex align-items-center flex-column mt-3 w-100">
                                <div class="d-flex justify-content-between fw-bold fs-6 text-white opacity-75 w-100 mt-auto mb-2">
                                    <span>Check-in saja</span>
                                    <span>{{ number_format(($stats['incomplete'] / max($stats['total_attendance'], 1)) * 100, 1) }}%</span>
                                </div>
                                <div class="h-8px mx-3 w-100 bg-white bg-opacity-50 rounded">
                                    <div class="bg-white rounded h-8px" role="progressbar" style="width: {{ ($stats['incomplete'] / max($stats['total_attendance'], 1)) * 100 }}%;" aria-valuenow="{{ ($stats['incomplete'] / max($stats['total_attendance'], 1)) * 100 }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Col-->
            </div>
            <!--end::Row-->
            
            <!--begin::Card-->
            <div class="card">
                <!--begin::Card header-->
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <div class="d-flex align-items-center position-relative my-1">
                            <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <input type="text" data-kt-attendance-table-filter="search" class="form-control form-control-solid w-250px ps-13" placeholder="Cari kehadiran..." />
                        </div>
                    </div>
                    
                    <div class="card-toolbar">
                        <div class="d-flex justify-content-end" data-kt-attendance-table-toolbar="base">
                            <!--begin::Filter-->
                            <button type="button" class="btn btn-light-primary me-3" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                                <i class="ki-duotone ki-filter fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Filter
                            </button>
                            <!--begin::Menu 1-->
                            <div class="menu menu-sub menu-sub-dropdown w-300px w-md-325px" data-kt-menu="true">
                                <div class="px-7 py-5">
                                    <div class="fs-5 text-dark fw-bold">Filter Options</div>
                                </div>
                                <div class="separator border-gray-200"></div>
                                <div class="px-7 py-5" data-kt-attendance-table-filter="form">
                                    <div class="mb-10">
                                        <label class="form-label fs-6 fw-semibold">Bulan:</label>
                                        <select class="form-select form-select-solid fw-bold" data-kt-select2="true" data-placeholder="Pilih bulan" data-allow-clear="true" data-kt-attendance-table-filter="month">
                                            <option></option>
                                            <option value="01">Januari</option>
                                            <option value="02">Februari</option>
                                            <option value="03">Maret</option>
                                            <option value="04">April</option>
                                            <option value="05">Mei</option>
                                            <option value="06">Juni</option>
                                            <option value="07">Juli</option>
                                            <option value="08">Agustus</option>
                                            <option value="09">September</option>
                                            <option value="10">Oktober</option>
                                            <option value="11">November</option>
                                            <option value="12">Desember</option>
                                        </select>
                                    </div>
                                    <div class="mb-10">
                                        <label class="form-label fs-6 fw-semibold">Status:</label>
                                        <select class="form-select form-select-solid fw-bold" data-kt-select2="true" data-placeholder="Pilih status" data-allow-clear="true" data-kt-attendance-table-filter="status">
                                            <option></option>
                                            <option value="completed">Selesai</option>
                                            <option value="incomplete">Belum Selesai</option>
                                        </select>
                                    </div>
                                    <div class="d-flex justify-content-end">
                                        <button type="reset" class="btn btn-light btn-active-light-primary fw-semibold me-2 px-6" data-kt-menu-dismiss="true" data-kt-attendance-table-filter="reset">Reset</button>
                                        <button type="submit" class="btn btn-primary fw-semibold px-6" data-kt-menu-dismiss="true" data-kt-attendance-table-filter="filter">Apply</button>
                                    </div>
                                </div>
                            </div>
                            <!--end::Menu 1-->
                            <!--end::Filter-->
                            
                            <!--begin::Export-->
                            {{-- <button type="button" class="btn btn-light-primary me-3" data-bs-toggle="modal" data-bs-target="#kt_modal_export_attendance">
                                <i class="ki-duotone ki-exit-up fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Export
                            </button> --}}
                            <!--end::Export-->
                        </div>
                    </div>
                </div>
                <!--end::Card header-->
                
                <!--begin::Card body-->
                <div class="card-body py-4">
                    {{-- ✅ TAMBAHKAN TABLE-RESPONSIVE WRAPPER --}}
                    <div class="table-responsive">
                        <!--begin::Table-->
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_attendance_table">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="w-10px pe-2">
                                        <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                                            <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#kt_attendance_table .form-check-input" value="1" />
                                        </div>
                                    </th>
                                    <th class="min-w-100px">Tanggal</th>
                                    <th class="min-w-80px">Hari</th>
                                    <th class="min-w-100px">Check-in</th>
                                    <th class="min-w-100px">Check-out</th>
                                    <th class="min-w-100px">Durasi</th>
                                    <th class="min-w-80px">Status</th>
                                    <th class="min-w-150px">Lokasi</th>
                                    <th class="min-w-80px">Foto Masuk</th>
                                    <th class="min-w-80px">Foto Keluar</th>
                                    <th class="min-w-80px">Note Late</th>
                                    <th class="text-end min-w-100px">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold">
                            </tbody>
                        </table>
                        <!--end::Table-->
                    </div>
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->
        </div>
    </div>
    <!--end::Content-->
</div>
<!--end::Content wrapper-->

{{-- ✅ SEMUA MODAL PINDAH KE SINI (DI LUAR STRUKTUR UTAMA) --}}

<!--begin::Modal - View Photo-->
<div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="photoModalTitle">Foto Kehadiran</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <div class="modal-body text-center">
                <img id="photoModalImage" src="" alt="Photo" class="img-fluid rounded" style="max-height: 400px;" />
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                <a id="downloadPhoto" href="" download class="btn btn-primary">Download</a>
            </div>
        </div>
    </div>
</div>
<!--end::Modal - View Photo-->

<!--begin::Modal - View Detail-->
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-800px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Detail Kehadiran</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <div class="modal-body">
                <div id="detailContent">
                    <!-- Content will be loaded here -->
                    <div class="d-flex justify-content-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<!--end::Modal - View Detail-->

<!--begin::Modal - Export-->
<div class="modal fade" id="kt_modal_export_attendance" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Export Data Kehadiran</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                <form id="kt_modal_export_attendance_form" class="form" action="#">
                    <div class="row mb-10">
                        <div class="col-lg-6">
                            <label class="fs-6 fw-semibold form-label mb-2">Dari Tanggal:</label>
                            <input class="form-control form-control-solid" placeholder="Pilih tanggal" name="date_from" type="date" />
                        </div>
                        <div class="col-lg-6">
                            <label class="fs-6 fw-semibold form-label mb-2">Sampai Tanggal:</label>
                            <input class="form-control form-control-solid" placeholder="Pilih tanggal" name="date_to" type="date" />
                        </div>
                    </div>
                    <div class="text-center">
                        <button type="reset" class="btn btn-light me-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="indicator-label">Export</span>
                            <span class="indicator-progress">Please wait...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!--end::Modal - Export-->
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script>
"use strict";

// Class definition
var KTAttendancesList = function () {
    // Define shared variables
    var table = document.getElementById('kt_attendance_table');
    var dt;
    var filterMonth;
    var filterStatus;

    // Private functions
    var initDatatable = function () {
        dt = $("#kt_attendance_table").DataTable({
            searchDelay: 500,
            processing: true,
            serverSide: true,
            stateSave: false, // ✅ UBAH jadi false
            ajax: {
                url: "{{ route('attendancereport.data') }}",
                type: "GET",
                data: function(d) { // ✅ TAMBAHKAN INI
                    d.month = filterMonth ? filterMonth.val() : '';
                    d.status = filterStatus ? filterStatus.val() : '';
                }
            },
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center'},
                {data: 'date', name: 'date'},
                {data: 'day', name: 'day'},
                {data: 'time_in_formatted', name: 'time_in'},
                {data: 'time_out_formatted', name: 'time_out'},
                {data: 'duration', name: 'duration', orderable: false},
                {data: 'status', name: 'status'},
                {data: 'location', name: 'location', orderable: false},
                {data: 'photo_in', name: 'photo_in', orderable: false, searchable: false},
                {data: 'photo_out', name: 'photo_out', orderable: false, searchable: false},
                {data: 'note_late', name: 'note_late'},
                {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end'},
            ],
            columnDefs: [
                {
                    targets: 0,
                    orderable: false,
                    render: function (data, type, row) {
                        return `
                            <div class="form-check form-check-sm form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" value="${row.id}" />
                            </div>`;
                    }
                }
            ],
            searching: false, // ✅ TAMBAHKAN INI karena pakai custom search
            initComplete: function() {
                // Custom search implementation
            }
        });

        dt.on('draw', function () {
            initToggleToolbar();
            handleDeleteRows();
            KTMenu.createInstances();
        });
    }

    // Search Datatable
    var handleSearchDatatable = function () {
        const filterSearch = document.querySelector('[data-kt-attendance-table-filter="search"]');
        
        let searchTimeout;
        filterSearch.addEventListener('keyup', function (e) {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                dt.search(e.target.value).draw();
            }, 500);
        });
    }

    // Filter functions
    var initFilter = function () {
        // Init select2
        filterMonth = $('[data-kt-attendance-table-filter="month"]');
        filterStatus = $('[data-kt-attendance-table-filter="status"]');

        // ✅ Filter datatable on submit
        var filterButton = document.querySelector('[data-kt-attendance-table-filter="filter"]');
        filterButton.addEventListener('click', function () {
            dt.ajax.reload(); // ✅ UBAH jadi ajax.reload()
        });

        // ✅ Reset filter
        var resetButton = document.querySelector('[data-kt-attendance-table-filter="reset"]');
        resetButton.addEventListener('click', function () {
            // Reset filter values
            filterMonth.val('').trigger('change');
            filterStatus.val('').trigger('change');

            // Reset datatable
            dt.ajax.reload(); // ✅ UBAH jadi ajax.reload()
        });
    }
    // Delete row function
    var handleDeleteRows = function () {
        // Select all delete buttons
        const deleteButtons = document.querySelectorAll('[data-kt-attendance-table-filter="delete_row"]');

        deleteButtons.forEach(d => {
            // Delete button on click
            d.addEventListener('click', function (e) {
                e.preventDefault();

                // Select parent row
                const parent = e.target.closest('tr');

                // Get attendance name
                const attendanceName = parent.querySelectorAll('td')[1].innerText;

                // SweetAlert2 pop up
                Swal.fire({
                    text: "Are you sure you want to delete " + attendanceName + "?",
                    icon: "warning",
                    showCancelButton: true,
                    buttonsStyling: false,
                    confirmButtonText: "Yes, delete!",
                    cancelButtonText: "No, cancel",
                    customClass: {
                        confirmButton: "btn fw-bold btn-danger",
                        cancelButton: "btn fw-bold btn-active-light-primary"
                    }
                }).then(function (result) {
                    if (result.value) {
                        // Simulate delete request
                        Swal.fire({
                            text: "You have deleted " + attendanceName + "!.",
                            icon: "success",
                            buttonsStyling: false,
                            confirmButtonText: "Ok, got it!",
                            customClass: {
                                confirmButton: "btn fw-bold btn-primary",
                            }
                        }).then(function () {
                            // Delete row data from server and re-draw datatable
                            dt.row($(parent)).remove().draw();
                        });
                    } else if (result.dismiss === 'cancel') {
                        Swal.fire({
                            text: attendanceName + " was not deleted.",
                            icon: "error",
                            buttonsStyling: false,
                            confirmButtonText: "Ok, got it!",
                            customClass: {
                                confirmButton: "btn fw-bold btn-primary",
                            }
                        });
                    }
                });
            })
        });
    }

    // Init toggle toolbar
    var initToggleToolbar = function () {
        // Toggle selected action toolbar
        var checkboxes = document.querySelectorAll('#kt_attendance_table [type="checkbox"]');

        // Select all checkboxes
        const allCheckboxes = document.querySelector('#kt_attendance_table [data-kt-check="true"]');
        allCheckboxes.addEventListener('change', function(e) {
            checkboxes.forEach(c => {
                c.checked = e.target.checked;
            });
        });
    }

    // Public methods
    return {
        init: function () {
            if (!table) {
                return;
            }

            initDatatable();
            handleSearchDatatable();
            initToggleToolbar();
            initFilter();
        }
    }
}();

// On document ready
KTUtil.onDOMContentLoaded(function () {
    KTAttendancesList.init();
});

// Global functions for modals
function showPhoto(photoUrl, title) {
    document.getElementById('photoModalTitle').textContent = title;
    document.getElementById('photoModalImage').src = photoUrl;
    document.getElementById('downloadPhoto').href = photoUrl;
}

function viewDetail(attendanceId) {
    // Show modal
    var modal = new bootstrap.Modal(document.getElementById('detailModal'));
    modal.show();
    
    // Reset content
    document.getElementById('detailContent').innerHTML = `
        <div class="d-flex justify-content-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
    
    // Fetch detail data
    fetch(`{{ url('attendance/user') }}/${attendanceId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const attendance = data.data;
                let content = `
                    <div class="row mb-7">
                        <div class="col-lg-6">
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Nama</label>
                                <div class="col-lg-8">
                                    <span class="fw-bold fs-6 text-gray-800">${attendance.user_name}</span>
                                </div>
                            </div>
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Tanggal</label>
                                <div class="col-lg-8 fv-row">
                                    <span class="fw-semibold text-gray-800 fs-6">${attendance.date}</span>
                                </div>
                            </div>
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Hari</label>
                                <div class="col-lg-8 fv-row">
                                    <span class="fw-semibold text-gray-800 fs-6">${attendance.day}</span>
                                </div>
                            </div>
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Check-in</label>
                                <div class="col-lg-8">
                                    <span class="fw-bold fs-6 text-gray-800">${attendance.time_in || '-'}</span>
                                </div>
                            </div>
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Check-out</label>
                                <div class="col-lg-8">
                                    <span class="fw-bold fs-6 text-gray-800">${attendance.time_out || 'Belum Checkout'}</span>
                                </div>
                            </div>
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Durasi</label>
                                <div class="col-lg-8">
                                    <span class="fw-bold fs-6 text-gray-800">${attendance.duration || '-'}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Lokasi Check-in</label>
                                <div class="col-lg-8">
                                    ${attendance.check_in_location ? 
                                        `<span class="fw-semibold text-gray-800 fs-6">${attendance.check_in_location.lat}, ${attendance.check_in_location.lng}</span>` : 
                                        '<span class="text-muted">-</span>'
                                    }
                                </div>
                            </div>
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Lokasi Check-out</label>
                                <div class="col-lg-8">
                                    ${attendance.check_out_location ? 
                                        `<span class="fw-semibold text-gray-800 fs-6">${attendance.check_out_location.lat}, ${attendance.check_out_location.lng}</span>` : 
                                        '<span class="text-muted">-</span>'
                                    }
                                </div>
                            </div>
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Foto Check-in</label>
                                <div class="col-lg-8">
                                    ${attendance.photo_in_url ? 
                                        `<div class="symbol symbol-50px symbol-circle cursor-pointer" onclick="showPhoto('${attendance.photo_in_url}', 'Foto Check-in')">
                                            <img src="${attendance.photo_in_url}" alt="Photo In" class="symbol-label" style="object-fit: cover;" />
                                        </div>` : 
                                        '<span class="text-muted">-</span>'
                                    }
                                </div>
                            </div>
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Foto Check-out</label>
                                <div class="col-lg-8">
                                    ${attendance.photo_out_url ? 
                                        `<div class="symbol symbol-50px symbol-circle cursor-pointer" onclick="showPhoto('${attendance.photo_out_url}', 'Foto Check-out')">
                                            <img src="${attendance.photo_out_url}" alt="Photo Out" class="symbol-label" style="object-fit: cover;" />
                                        </div>` : 
                                        '<span class="text-muted">-</span>'
                                    }
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                // Add maps if location data exists
                if (attendance.check_in_location || attendance.check_out_location) {
                    content += `
                        <div class="separator separator-dashed my-7"></div>
                        <div class="row">
                            <div class="col-12">
                                <h5 class="fw-bold text-gray-800 mb-5">Lokasi Map</h5>
                                <div id="detailMap" style="height: 300px; width: 100%;" class="rounded border"></div>
                            </div>
                        </div>
                    `;
                }
                
                document.getElementById('detailContent').innerHTML = content;
                
                // Initialize map if needed
                if (attendance.check_in_location || attendance.check_out_location) {
                    initDetailMap(attendance.check_in_location, attendance.check_out_location);
                }
            } else {
                document.getElementById('detailContent').innerHTML = `
                    <div class="alert alert-danger">
                        <strong>Error!</strong> Gagal memuat data detail.
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('detailContent').innerHTML = `
                <div class="alert alert-danger">
                    <strong>Error!</strong> Terjadi kesalahan saat memuat data.
                </div>
            `;
        });
}

function initDetailMap(checkInLocation, checkOutLocation) {
    // This is a placeholder for map initialization
    // You would need to implement this based on your map provider (Google Maps, Leaflet, etc.)
    
    // Example with basic HTML content if no map library is available
    let mapContent = '<div class="bg-light p-5 rounded text-center">';
    
    if (checkInLocation) {
        mapContent += `
            <div class="mb-3">
                <strong>Check-in Location:</strong><br>
                Latitude: ${checkInLocation.lat}<br>
                Longitude: ${checkInLocation.lng}
            </div>
        `;
    }
    
    if (checkOutLocation) {
        mapContent += `
            <div class="mb-3">
                <strong>Check-out Location:</strong><br>
                Latitude: ${checkOutLocation.lat}<br>
                Longitude: ${checkOutLocation.lng}
            </div>
        `;
    }
    
    mapContent += '<p class="text-muted">Map integration can be added here</p></div>';
    
    document.getElementById('detailMap').innerHTML = mapContent;
}

// Export functionality
document.getElementById('kt_modal_export_attendance_form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const form = e.target;
    const formData = new FormData(form);
    
    // Show loading state
    const submitButton = form.querySelector('button[type="submit"]');
    submitButton.setAttribute('data-kt-indicator', 'on');
    submitButton.disabled = true;
    
    // Simulate export process (replace with actual export logic)
    setTimeout(() => {
        // Reset loading state
        submitButton.removeAttribute('data-kt-indicator');
        submitButton.disabled = false;
        
        // Close modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('kt_modal_export_attendance'));
        modal.hide();
        
        // Show success message
        Swal.fire({
            text: "Data berhasil diekspor!",
            icon: "success",
            buttonsStyling: false,
            confirmButtonText: "Ok, got it!",
            customClass: {
                confirmButton: "btn fw-bold btn-primary",
            }
        });
        
        // Reset form
        form.reset();
    }, 2000);
});

document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const successMessage = urlParams.get('success');
    const errorMessage = urlParams.get('error');
    
    if (successMessage) {
        Swal.fire({
            title: 'Success!',
            html: `<p><strong>${successMessage}</strong></p>`,
            icon: 'success',
            confirmButtonText: 'OK'
        });
        
        window.history.replaceState({}, document.title, "{{ route('attendancereport.index') }}");
    }
    
    if (errorMessage) {
        Swal.fire({
            title: 'Warning',
            html: `<p>${errorMessage}</p>`,
            icon: 'warning',
            confirmButtonText: 'OK'
        });
        
        window.history.replaceState({}, document.title, "{{ route('attendancereport.index') }}");
    }
});
</script>
@endpush
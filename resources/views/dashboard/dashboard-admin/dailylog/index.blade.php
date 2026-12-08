@extends('layouts.master')

@section('title', 'Daily Attendance Log')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@section('content')
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
            <!--begin::Page title-->
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    Daily Attendance Log
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Daily Log</li>
                </ul>
            </div>
            <!--end::Page title-->
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="">
            <!--begin::Card-->
            <div class="card">
                <!--begin::Card header-->
                <div class="card-header border-0 pt-6">
                    <!--begin::Card title-->
                    <div class="card-title w-100 w-md-auto mb-5 mb-md-0">
                        <!--begin::Search-->
                        <div class="d-flex align-items-center position-relative w-100">
                            <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <input type="text" id="kt_search" class="form-control form-control-solid w-100 w-md-250px ps-13" placeholder="Cari karyawan..." />
                        </div>
                        <!--end::Search-->
                    </div>
                    <!--end::Card title-->
                    
                    <!--begin::Card toolbar-->
                    <div class="card-toolbar w-100 w-md-auto">
                        <div class="d-flex flex-column flex-md-row justify-content-end align-items-stretch align-items-md-center gap-3" data-kt-user-table-toolbar="base">
                            <!--begin::Date Range Filter-->
                            <div class="w-100 w-md-250px">
                                <input type="text" id="date_range" class="form-control form-control-solid" placeholder="Pilih Rentang Tanggal" readonly />
                            </div>
                            <!--end::Date Range Filter-->
                            
                            <!--begin::Filters Row-->
                            <div class="d-flex flex-column flex-sm-row gap-3 w-100 w-md-auto">
                                <!--begin::Status Filter-->
                                <select id="status_filter" class="form-select form-select-solid w-100 w-sm-auto">
                                    <option value="">Semua Status</option>
                                    <option value="Hadir">Hadir</option>
                                    <option value="Cuti - Cuti Tahunan">Cuti</option>
                                </select>
                                <!--end::Status Filter-->

                                <!--begin::Tipe Log Filter-->
                                <select id="tipe_log_filter" class="form-select form-select-solid w-100 w-sm-auto">
                                    <option value="">Semua Tipe</option>
                                    <option value="attendance">Attendance</option>
                                    <option value="cuti">Cuti</option>
                                    <option value="Cuti - Cuti Tahunan">Cuti - Cuti Tahunan</option>
                                </select>
                                <!--end::Tipe Log Filter-->
                            </div>
                            <!--end::Filters Row-->
                            
                            <!--begin::Actions Row-->
                            <div class="d-flex flex-row gap-3 w-100 w-md-auto">
                                <!--begin::Reset-->
                                <button type="button" class="btn btn-light-danger flex-fill flex-md-grow-0" id="kt_reset">
                                    <i class="ki-duotone ki-arrows-circle fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    <span class="d-none d-sm-inline ms-1">Reset</span>
                                </button>
                                <!--end::Reset-->

                                <!--begin::Export-->
                                <button type="button" class="btn btn-light-primary flex-fill flex-md-grow-0" id="kt_export">
                                    <i class="ki-duotone ki-exit-up fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    <span class="d-none d-sm-inline ms-1">Export</span>
                                </button>
                                <!--end::Export-->
                            </div>
                            <!--end::Actions Row-->
                        </div>
                    </div>
                    <!--end::Card toolbar-->
                </div>
                <!--end::Card header-->

                <!--begin::Card body-->
                <div class="card-body py-4">
                    <!--begin::Table-->
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_dailylog_table">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-50px">No</th>
                                    <th class="min-w-100px">NIK</th>
                                    <th class="min-w-150px">Nama Lengkap</th>
                                    <th class="min-w-100px">Tanggal</th>
                                    <th class="min-w-125px">Tipe Log</th>
                                    <th class="min-w-125px">Status</th>
                                    <th class="min-w-175px">Keterangan</th>
                                    <th class="min-w-125px">Created At</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold">
                            </tbody>
                        </table>
                    </div>
                    <!--end::Table-->
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->
        </div>
    </div>
    <!--end::Content-->
</div>
<!--end::Content wrapper-->
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Initialize Flatpickr for date range
         const urlParams = new URLSearchParams(window.location.search);
        const karyawanId = urlParams.get('karyawan_id');

        var dateRangePicker = flatpickr("#date_range", {
            mode: "range",
            dateFormat: "Y-m-d",
            locale: "id",
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length === 2) {
                    table.ajax.reload();
                }
            }
        });

        var table = $('#kt_dailylog_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('dailylog.data') }}",
                data: function(d) {
                    d.karyawan_id = karyawanId; // Kirim karyawan_id jika ada
                    var dates = $('#date_range').val().split(' to ');
                    if (dates.length === 2) {
                        d.start_date = dates[0];
                        d.end_date = dates[1];
                    } else if (dates.length === 1 && dates[0] !== '') {
                        d.start_date = dates[0];
                        d.end_date = dates[0];
                    }
                    d.status_kehadiran = $('#status_filter').val();
                    d.tipe_log = $('#tipe_log_filter').val();
                }
            },
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'nik_display', name: 'nik'},
                {data: 'nama_lengkap', name: 'nama_lengkap'},
                {data: 'tanggal_formatted', name: 'tanggal'},
                {data: 'tipe_log_badge', name: 'tipe_log'},
                {data: 'status_badge', name: 'status_kehadiran'},
                {data: 'keterangan_display', name: 'keterangan'},
                {data: 'created_at', name: 'created_at'},
            ],
            order: [[3, 'desc'], [8, 'desc']],
            language: {
                processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                infoFiltered: "(difilter dari _MAX_ total data)",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                },
                zeroRecords: "Tidak ada data yang ditemukan",
                emptyTable: "Tidak ada data tersedia"
            },
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
        });

        // Custom search
        $('#kt_search').on('keyup', function() {
            table.search(this.value).draw();
        });

        // Filter by status
        $('#status_filter').on('change', function() {
            table.ajax.reload();
        });

        // Filter by tipe log
        $('#tipe_log_filter').on('change', function() {
            table.ajax.reload();
        });

        // Reset filters
        $('#kt_reset').on('click', function() {
            $('#date_range').val('');
            $('#status_filter').val('');
            $('#tipe_log_filter').val('');
            $('#kt_search').val('');
            dateRangePicker.clear();
            table.search('').ajax.reload();
        });

        // Export functionality
        $('#kt_export').on('click', function() {
            var params = new URLSearchParams();
            params.append('export', 'excel');
            
            var dates = $('#date_range').val().split(' to ');
            if (dates.length === 2) {
                params.append('start_date', dates[0]);
                params.append('end_date', dates[1]);
            }
            
            if ($('#status_filter').val()) {
                params.append('status_kehadiran', $('#status_filter').val());
            }

            if ($('#tipe_log_filter').val()) {
                params.append('tipe_log', $('#tipe_log_filter').val());
            }
            
            window.location.href = "{{ route('dailylog.data') }}?" + params.toString();
        });
    });
</script>
@endpush
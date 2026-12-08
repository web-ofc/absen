@extends('layouts.master')

@section('title', 'Laporan Lupa Checkout')
@section('content')
<!--begin::Card-->
<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bold fs-3 mb-1">Laporan Karyawan Lupa Checkout</span>
                <span class="text-muted mt-1 fw-semibold fs-7">Daftar karyawan yang lupa checkout</span>
            </h3>
        </div>
        
        <!--begin::Card toolbar-->
        <div class="card-toolbar">
            <!--begin::Toolbar-->
            <div class="d-flex justify-content-end align-items-center gap-3" data-kt-user-table-toolbar="base">
                <!--begin::Filter Button-->
                <button type="button" class="btn btn-light-primary" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                    <i class="ki-duotone ki-filter fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Filter Periode
                </button>
                <!--begin::Menu-->
                <div class="menu menu-sub menu-sub-dropdown w-300px w-md-325px" data-kt-menu="true">
                    <!--begin::Header-->
                    <div class="px-7 py-5">
                        <div class="fs-5 text-gray-900 fw-bold">Filter Periode</div>
                    </div>
                    <!--end::Header-->
                    
                    <!--begin::Separator-->
                    <div class="separator border-gray-200"></div>
                    <!--end::Separator-->
                    
                    <!--begin::Content-->
                    <div class="px-7 py-5" data-kt-user-table-filter="form">
                        <!--begin::Input group-->
                        <div class="mb-5">
                            <label class="form-label fs-6 fw-semibold">Pilih Periode:</label>
                            <select class="form-select form-select-solid fw-bold" id="filter_type" data-kt-select2="true" data-placeholder="Pilih periode" data-hide-search="true">
                                <option value="now" >Hari Ini</option>
                                <option value="bulan_ini" >Bulan Ini</option>
                                <option value="custom">Custom Date Range</option>
                            </select>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Input group (Custom Date Range) - Hidden by default-->
                        <div id="custom_date_wrapper" style="display: none;">
                            <div class="mb-5">
                                <label class="form-label fs-6 fw-semibold">Tanggal Mulai:</label>
                                <input type="date" class="form-control form-control-solid" id="start_date" />
                            </div>
                            <div class="mb-5">
                                <label class="form-label fs-6 fw-semibold">Tanggal Akhir:</label>
                                <input type="date" class="form-control form-control-solid" id="end_date" />
                            </div>
                        </div>
                        <!--end::Input group-->

                        <!-- Tambah di dalam form filter, setelah section Content -->
                        @if(isset($selectedKaryawanId) && $selectedKaryawanId)
                            <input type="hidden" id="hiddenKaryawanId" value="{{ $selectedKaryawanId }}">
                        @endif

                        @if(isset($startDate) && $startDate)
                            <input type="hidden" id="hiddenStartDate" value="{{ $startDate }}">
                        @endif

                        @if(isset($endDate) && $endDate)
                            <input type="hidden" id="hiddenEndDate" value="{{ $endDate }}">
                        @endif
                        
                        <!--begin::Actions-->
                        <div class="d-flex justify-content-end">
                            <button type="button" class="btn btn-light btn-active-light-primary fw-semibold me-2 px-6" id="btn_reset_filter">Reset</button>
                            <button type="button" class="btn btn-primary fw-semibold px-6" id="btn_apply_filter">Apply</button>
                        </div>
                        <!--end::Actions-->
                    </div>
                    <!--end::Content-->
                </div>
                <!--end::Menu-->
                <!--end::Filter Button-->

                <!--begin::Export-->
                <button type="button" class="btn btn-light-primary" id="btn_export">
                    <i class="ki-duotone ki-exit-up fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Export Excel
                </button>
                <!--end::Export-->
            </div>
            <!--end::Toolbar-->
        </div>
        <!--end::Card toolbar-->
    </div>
    <!--end::Card header-->

    <!--begin::Card body-->
    <div class="card-body py-4">
        <!--begin::Table-->
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_lupacheckout">
            <thead>
                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                    <th class="w-10px pe-2">No</th>
                    <th class="">NIK</th>
                    <th class="">Nama Karyawan</th>
                    <th class=" text-center">Total Lupa</th>
                    <th class="">Tanggal Lupa Checkout</th>
                </tr>
            </thead>
            <tbody class="text-gray-600 fw-semibold">
            </tbody>
        </table>
        <!--end::Table-->
    </div>
    <!--end::Card body-->
</div>
<!--end::Card-->
@endsection
@push('scripts')
<script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script>
    "use strict";

    var KTDatatablesLupaCheckout = function() {
        var table;
        var dt;

        var initDatatable = function() {
            
            if ($('#hiddenStartDate').val() && $('#hiddenEndDate').val()) {
                $('#filter_type').val('custom').trigger('change');
                $('#start_date').val($('#hiddenStartDate').val());
                $('#end_date').val($('#hiddenEndDate').val());
                $('#custom_date_wrapper').show();
            }
            
            dt = $("#kt_table_lupacheckout").DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('lupacheckout.data') }}",
                    data: function(d) {
                        d.filter_type = $('#filter_type').val();
                        d.start_date = $('#start_date').val() || $('#hiddenStartDate').val(); // 🔥 TAMBAH
                        d.end_date = $('#end_date').val() || $('#hiddenEndDate').val(); // 🔥 TAMBAH
                        d.karyawan_id = $('#hiddenKaryawanId').val(); // 🔥 TAMBAH
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'nik', name: 'nik' },
                    { data: 'nama_karyawan', name: 'nama_karyawan' },
                    { data: 'total_lupa', name: 'total_lupa', className: 'text-center', orderable: true },
                    { data: 'tanggal_lupa', name: 'tanggal_lupa', orderable: false },
                ],
                order: [[3, 'desc']],
                columnDefs: [
                    {
                        targets: 0,
                        orderable: false,
                    }
                ],
                language: {
                    processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Loading...',
                    emptyTable: "Tidak ada data karyawan yang lupa checkout pada periode ini",
                    zeroRecords: "Tidak ada data yang cocok",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ karyawan",
                    infoEmpty: "Menampilkan 0 sampai 0 dari 0 karyawan",
                    infoFiltered: "(difilter dari _MAX_ total karyawan)",
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "Selanjutnya",
                        previous: "Sebelumnya"
                    }
                }
            });

            table = dt.$;
        };

        // Handle filter type change
        var handleFilterType = function() {
            $('#filter_type').on('change', function() {
                var filterType = $(this).val();
                
                if (filterType === 'custom') {
                    $('#custom_date_wrapper').slideDown();
                    
                    // Set default dates (bulan ini)
                    if (!$('#start_date').val()) {
                        var now = new Date();
                        var firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
                        var lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                        
                        $('#start_date').val(formatDate(firstDay));
                        $('#end_date').val(formatDate(lastDay));
                    }
                } else {
                    $('#custom_date_wrapper').slideUp();
                }
            });
        };

        // Format date helper
        var formatDate = function(date) {
            var d = new Date(date),
                month = '' + (d.getMonth() + 1),
                day = '' + d.getDate(),
                year = d.getFullYear();

            if (month.length < 2) month = '0' + month;
            if (day.length < 2) day = '0' + day;

            return [year, month, day].join('-');
        };

        // Handle apply filter
        var handleApplyFilter = function() {
            $('#btn_apply_filter').on('click', function() {
                var filterType = $('#filter_type').val();
                
                // Validasi untuk custom date
                if (filterType === 'custom') {
                    var startDate = $('#start_date').val();
                    var endDate = $('#end_date').val();
                    
                    if (!startDate || !endDate) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Perhatian',
                            text: 'Silakan pilih tanggal mulai dan tanggal akhir'
                        });
                        return;
                    }
                    
                    if (new Date(startDate) > new Date(endDate)) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Perhatian',
                            text: 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir'
                        });
                        return;
                    }
                }
                
                // Reload datatable
                dt.ajax.reload();
                
                // 🔥 FIX - Cek element ada baru ambil instance
                var menuElement = document.querySelector('[data-kt-menu="true"]');
                if (menuElement) {
                    var menu = bootstrap.Menu.getInstance(menuElement);
                    if (menu) {
                        menu.hide();
                    }
                }
            });
        };
        // Handle reset filter
        var handleResetFilter = function() {
            $('#btn_reset_filter').on('click', function() {
                $('#filter_type').val('bulan_ini').trigger('change');
                $('#start_date').val('');
                $('#end_date').val('');
                $('#custom_date_wrapper').hide();
                dt.ajax.reload();
            });
        };

        var handleExport = function() {
            $('#btn_export').on('click', function() {
                var filterType = $('#filter_type').val();
                var filterText = $('#filter_type option:selected').text();
                
                Swal.fire({
                    title: 'Export Excel',
                    text: 'Export data untuk periode: ' + filterText + '?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Export!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire(
                            'Coming Soon!',
                            'Fitur export excel akan segera tersedia',
                            'info'
                        );
                    }
                });
            });
        };

        return {
            init: function() {
                initDatatable();
                handleFilterType();
                handleApplyFilter();
                handleResetFilter();
                handleExport();
            }
        }
    }();

    // On document ready
    KTUtil.onDOMContentLoaded(function() {
        KTDatatablesLupaCheckout.init();
    });
</script>
@endpush
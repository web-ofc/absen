@extends('layouts.master')

@section('title', $isAdmin ? 'Laporan Summary Karyawan' : 'Summary Kehadiran Saya')

@section('content')
<div class="container-fluid">
    <!--begin::Card-->
    <div class="card">
        <!--begin::Card header-->
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold m-0">
                    @if($isAdmin)
                        <i class="ki-duotone ki-chart-simple fs-1 me-2">
                            <span class="path1"></span>
                            <span class="path2"></span>
                            <span class="path3"></span>
                            <span class="path4"></span>
                        </i>
                        Laporan Summary Karyawan
                    @else
                        <i class="ki-duotone ki-profile-user fs-1 me-2">
                            <span class="path1"></span>
                            <span class="path2"></span>
                            <span class="path3"></span>
                            <span class="path4"></span>
                        </i>
                        Summary Kehadiran Saya
                    @endif
                </h3>
            </div>
        </div>
        <!--end::Card header-->

        <!--begin::Card body-->
        <div class="card-body py-4">
            <!--begin::Filter Section-->
            <div class="mb-7">
                <div class="row g-5">
                     <div class="col-md-3">
                        <label class="form-label fs-6 fw-semibold">Cari Karyawan</label>
                        <div class="position-relative">
                            <input type="text" id="searchInput" class="form-control form-control-solid" placeholder="Cari nama atau NIK...">
                            <button type="button" id="btnClearSearch" class="btn btn-icon btn-sm btn-active-color-primary position-absolute end-0 top-50 translate-middle-y me-2" style="display: none;">
                                <i class="ki-duotone ki-cross fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fs-6 fw-semibold">Pilih Periode</label>
                        <select class="form-select form-select-solid" id="filterPeriod">
                            <option value="this_year">Tahun Ini</option>
                            <option value="last_month">Bulan Lalu</option>
                            <option value="this_month" selected>Bulan Ini</option>
                            <option value="last_7_days">7 Hari Terakhir</option>
                            <option value="custom">Custom Range</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-none" id="customStartCol">
                        <label class="form-label fs-6 fw-semibold">Tanggal Mulai</label>
                        <input type="date" class="form-control form-control-solid" id="customStartDate">
                    </div>
                    <div class="col-md-3 d-none" id="customEndCol">
                        <label class="form-label fs-6 fw-semibold">Tanggal Akhir</label>
                        <input type="date" class="form-control form-control-solid" id="customEndDate">
                    </div>
                    <div class="col-md-3 d-none" id="applyCol">
                        <label class="form-label fs-6 fw-semibold">&nbsp;</label>
                        <button type="button" class="btn btn-primary w-100" id="applyCustomRange">
                            <i class="ki-duotone ki-check fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            Terapkan
                        </button>
                    </div>
                </div>
            </div>
            <!--end::Filter Section-->

            <!--begin::Period Info-->
            <div class="notice d-flex bg-light-info rounded border-info border border-dashed p-6 mb-7">
                <i class="ki-duotone ki-information fs-2tx text-info me-4">
                    <span class="path1"></span>
                    <span class="path2"></span>
                    <span class="path3"></span>
                </i>
                <div class="d-flex flex-stack flex-grow-1">
                    <div class="fw-semibold">
                        <h4 class="text-gray-900 fw-bold">Periode Aktif</h4>
                        <div class="fs-6 text-gray-700" id="periodText">Bulan Ini</div>
                    </div>
                </div>
            </div>
            <!--end::Period Info-->

            <!--begin::Summary Cards-->
            <div class="row g-5 g-xl-8 mb-7">
                <!--begin::Card Hadir-->
                <div class="col-xl-3">
                    <div class="card card-flush h-xl-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex flex-stack">
                                <div class="symbol symbol-50px me-2">
                                    <span class="symbol-label bg-light-success">
                                        <i class="ki-duotone ki-check-circle fs-2x text-success">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                    </span>
                                </div>
                                <div class="text-end">
                                    <span class="text-gray-600 fw-bold fs-6 d-block">Total Hadir</span>
                                    <span class="text-gray-800 fw-bolder fs-2x" id="totalHadir">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Card Hadir-->

                <!--begin::Card Sakit-->
                <div class="col-xl-3">
                    <div class="card card-flush h-xl-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex flex-stack">
                                <div class="symbol symbol-50px me-2">
                                    <span class="symbol-label bg-light-warning">
                                        <i class="ki-duotone ki-shield-cross fs-2x text-warning">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                            <span class="path3"></span>
                                        </i>
                                    </span>
                                </div>
                                <div class="text-end">
                                    <span class="text-gray-600 fw-bold fs-6 d-block">Total Sakit</span>
                                    <span class="text-gray-800 fw-bolder fs-2x" id="totalSakit">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Card Sakit-->

                <!--begin::Card Cuti Tahunan-->
                <div class="col-xl-3">
                    <div class="card card-flush h-xl-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex flex-stack">
                                <div class="symbol symbol-50px me-2">
                                    <span class="symbol-label bg-light-primary">
                                        <i class="ki-duotone ki-calendar-tick fs-2x text-primary">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                            <span class="path3"></span>
                                            <span class="path4"></span>
                                            <span class="path5"></span>
                                            <span class="path6"></span>
                                        </i>
                                    </span>
                                </div>
                                <div class="text-end">
                                    <span class="text-gray-600 fw-bold fs-6 d-block">Cuti Tahunan</span>
                                    <span class="text-gray-800 fw-bolder fs-2x" id="totalCutiTahunan">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Card Cuti Tahunan-->

                <!--begin::Card Unpaid Leave-->
                <div class="col-xl-3">
                    <div class="card card-flush h-xl-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex flex-stack">
                                <div class="symbol symbol-50px me-2">
                                    <span class="symbol-label bg-light-danger">
                                        <i class="ki-duotone ki-cross-circle fs-2x text-danger">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                    </span>
                                </div>
                                <div class="text-end">
                                    <span class="text-gray-600 fw-bold fs-6 d-block">Unpaid Leave</span>
                                    <span class="text-gray-800 fw-bolder fs-2x" id="totalUnpaidLeave">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Card Unpaid Leave-->
            </div>
            <!--end::Summary Cards-->

            <!--begin::Table-->
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="employeeSummaryTable">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                            <th class="min-w-50px">No</th>
                            <th class="min-w-150px">Nama Karyawan</th>
                            <th class="min-w-100px">NIK</th>
                            <th class="min-w-100px text-center">Hadir</th>
                            <th class="min-w-100px text-center">Sakit</th>
                            <th class="min-w-120px text-center">Cuti Tahunan</th>
                            <th class="min-w-120px text-center">Unpaid Leave</th>
                            <th class="min-w-100px text-center">Late</th> <!-- 🔥 BARU -->
                            <th class="min-w-100px text-center">IPC</th> <!-- 🔥 BARU -->
                            <th class="min-w-120px text-center">Lupa Checkout</th> <!-- 🔥 BARU -->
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

@endsection

@push('styles')
<style>
    .symbol-label {
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>
@endpush

@push('scripts')
<script>
    let table;
    let currentFilter = 'this_month';
    let customStart = '';
    let customEnd = '';

    $(document).ready(function() {
        // Initialize DataTable
        initDataTable();

        // 🔥 TAMBAH INI - Search dengan debounce
        let searchTimeout;
        $('#searchInput').on('keyup', function() {
            const val = $(this).val();
            
            // Show/hide clear button
            if (val.length > 0) {
                $('#btnClearSearch').fadeIn(200);
            } else {
                $('#btnClearSearch').fadeOut(200);
            }
            
            // Debounce search
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                table.ajax.reload(null, false); // false = stay on current page
            }, 300);
        });

        // Clear search button
        $('#btnClearSearch').on('click', function() {
            $('#searchInput').val('').trigger('keyup');
            $(this).fadeOut(200);
        });
        // 🔥 END TAMBAHAN

        // Filter Period Change
        $('#filterPeriod').on('change', function() {
            currentFilter = $(this).val();
            
            if (currentFilter === 'custom') {
                $('#customStartCol, #customEndCol, #applyCol').removeClass('d-none');
            } else {
                $('#customStartCol, #customEndCol, #applyCol').addClass('d-none');
                customStart = '';
                customEnd = '';
                updatePeriodText(currentFilter);
                table.ajax.reload(null, false);
            }
        });

        // Apply Custom Range
        $('#applyCustomRange').on('click', function() {
            customStart = $('#customStartDate').val();
            customEnd = $('#customEndDate').val();
            
            if (!customStart || !customEnd) {
                Swal.fire({
                    text: "Silakan pilih tanggal mulai dan akhir",
                    icon: "warning",
                    buttonsStyling: false,
                    confirmButtonText: "Ok, mengerti!",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
                return;
            }
            
            if (customStart > customEnd) {
                Swal.fire({
                    text: "Tanggal mulai tidak boleh lebih besar dari tanggal akhir",
                    icon: "error",
                    buttonsStyling: false,
                    confirmButtonText: "Ok, mengerti!",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
                return;
            }
            
            updatePeriodText('custom', customStart, customEnd);
            table.ajax.reload(null, false);
        });
    });

    function initDataTable() {
        table = $('#employeeSummaryTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('employeesummary.data') }}",
                data: function(d) {
                    d.filter = currentFilter;
                    d.custom_start = customStart;
                    d.custom_end = customEnd;
                    d.search_value = $('#searchInput').val(); // 🔥 TAMBAH INI
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'nama', name: 'nama' },
                { data: 'nik', name: 'nik' },
                { 
                    data: 'hadir', 
                    name: 'hadir', 
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                { 
                    data: 'sakit', 
                    name: 'sakit', 
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                { 
                    data: 'cuti_tahunan', 
                    name: 'cuti_tahunan', 
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                { 
                    data: 'unpaid_leave', 
                    name: 'unpaid_leave', 
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                { // 🔥 BARU
                    data: 'terlambat', 
                    name: 'terlambat', 
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                { // 🔥 BARU
                    data: 'izin_pulcep', 
                    name: 'izin_pulcep', 
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                { // 🔥 BARU
                    data: 'lupa_checkout', 
                    name: 'lupa_checkout', 
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
            ],
            drawCallback: function(settings) {
                updateSummaryCards();
            },
            language: {
                processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Loading...',
                lengthMenu: "Tampilkan _MENU_",
                zeroRecords: "Data tidak ditemukan",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                infoFiltered: "(difilter dari _MAX_ total data)",
                search: "Cari:",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                }
            }
        });
    }

    function updateSummaryCards() {
        let totalHadir = 0;
        let totalSakit = 0;
        let totalCutiTahunan = 0;
        let totalUnpaidLeave = 0;
        let totalLate = 0; // 🔥 BARU
        let totalIPC = 0; // 🔥 BARU
        let totalLupaCheckout = 0; // 🔥 BARU

        table.rows({page: 'current'}).every(function() {
            let data = this.data();
            
            // Parse angka dari badge HTML
            let hadirMatch = data.hadir.match(/badge[^>]*>(\d+)</);
            let sakitMatch = data.sakit.match(/badge[^>]*>(\d+)</);
            let cutiMatch = data.cuti_tahunan.match(/badge[^>]*>(\d+)</);
            let unpaidMatch = data.unpaid_leave.match(/badge[^>]*>(\d+)</);
            let lateMatch = data.terlambat.match(/badge[^>]*>(\d+)</); // 🔥 BARU
            let ipcMatch = data.izin_pulcep.match(/badge[^>]*>(\d+)</); // 🔥 BARU
            let lupaMatch = data.lupa_checkout.match(/badge[^>]*>(\d+)</); // 🔥 BARU
            
            totalHadir += hadirMatch ? parseInt(hadirMatch[1]) : 0;
            totalSakit += sakitMatch ? parseInt(sakitMatch[1]) : 0;
            totalCutiTahunan += cutiMatch ? parseInt(cutiMatch[1]) : 0;
            totalUnpaidLeave += unpaidMatch ? parseInt(unpaidMatch[1]) : 0;
            totalLate += lateMatch ? parseInt(lateMatch[1]) : 0; // 🔥 BARU
            totalIPC += ipcMatch ? parseInt(ipcMatch[1]) : 0; // 🔥 BARU
            totalLupaCheckout += lupaMatch ? parseInt(lupaMatch[1]) : 0; // 🔥 BARU
        });

        $('#totalHadir').text(totalHadir);
        $('#totalSakit').text(totalSakit);
        $('#totalCutiTahunan').text(totalCutiTahunan);
        $('#totalUnpaidLeave').text(totalUnpaidLeave);
        $('#totalLate').text(totalLate); // 🔥 BARU
        $('#totalIPC').text(totalIPC); // 🔥 BARU
        $('#totalLupaCheckout').text(totalLupaCheckout); // 🔥 BARU
    }
    function updatePeriodText(filter, start = null, end = null) {
        let text = '';
        switch(filter) {
            case 'this_year':
                text = 'Tahun Ini (' + new Date().getFullYear() + ')';
                break;
            case 'last_month':
                let lastMonth = new Date();
                lastMonth.setMonth(lastMonth.getMonth() - 1);
                text = 'Bulan Lalu (' + lastMonth.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }) + ')';
                break;
            case 'this_month':
                text = 'Bulan Ini (' + new Date().toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }) + ')';
                break;
            case 'last_7_days':
                text = '7 Hari Terakhir';
                break;
            case 'custom':
                if (start && end) {
                    let startDate = new Date(start);
                    let endDate = new Date(end);
                    text = startDate.toLocaleDateString('id-ID') + ' - ' + endDate.toLocaleDateString('id-ID');
                }
                break;
        }
        $('#periodText').text(text);
    }
</script>
@endpush
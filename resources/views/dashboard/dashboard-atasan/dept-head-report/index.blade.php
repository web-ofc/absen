@extends('layouts.master')

@section('title', 'Monitoring Kehadiran Bawahan')

@section('content')
<div class="container-fluid">
    <!--begin::Card-->
    <div class="card">
        <!--begin::Card header-->
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold m-0">Dept Head Monitoring</h3>
            </div>
        </div>
        <!--end::Card header-->

        <!--begin::Card body-->
        <div class="card-body py-4">
            <!--begin::Filter Section-->
            <div class="mb-7">
                <div class="row g-5">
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


            <!--begin::Table-->
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="deptheadTable">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                            <th class="">No</th>
                            <th class="">Nama Karyawan</th>
                            <th class="text-center">Hadir</th>
                            <th class="text-center">Late</th>
                            <th class="text-center">Sakit</th>
                            <th class="text-center">Cuti</th>
                            <th class="text-center">IPC</th>
                            <th class="text-center">Lupa Checkout</th>
                            <th class="text-center">Unpaid Leave</th>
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
        table = $('#deptheadTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('depthead.data') }}",
                data: function(d) {
                    d.filter = currentFilter;
                    d.custom_start = customStart;
                    d.custom_end = customEnd;
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'nama', name: 'nama' },
                { 
                    data: 'hadir', 
                    name: 'hadir', 
                    className: 'text-center', // 🔥 Penting biar center
                    orderable: false, // 🔥 Ga bisa sort karena ada HTML
                    searchable: false
                },
                { 
                    data: 'terlambat', 
                    name: 'terlambat', 
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                { 
                    data: 'sakit', 
                    name: 'sakit', 
                    className: 'text-center', // 🔥 Penting biar center
                    orderable: false, // 🔥 Ga bisa sort karena ada HTML
                    searchable: false
                    
                },
                { 
                    data: 'cuti', 
                    name: 'cuti', 
                    className: 'text-center', // 🔥 Penting biar center
                    orderable: false, // 🔥 Ga bisa sort karena ada HTML
                    searchable: false
                    
                },
                { 
                    data: 'izin_pulcep', 
                    name: 'izin_pulcep', 
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                { 
                    data: 'lupa_checkout', 
                    name: 'lupa_checkout', 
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
        let totalCuti = 0;
         let totalLupaCheckout = 0; // 🔥 TAMBAH

        table.rows().every(function() {
            let data = this.data();
            totalHadir += parseInt(data.hadir) || 0;
            totalSakit += parseInt(data.sakit) || 0;
            totalCuti += parseInt(data.cuti) || 0;
             totalLupaCheckout += parseInt(data.lupa_checkout) || 0; // 🔥 TAMBAH
        });

        $('#totalHadir').text(totalHadir);
        $('#totalSakit').text(totalSakit);
        $('#totalCuti').text(totalCuti);
        $('#totalLupaCheckout').text(totalLupaCheckout); // 🔥 TAMBAH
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

    function viewDetail(karyawanId) {
        // TODO: Implement detail view
        Swal.fire({
            title: "Detail Karyawan",
            text: "Fitur detail untuk karyawan ID: " + karyawanId + " akan segera tersedia",
            icon: "info",
            buttonsStyling: false,
            confirmButtonText: "Ok, mengerti!",
            customClass: {
                confirmButton: "btn btn-primary"
            }
        });
    }
</script>
@endpush
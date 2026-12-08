@extends('layouts.master')

@section('title', 'Metrix Kehadiran Karyawan')
@section('content')
<style>
.badge-light-purple {
    background-color: #00494e !important;
    color: #fff !important;
}
</style>
<!--begin::Card-->
<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bold fs-3 mb-1">Metrix Kehadiran Bulanan</span>
                <span class="text-muted mt-1 fw-semibold fs-7">Data kehadiran karyawan per hari</span>
            </h3>
        </div>
        <div class="card-toolbar">
            <div class="d-flex align-items-center gap-2">
                <!-- Sebelum Filter Bulan -->
                <div class="d-flex align-items-center position-relative">
                    <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-3">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    <input type="text" 
                        id="search-input" 
                        class="form-control form-control-solid w-250px ps-10" 
                        placeholder="Cari NIK atau Nama...">
                </div>
                <!--begin::Filter Bulan-->
                <select class="form-select form-select-solid w-150px" id="filter-month">
                    @for($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}" {{ $i == now()->month ? 'selected' : '' }}>
                            {{ DateTime::createFromFormat('!m', $i)->format('F') }}
                        </option>
                    @endfor
                </select>
                <!--end::Filter Bulan-->

                

               <!--begin::Filter Tahun-->
                <select class="form-select form-select-solid w-100px" id="filter-year">
                    @php
                        $currentYear = now()->year;
                        
                        // Ambil tahun terendah dari data attendance
                        $minYear = \App\Models\Attendance::min(DB::raw('YEAR(time_in)')) ?? $currentYear;
                        $maxYear = $currentYear + 2;
                    @endphp
                    
                    @for($y = $maxYear; $y >= $minYear; $y--)
                        <option value="{{ $y }}" {{ $y == $currentYear ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endfor
                </select>
                <!--end::Filter Tahun-->

                <!--begin::Export-->
                <button type="button" class="btn btn-light-primary" id="btn-export">
                    <i class="ki-duotone ki-exit-up fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Export Excel
                </button>
                <!--end::Export-->
            </div>
        </div>
    </div>
    <!--end::Card header-->


    <!--begin::Card body-->
    <div class="card-body py-4">
            
        <!--begin::Info Box - Prioritas Pengecekan-->
        <div class="alert alert-dismissible bg-light-primary border border-primary border-dashed d-flex flex-column flex-sm-row p-5 mb-5">
            <i class="ki-duotone ki-information-5 fs-2hx text-primary me-4 mb-5 mb-sm-0">
                <span class="path1"></span>
                <span class="path2"></span>
                <span class="path3"></span>
            </i>
            <div class="d-flex flex-column pe-0 pe-sm-10">
                <h5 class="mb-3">📋 Prioritas Pengecekan Status Kehadiran</h5>
                <span class="fs-6 text-gray-700">
                    System akan mengecek status kehadiran dengan urutan prioritas berikut:<br>
                    <ol class="mt-2 mb-0">
                        <li><strong>Libur Nasional</strong> → Hari libur yang sudah disetujui (Public Holiday)</li>
                        <li><strong>Sakit</strong> → Pengajuan sakit yang sudah approved</li>
                        <li><strong>Cuti Setengah Hari</strong> → Pengajuan cuti setengah hari yang sudah approved (tetap dihitung hadir)</li>
                        <li><strong>Cuti Full Day</strong> → Pengajuan cuti penuh yang sudah approved</li>
                        <li><strong>Work From Home (WFH)</strong> → Karyawan bekerja dari rumah</li>
                        <li><strong>Hadir</strong> → Karyawan melakukan absensi (ada time_in & time_out)</li>
                        <li><strong>Masuk Saja</strong> → Karyawan masuk tapi belum pulang (ada time_in, belum time_out)</li>
                        <li><strong>Alpha</strong> → Tidak ada keterangan apapun</li>
                        <li><strong>Mendatang</strong> → Tanggal yang belum lewat</li>
                    </ol>
                    <span class="badge badge-light-warning mt-3">
                        <i class="ki-duotone ki-shield-tick fs-3">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        Status dengan prioritas lebih tinggi akan menimpa status di bawahnya
                    </span>
                </span>
            </div>
            <button type="button" class="position-absolute position-sm-relative m-2 m-sm-0 top-0 end-0 btn btn-icon ms-sm-auto" data-bs-dismiss="alert">
                <i class="ki-duotone ki-cross fs-1 text-primary">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
            </button>
        </div>
        <!--end::Info Box-->

        <!--begin::Legend-->
        <div class="mb-5">
            <div class="d-flex gap-3 p-4 bg-light rounded flex-wrap mb-3">
                <span class="badge badge-light-success">
                    <i class="ki-duotone ki-check-circle fs-5 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Hadir (Masuk & Pulang)
                </span>
                <span class="badge badge-light-warning">
                    <i class="ki-duotone ki-information-2 fs-5 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                        <span class="path3"></span>
                    </i>
                    Masuk Saja (Belum Pulang)
                </span>
                <span class="badge badge-light-info">
                    <i class="ki-duotone ki-medical-records fs-5 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                        <span class="path3"></span>
                        <span class="path4"></span>
                    </i>
                    Sakit (Approved)
                </span>
                <span class="badge badge-light-primary">
                    <i class="ki-duotone ki-calendar-tick fs-5 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                        <span class="path3"></span>
                        <span class="path4"></span>
                        <span class="path5"></span>
                        <span class="path6"></span>
                    </i>
                    Cuti (Full Day)
                </span>
                <span class="badge" style="background: linear-gradient(135deg, #b8daff 50%, #c3e6cb 50%); color: #000;">
                    <i class="ki-duotone ki-calendar-tick fs-5 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                        <span class="path3"></span>
                        <span class="path4"></span>
                        <span class="path5"></span>
                        <span class="path6"></span>
                    </i>
                    Cuti ½ Hari (Setengah Hari)
                </span>
                <span class="badge" style="background-color: #00494e; color: white; font-size: 0.75rem; padding: 0.35rem 0.65rem;">
                    <i class="ki-duotone ki-home-2 fs-5 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Work From Home
                </span>
                <span class="badge badge-danger">
                    <i class="ki-duotone ki-flag fs-5 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Libur Nasional
                </span>
                <span class="badge badge-light-danger">
                    <i class="ki-duotone ki-cross-circle fs-5 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Alpha (Tidak Hadir)
                </span>
                <span class="badge badge-light-secondary">
                    <i class="ki-duotone ki-time fs-5 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Mendatang
                </span>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="p-3 bg-light-danger rounded border border-danger border-dashed">
                        <h6 class="text-danger mb-2">
                            <i class="ki-duotone ki-calendar fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            Keterangan Warna Hari
                        </h6>
                        <ul class="mb-0">
                            <li><span class="text-danger fw-bold">Huruf Merah Bold</span> = Hari Libur Nasional & Weekend</li>
                            <li><span class="text-muted">Huruf Abu-abu</span> = Hari Kerja Normal</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light-info rounded border border-info border-dashed">
                        <h6 class="text-info mb-2">
                            <i class="ki-duotone ki-tag fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                            Keterangan Border Tanggal
                        </h6>
                        <ul class="mb-0">
                            <li>
                                <span class="badge badge-sm border border-2 border-danger">1</span> 
                                Border Merah = Tanggal Libur Nasional & Weekend
                            </li>
                            <li>
                                <span class="badge badge-sm">2</span> 
                                Tanpa Border = Hari Kerja Normal
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!--end::Legend-->
    </div>
        <!--begin::Table-->
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-6 gy-5" id="metrix-table">
                <thead>
                    <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                        <th>No</th>
                        <th>NIK</th>
                        <th>Nama Karyawan</th>
                        <th>Kehadiran (Per Tanggal)</th>
                        <th>Ringkasan</th>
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
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize DataTable
    var table = $('#metrix-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('metrixkehadiran.data') }}",
            data: function(d) {
                d.month = $('#filter-month').val();
                d.year = $('#filter-year').val();
                d.search_value = $('#search-input').val(); 
            }
        },
        columns: [
            { 
                data: 'DT_RowIndex', 
                name: 'DT_RowIndex', 
                orderable: false, 
                searchable: false, 
                width: '2%', 
                className: 'text-center align-middle'
            },
            { 
                data: 'nik', 
                name: 'nik', 
                width: '5%', 
                className: 'align-middle'
            },
            { 
                data: 'nama', 
                name: 'nama', 
                width: '5%', 
                className: 'align-middle'
            },
            { 
                data: 'kehadiran', 
                name: 'kehadiran', 
                orderable: false, 
                searchable: false, 
                width: '60%', 
                className: 'text-center align-middle'
            },
            { 
                data: 'summary', 
                name: 'summary', 
                orderable: false, 
                searchable: false, 
                width: '20%', 
                className: 'text-center align-middle'
            }
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
        language: {
            processing: "Memuat data...",
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            },
            zeroRecords: "Data tidak ditemukan",
            emptyTable: "Tidak ada data tersedia"
        },
        drawCallback: function() {
            // Initialize tooltips with HTML support
            $('[data-bs-toggle="tooltip"]').tooltip({
                html: true
            });
        }
    });

    // Filter change event
    $('#filter-month, #filter-year').on('change', function() {
        table.ajax.reload();
    });

    
    // ✅ CUSTOM SEARCH dengan Debounce (tunggu 500ms setelah user berhenti ketik)
    let searchTimeout;
    $('#search-input').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.ajax.reload();
        }, 500); // Delay 500ms
    });

    // Export Excel (implement sesuai kebutuhan)
    $('#btn-export').on('click', function() {
        var month = $('#filter-month').val();
        var year = $('#filter-year').val();
        var monthName = $('#filter-month option:selected').text();
        
        Swal.fire({
            title: 'Export Metrix Kehadiran',
            html: 'Export data bulan <strong>' + monthName + ' ' + year + '</strong>?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Export!',
            cancelButtonText: 'Batal',
            buttonsStyling: false,
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-light"
            }
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memproses Export',
                    text: 'Mohon tunggu, sedang mengunduh data...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Create form untuk download
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = "{{ route('metrixkehadiran.export') }}";
                
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = "{{ csrf_token() }}";
                form.appendChild(csrfInput);
                
                const monthInput = document.createElement('input');
                monthInput.type = 'hidden';
                monthInput.name = 'month';
                monthInput.value = month;
                form.appendChild(monthInput);
                
                const yearInput = document.createElement('input');
                yearInput.type = 'hidden';
                yearInput.name = 'year';
                yearInput.value = year;
                form.appendChild(yearInput);
                
                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
                
                setTimeout(function() {
                    Swal.close();
                    Swal.fire({
                        text: 'Download dimulai! Periksa folder download Anda.',
                        icon: 'success',
                        timer: 3000,
                        showConfirmButton: false,
                        buttonsStyling: false
                    });
                }, 2000);
            }
        });
    });
});
</script>
@endpush

@push('css')
<style>
.badge-sm {
    padding: 0.35rem 0.5rem;
    font-size: 0.75rem;
}

#metrix-table tbody tr:hover {
    background-color: #f5f8fa;
}

.gap-1 {
    gap: 0.25rem;
}

.gap-2 {
    gap: 0.5rem;
}

.gap-3 {
    gap: 0.75rem;
}

.bg-light-info {
    background-color: #f1faff;
}

.bg-light-success {
    background-color: #e8fff3;
}

.bg-light-primary {
    background-color: #f1faff;
}

.bg-light-danger {
    background-color: #fff5f8;
}

/* Alert Dismissible Style */
.alert-dismissible {
    position: relative;
}

/* Ordered List Style */
ol {
    padding-left: 1.5rem;
}

ol li {
    margin-bottom: 0.5rem;
    line-height: 1.6;
}

ol li strong {
    color: #181C32;
}
</style>
@endpush
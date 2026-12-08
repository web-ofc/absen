@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="row g-5 g-xl-10 mb-5 mb-xl-10">
        <!--begin::Col - Dashboard Stats-->
        <div class="col-12 col-xl-6">
            <div class="card">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <h3 class="fw-bold mb-0">Persetujuan Cuti Bawahan</h3>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table id="approvalTable" class="table align-middle table-row-dashed fs-6 gy-5">
                            <thead>
                                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-50px">No</th>
                                    <th class="min-w-150px">Nama Karyawan</th>
                                    <th class="min-w-150px">Kategori Cuti</th>
                                    <th class="min-w-200px">Tanggal</th>
                                    <th class="text-center min-w-100px">Jumlah Hari</th>
                                    <th class="text-center min-w-100px">Status</th>
                                    <th class="min-w-200px">Alasan</th>
                                    <th class="min-w-200px">Note Approval</th>
                                    <th class="text-end min-w-100px">Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mt-5">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <h3 class="fw-bold mb-0">Persetujuan Outside Zone</h3>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{-- ✅ TAMBAHKAN WRAPPER RESPONSIVE --}}
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_outsidezones">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="w-10px pe-2">
                                        <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                                            <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#kt_table_outsidezones .form-check-input" value="1">
                                        </div>
                                    </th>
                                    <th class="min-w-200px">Employee</th>
                                    <th class="min-w-150px">Period</th>
                                    <th class="min-w-80px">Duration</th>
                                    <th class="min-w-200px">Reason</th>
                                    <th class="min-w-100px">Status</th>
                                    <th class="min-w-150px">Approved By</th>
                                    <th class="min-w-150px">Approved At</th>
                                    <th class="text-end min-w-100px">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Card Persetujuan Izin Pulang Cepat --}}
            <div class="card mt-5">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <h3 class="fw-bold mb-0">Persetujuan Izin Pulang Cepat</h3>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_izinpulcep">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="w-10px pe-2">
                                        <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                                            <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#kt_table_izinpulcep .form-check-input" value="1">
                                        </div>
                                    </th>
                                    <th class="min-w-200px">Karyawan</th>
                                    <th class="min-w-150px">Tanggal</th>
                                    <th class="min-w-200px">Alasan</th>
                                    <th class="min-w-100px">Status</th>
                                    <th class="min-w-150px">Approved By</th>
                                    <th class="text-end min-w-100px">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!--end::Col - Dashboard Stats--> {{-- ✅ TUTUP KOLOM DI SINI --}}
        
        <!--begin::Col - Monitoring Tim-->
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card mb-5 mb-xl-8">
                <div class="card-header border-0">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold fs-3 mb-1">Monitoring Tim</span>
                        <span class="text-muted mt-1 fw-semibold fs-7">Absen/Cuti/Sakit</span>
                    </h3>
                </div>
                <div class="card-body pt-0">
                    <div class="mb-5">
                        <select id="dayFilterSelect" class="form-select form-select-solid fw-bold mb-3">
                            <option value="today">Hari Ini</option>
                            <option value="1_day">1 Hari Terakhir</option>
                            <option value="7_days">7 Hari Terakhir</option>
                            <option value="1_month">1 Bulan Terakhir</option>
                        </select>
                        
                        <div class="position-relative">
                            <span class="svg-icon svg-icon-3 svg-icon-gray-500 position-absolute top-50 translate-middle ms-6">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect opacity="0.5" x="17.0365" y="15.1223" width="8.15546" height="2" rx="1" transform="rotate(45 17.0365 15.1223)" fill="currentColor"/>
                                    <path d="M11 19C6.55556 19 3 15.4444 3 11C3 6.55556 6.55556 3 11 3C15.4444 3 19 6.55556 19 11C19 15.4444 15.4444 19 11 19ZM11 5C7.53333 5 5 7.53333 5 11C5 14.4667 7.53333 17 11 17C14.4667 17 17 14.4667 17 11C17 7.53333 14.4667 5 11 5Z" fill="currentColor"/>
                                </svg>
                            </span>
                            <input type="text" id="searchInput" class="form-control form-control-solid ps-10" placeholder="Cari nama karyawan..."/>
                        </div>
                    </div>
                    
                    <div class="scroll-y me-n5 pe-5 h-400px h-xl-550px">
                        <table id="dailyLogsTable" class="table table-row-bordered gy-5" style="width:100%">
                            <thead class="d-none">
                                <tr>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!--end::Col - Monitoring Tim-->

        <!--begin::Col - Karyawan Alpha-->
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card mb-5 mb-xl-8">
                <div class="card-header border-0">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold fs-3 mb-1 text-danger">Karyawan Belum Checkin</span>
                        <span class="text-muted mt-1 fw-semibold fs-7">Tidak hadir hari ini</span>
                    </h3>
                </div>
                <div class="card-body pt-0">
                    <div class="mb-5">
                        <div class="position-relative">
                            <span class="svg-icon svg-icon-3 svg-icon-gray-500 position-absolute top-50 translate-middle ms-6">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect opacity="0.5" x="17.0365" y="15.1223" width="8.15546" height="2" rx="1" transform="rotate(45 17.0365 15.1223)" fill="currentColor"/>
                                    <path d="M11 19C6.55556 19 3 15.4444 3 11C3 6.55556 6.55556 3 11 3C15.4444 3 19 6.55556 19 11C19 15.4444 15.4444 19 11 19ZM11 5C7.53333 5 5 7.53333 5 11C5 14.4667 7.53333 17 11 17C14.4667 17 17 14.4667 17 11C17 7.53333 14.4667 5 11 5Z" fill="currentColor"/>
                                </svg>
                            </span>
                            <input type="text" id="searchInputAlpha" class="form-control form-control-solid ps-10" placeholder="Cari nama karyawan..."/>
                        </div>
                    </div>
                    
                    <div class="scroll-y me-n5 pe-5 h-400px h-xl-550px">
                        <table id="dailyLogsAlphaTable" class="table table-row-bordered gy-5" style="width:100%">
                            <thead class="d-none">
                                <tr>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!--end::Col - Karyawan Alpha-->
    </div>
    <!--end::Row-->
</div>
<!--end::Container-->

{{-- ✅ MODAL DI LUAR CONTAINER - INI KUNCI UTAMANYA! --}}
{{-- Modal Approve Cuti Pending --}}
<div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Persetujuan Cuti</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="approveForm">
                <div class="modal-body py-10 px-lg-17">
                    <input type="hidden" name="id" id="cuti_id">
                    
                    <div class="mb-7 p-5 bg-light-primary rounded">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Nama Karyawan</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_nama"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Kategori Cuti</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_kategori"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Tanggal Mulai</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_start"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Tanggal Selesai</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_end"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Jumlah Hari</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_hari"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Alasan</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_alasan"></div>
                            </div>
                            <div class="col-md-12">
                               <label class="fs-7 fw-bold text-gray-600" id="saldoCutiSection" >Sisa Cuti (Periode <span id="saldo_periode"></span>)</label>
                               <div class="fs-5 fw-bold text-gray-800" id="saldo_total_sisa"></div>
                           </div>
                        </div>
                    </div>

                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Status Persetujuan</label>
                        <select name="status" id="status" class="form-select form-select-solid" required>
                            <option value="">Pilih Status</option>
                            <option value="approved">Setujui</option>
                            <option value="reject">Tolak</option>
                        </select>
                        <div class="invalid-feedback" id="error-status"></div>
                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Simpan Persetujuan</span>
                        <span class="indicator-progress">Menyimpan...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!--begin::Modal Approve Outside Zone-->
<div class="modal fade" id="modal-approve" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <form id="form-approve">
                @csrf
                <input type="hidden" id="approve-id" name="id">
                
                <div class="modal-header">
                    <h2 class="fw-bold">Approve/Reject Outside Zone</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
                
                <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                    <div class="mb-5">
                        <label class="required form-label">Action</label>
                        <select class="form-select form-select-solid" name="status" id="approve-status" required>
                            <option value="">Select action...</option>
                            <option value="approved">Approve</option>
                            <option value="reject">Reject</option>
                        </select>
                    </div>
                    
                    <div class="mb-5">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control form-control-solid" name="notes" rows="4" placeholder="Add notes (optional)"></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Submit</span>
                        <span class="indicator-progress">Please wait...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!--begin::Modal Approve Izin Pulang Cepat-->
<div class="modal fade" id="modal-approve-ipc" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <form id="form-approve-ipc">
                @csrf
                <input type="hidden" id="approve-ipc-id" name="id">
                
                <div class="modal-header">
                    <h2 class="fw-bold">Persetujuan Izin Pulang Cepat</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
                
                <div class="modal-body py-10 px-lg-17">
                    <div class="mb-7 p-5 bg-light-info rounded">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Nama Karyawan</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_ipc_nama"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="fs-7 fw-bold text-gray-600">Tanggal</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_ipc_date"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="fs-7 fw-bold text-gray-600">Alasan</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_ipc_alasan"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-5">
                        <label class="required form-label">Status Persetujuan</label>
                        <select class="form-select form-select-solid" name="status" id="approve-ipc-status" required>
                            <option value="">Pilih status...</option>
                            <option value="approved">Setujui</option>
                            <option value="reject">Tolak</option>
                        </select>
                    </div>
                    
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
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
<!--end::Modal Approve Izin Pulang Cepat-->

@push('scripts')
<script>
$(document).ready(function() {
    // DataTable untuk Monitoring Tim
    var table = $('#dailyLogsTable').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        ajax: {
            url: '{{ route("dashboard.atasan.logs") }}',
            data: function(d) {
                d.day_filter = $('#dayFilterSelect').val();
            }
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function(data, type, row) {
                    return `
                        <div class="d-flex flex-stack mb-4">
                            <div class="d-flex align-items-center me-2">
                                ${data.avatar}
                                ${data.nama_tanggal}
                            </div>
                            <div class="d-flex flex-column align-items-end">
                                ${data.status_badge}
                                ${data.late_status ? data.late_status : ''}
                                ${data.check_in_time}
                                
                            </div>
                        </div>
                    `;
                }
            }
        ],
        dom: '<"row"<"col-sm-12"tr>><"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        language: {
            processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
            emptyTable: "Tidak ada log kegiatan bawahan dalam periode ini.",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
        },
        pageLength: 10,
        lengthChange: false,
        ordering: false
    });
    
    // Event: Filter periode berubah (tanpa refresh)
    $('#dayFilterSelect').on('change', function() {
        table.ajax.reload();
    });
    
    // Custom search input dengan debounce dan icon loading
    var searchTimeout;
    $('#searchInput').on('keyup', function() {
        clearTimeout(searchTimeout);
        var searchValue = this.value;
        var $searchInput = $(this);
        
        // Tampilkan loading indicator
        $searchInput.addClass('pe-10');
        if ($searchInput.next('.search-loading').length === 0) {
            $searchInput.after('<span class="search-loading position-absolute top-50 end-0 translate-middle-y me-3"><span class="spinner-border spinner-border-sm" role="status"></span></span>');
        }
        
        searchTimeout = setTimeout(function() {
            table.search(searchValue).draw();
            // Hapus loading indicator setelah search selesai
            setTimeout(function() {
                $('.search-loading').remove();
                $searchInput.removeClass('pe-10');
            }, 300);
        }, 500); // Delay 500ms untuk menghindari terlalu banyak request
    });
});

// Loading state untuk filter statistik cuti
document.querySelector('select[name="filter"]')?.addEventListener('change', function() {
    this.disabled = true;
    this.style.opacity = '0.6';
});

// DataTable untuk Karyawan Alpha
var tableAlpha = $('#dailyLogsAlphaTable').DataTable({
    processing: true,
    serverSide: true,
    searching: true,
    ajax: {
        url: '{{ route("dashboard.atasan.alpha") }}'
    },
    columns: [
        {
            data: null,
            orderable: false,
            searchable: false,
            render: function(data, type, row) {
                return `
                    <div class="d-flex flex-stack mb-4">
                        <div class="d-flex align-items-center me-2">
                            ${data.avatar}
                            ${data.nama_tanggal}
                        </div>
                        ${data.status_badge}
                    </div>
                `;
            }
        }
    ],
    dom: '<"row"<"col-sm-12"tr>><"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
    language: {
        processing: '<div class="spinner-border text-danger" role="status"><span class="visually-hidden">Loading...</span></div>',
        emptyTable: "Semua karyawan hadir hari ini. 👍",
        info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
        infoEmpty: "Tidak ada data",
        infoFiltered: "(difilter dari _MAX_ total data)",
    },
    pageLength: 10,
    lengthChange: false,
    ordering: false
});

// Custom search input alpha dengan debounce
var searchTimeoutAlpha;
$('#searchInputAlpha').on('keyup', function() {
    clearTimeout(searchTimeoutAlpha);
    var searchValue = this.value;
    var $searchInput = $(this);
    
    $searchInput.addClass('pe-10');
    if ($searchInput.next('.search-loading').length === 0) {
        $searchInput.after('<span class="search-loading position-absolute top-50 end-0 translate-middle-y me-3"><span class="spinner-border spinner-border-sm text-danger" role="status"></span></span>');
    }
    
    searchTimeoutAlpha = setTimeout(function() {
        tableAlpha.search(searchValue).draw();
        setTimeout(function() {
            $('.search-loading').remove();
            $searchInput.removeClass('pe-10');
        }, 300);
    }, 500);
});


$(function () {
    let table = $('#approvalTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('cutipending.data') }}",
            data: function(d) {
            }
        },
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'nama_karyawan', name: 'nama_karyawan'},
            {data: 'kategori_cuti', name: 'kategori_cuti'},
            {data: 'tanggal', name: 'tanggal'},
            {data: 'jumlah_hari', name: 'jumlah_hari', className: 'text-center', orderable: false, searchable: false},
            {data: 'status_badge', name: 'status_badge', className: 'text-center', orderable: false, searchable: false},
            {data: 'alasan_cuti', name: 'alasan_cuti'},
            {data: 'note_approval', name: 'note_approval', orderable: false},
            {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end'},
        ]
    });

    

    // Buka modal
    $(document).on('click', '.approveBtn', function() {
        const id = $(this).data('id');
        const nama = $(this).data('nama');
        const kategori = $(this).data('kategori');
        const start = $(this).data('start');
        const end = $(this).data('end');
        const hari = $(this).data('hari');
        const alasan = $(this).data('alasan');
        const karyawanId = $(this).data('karyawan-id'); // 🔥 TAMBAH INI
        
        // Set ID
        $('#cuti_id').val(id);
        
        // Set detail
        $('#detail_nama').text(nama);
        $('#detail_kategori').text(kategori);
        $('#detail_start').text(start);
        $('#detail_end').text(end);
        $('#detail_hari').text(hari + ' hari');
        $('#detail_alasan').text(alasan);
        
        // Reset form
        $('#approveForm')[0].reset();
        $('#cuti_id').val(id);
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        
        // 🔥 FETCH SALDO CUTI
        $('#saldoCutiSection').hide();
        $.ajax({
            url: `/approval-cuti/saldo/${karyawanId}`,
            type: 'GET',
            success: function(res) {
                if (res.success) {
                    $('#saldo_periode').text(res.data.periode_tahun);
                    $('#saldo_total_sisa').text(res.data.sisa_cuti + ' hari');
                    $('#saldoCutiSection').fadeIn();
                }
            },
            error: function() {
                console.log('Gagal memuat saldo cuti');
            }
        });
        
        $('#approveModal').modal('show');
    });

    // Submit approve
    $('#approveForm').on('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.attr('data-kt-indicator', 'on');
        submitBtn.prop('disabled', true);
        
        // Clear previous errors
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        
        const id = $('#cuti_id').val();
        
        $.ajax({
            url: `/approval-cuti/approve/${id}`,
            type: 'POST',
            data: $(this).serialize(),
            headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
            success: function(res) {
                submitBtn.removeAttr('data-kt-indicator');
                submitBtn.prop('disabled', false);
                
                if (res.success) {
                    $('#approveModal').modal('hide');
                    table.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        confirmButtonColor: '#3085d6',
                    });
                }
            },
            error: function(xhr) {
                submitBtn.removeAttr('data-kt-indicator');
                submitBtn.prop('disabled', false);
                
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $.each(errors, function(key, value) {
                        $(`#${key}`).addClass('is-invalid');
                        $(`#error-${key}`).text(value[0]);
                    });
                } else {
                    let message = 'Terjadi kesalahan pada server.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: message,
                    });
                }
            }
        });
    });
});

$(document).ready(function() {
    // Initialize DataTable
    let table = $('#kt_table_outsidezones').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('outsidezonespending.data') }}",
            data: function(d) {
                d.search_value = $('#search-input').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'nama_karyawan', name: 'karyawan.nama_lengkap' },
            { data: 'periode', name: 'start_date' },
            { data: 'durasi', name: 'durasi', orderable: false },
            { data: 'alasan', name: 'alasan' },
            { data: 'status', name: 'status' },
            { data: 'approved_by_name', name: 'atasan.nama_lengkap' },
            { data: 'approved_at', name: 'approved_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' }
        ],
        order: [[2, 'desc']],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        language: {
            emptyTable: "No subordinate outside zone requests available"
        }
    });
    
   
    // Filter Reset
    $('#filter-reset').on('click', function() {
        $('#filter-status').val('');
        $('#filter-start-date').val('');
        $('#filter-end-date').val('');
        table.ajax.reload();
    });
    
    // Show Approve Modal
    $(document).on('click', '.btn-approve', function() {
        let id = $(this).data('id');
        $('#approve-id').val(id);
        $('#form-approve')[0].reset();
        $('#modal-approve').modal('show');
    });
    
    // Submit Approve
    $('#form-approve').on('submit', function(e) {
        e.preventDefault();
        
        let id = $('#approve-id').val();
        let formData = new FormData(this);
        let submitBtn = $(this).find('[type="submit"]');
        
        submitBtn.attr('data-kt-indicator', 'on').prop('disabled', true);
        
        $.ajax({
            url: `/manage-outsidezones/${id}/approve`,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#modal-approve').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                });
                table.ajax.reload();
            },
            error: function(xhr) {
                let message = xhr.responseJSON?.message || 'An error occurred';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });
            },
            complete: function() {
                submitBtn.removeAttr('data-kt-indicator').prop('disabled', false);
            }
        });
    });

});
$(document).ready(function() {
    let tableIpc = $('#kt_table_izinpulcep').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('izinpulceppending.data') }}"
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'nama_karyawan', name: 'k.nama_lengkap' },
            { data: 'tanggal', name: 'ipc.date' },
            { data: 'alasan', name: 'ipc.alasan' },
            { data: 'status_badge', name: 'ipc.status' },
            { data: 'approved_info', name: 'atasan.nama_lengkap' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' }
        ],
        order: [[2, 'desc']],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
        language: {
            emptyTable: "Tidak ada pengajuan izin pulang cepat yang pending",
            processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>'
        }
    });
    
    // Show Approve Modal IPC
    $(document).on('click', '.approveIpcBtn', function() {
        let id = $(this).data('id');
        let nama = $(this).data('nama');
        let nik = $(this).data('nik');
        let date = $(this).data('date');
        let alasan = $(this).data('alasan');
        
        $('#approve-ipc-id').val(id);
        $('#detail_ipc_nama').text(nama);
        $('#detail_ipc_date').text(date);
        $('#detail_ipc_alasan').text(alasan || 'Tidak ada alasan');
        
        $('#form-approve-ipc')[0].reset();
        $('#approve-ipc-id').val(id);
        $('#modal-approve-ipc').modal('show');
    });
    
    // Submit Approve IPC
    $('#form-approve-ipc').on('submit', function(e) {
        e.preventDefault();
        
        let id = $('#approve-ipc-id').val();
        let formData = new FormData(this);
        let submitBtn = $(this).find('[type="submit"]');
        
        submitBtn.attr('data-kt-indicator', 'on').prop('disabled', true);
        
        $.ajax({
            url: `/manage-izinpulcep/${id}/approve`,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#modal-approve-ipc').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                });
                tableIpc.ajax.reload();
            },
            error: function(xhr) {
                let message = xhr.responseJSON?.message || 'Terjadi kesalahan';
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: message
                });
            },
            complete: function() {
                submitBtn.removeAttr('data-kt-indicator').prop('disabled', false);
            }
        });
    });
});
</script>
@endpush

@endsection
@extends('layouts.master')

@section('content')
{{-- FIXED VERSION - Pengajuan Sakit --}}

<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    Pengajuan Sakit
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ url('/') }}" class="text-muted text-hover-primary">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Pengajuan Sakit</li>
                </ul>
            </div>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="">
            <div class="card">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <h3 class="fw-bold mb-0">Daftar Pengajuan Sakit</h3>
                    </div>
                    <div class="card-toolbar">
                        <div class="d-flex justify-content-end" data-kt-user-table-toolbar="base">
                            <button type="button" class="btn btn-primary me-2" id="btn-add">
                                <i class="ki-duotone ki-plus fs-2"></i>
                                Tambah Pengajuan
                            </button>
                        </div>
                        <a href="#" id="btn-export" class="btn btn-light-success">
                            <i class="ki-duotone ki-exit-up fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            Export Excel
                        </a>
                    </div>
                </div>

                {{-- Filter Section --}}
                <div class="card-body border-top pt-6">
                    <div class="row g-3 mb-5">
                        {{-- Search --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Cari</label>
                            <input type="text" id="searchInput" class="form-control form-control-solid" placeholder="Cari nama, catatan...">
                        </div>

                        {{-- Filter Karyawan (Admin Only) --}}
                        @if($isAdmin)
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Karyawan</label>
                            <select id="filterKaryawan" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Karyawan">
                                <option value="">Semua Karyawan</option>
                                @foreach(\App\Models\Karyawan::orderBy('nama_lengkap')->get() as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif

                        {{-- Filter Status --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select id="filterStatus" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Status">
                                <option value="">Semua Status</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>

                        {{-- Filter Atasan (Admin Only) --}}
                        @if($isAdmin)
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Atasan</label>
                            <select id="filterAtasan" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Atasan">
                                <option value="">Semua Atasan</option>
                                @foreach(\App\Models\Karyawan::whereHas('bawahan')->orderBy('nama_lengkap')->get() as $atasan)
                                    <option value="{{ $atasan->id }}">{{ $atasan->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif

                        {{-- Filter Tanggal Mulai --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Dari Tanggal</label>
                            <input type="text" id="filterStartDate" class="form-control form-control-solid" placeholder="Pilih tanggal">
                        </div>

                        {{-- Filter Tanggal Selesai --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Sampai Tanggal</label>
                            <input type="text" id="filterEndDate" class="form-control form-control-solid" placeholder="Pilih tanggal">
                        </div>

                        {{-- Filter Dokumen --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Dokumen</label>
                            <select id="filterDokumen" class="form-select form-select-solid">
                                <option value="">Semua</option>
                                <option value="1">Ada Dokumen</option>
                                <option value="0">Belum Upload</option>
                            </select>
                        </div>

                        {{-- Tombol Reset --}}
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="button" id="btnResetFilter" class="btn btn-light-primary w-100">
                                <i class="ki-duotone ki-arrows-circle fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Reset Filter
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body pt-0">
                    {{-- ✅ TAMBAHKAN TABLE-RESPONSIVE WRAPPER --}}
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="pengajuan_table">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-50px">No</th>
                                    <th class="min-w-125px">Nama Pegawai</th>
                                    <th class="min-w-150px">Periode</th>
                                    <th class="min-w-75px">Durasi</th>
                                    <th class="min-w-150px">Nama Atasan</th>
                                    <th class="min-w-100px">Status</th>
                                    <th class="min-w-100px">Dokumen</th>
                                    <th class="min-w-200px">Dibuat Oleh</th>
                                    <th class="min-w-200px">Update Terakhir</th>
                                    <th class="text-end min-w-100px">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
{{-- ✅ TUTUP SEMUA DIV DI ATAS, MODAL MULAI DARI SINI --}}

<!-- Modal Create/Edit -->
<div class="modal fade" id="modal_form" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modal_title">Tambah Pengajuan Sakit</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="form_pengajuan" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="method" value="POST">
                <input type="hidden" name="id" id="pengajuan_id">
                <input type="hidden" name="is_admin" id="is_admin" value="{{ $isAdmin ? '1' : '0' }}">

                <div class="modal-body py-10 px-lg-17">
                    <div class="scroll-y me-n7 pe-7">
                        <!-- Field User ID (hanya untuk Admin) -->
                        @if($isAdmin)
                        <div class="fv-row mb-7" id="user_field">
                            <label class="required fs-6 fw-semibold mb-2">Pegawai</label>
                            <select class="form-select form-select-solid" name="karyawan_id" id="karyawan_id" data-control="select2" data-placeholder="Pilih Pegawai" data-dropdown-parent="#modal_form" required>
                                <option value="">Pilih Pegawai</option>
                                @foreach(\App\Models\Karyawan::with('atasan')->get() as $k)
                                    <option value="{{ $k->id }}" data-atasan-name="{{ $k->atasan->nama_lengkap ?? '-' }}">
                                        {{ $k->nama_lengkap }} - {{ $k->nik }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-karyawan_id"></div>
                        </div>

                        <div class="fv-row mb-7">
                            <label class="fs-6 fw-semibold mb-2">Nama Atasan</label>
                            <input type="text" class="form-control form-control-solid" id="atasan_name_display" value="-" readonly />
                            <div class="form-text">Atasan akan otomatis terisi berdasarkan pegawai yang dipilih</div>
                        </div>

                        @else
                        <!-- Untuk User biasa, tampilkan nama dan atasan readonly -->
                        <div class="fv-row mb-7">
                            <label class="fs-6 fw-semibold mb-2">Nama Pegawai</label>
                            <input type="text" class="form-control form-control-solid" value="{{ Auth::user()->karyawan->nama_lengkap ?? Auth::user()->name }}" readonly />
                        </div>

                        <div class="fv-row mb-7">
                            <label class="fs-6 fw-semibold mb-2">Nama Atasan</label>
                            <input type="text" class="form-control form-control-solid" value="{{ Auth::user()->karyawan->atasan->nama_lengkap ?? '-' }}" readonly />
                        </div>
                        @endif

                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Tanggal Mulai</label>
                            <input type="text" class="form-control form-control-solid" name="start_date" id="start_date" placeholder="Pilih tanggal mulai" required />
                            <div class="invalid-feedback" id="error-start_date"></div>
                        </div>

                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Tanggal Selesai</label>
                            <input type="text" class="form-control form-control-solid" name="end_date" id="end_date" placeholder="Pilih tanggal selesai" required />
                            <div class="invalid-feedback" id="error-end_date"></div>
                        </div>

                        {{-- Preview Hari Sakit --}}
                        <div class="fv-row mb-7" id="previewHariSakit" style="display: none;">
                            <div class="alert alert-primary d-flex align-items-center p-5">
                                <i class="ki-duotone ki-information-5 fs-2hx text-primary me-4">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                </i>
                                <div class="d-flex flex-column">
                                    <h5 class="mb-1">Preview Periode Sakit</h5>
                                    <span class="fs-7 text-muted mb-2">Total: <span id="totalHari" class="fw-bold">0</span> hari</span>
                                    <div id="daftarHari" class="mt-2"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Field Status (hanya untuk Admin) -->
                        @if($isAdmin)
                        <div class="fv-row mb-7" id="status_field">
                            <label class="required fs-6 fw-semibold mb-2">Status</label>
                            <select class="form-select form-select-solid" name="status" id="status">
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                            <div class="invalid-feedback" id="error-status"></div>
                        </div>

                        <div class="fv-row mb-7" id="catatan_field">
                            <label class="fs-6 fw-semibold mb-2">Catatan Approval</label>
                            <textarea class="form-control form-control-solid" name="catatan_approval" id="catatan_approval" rows="3" placeholder="Catatan approval (opsional)"></textarea>
                            <div class="invalid-feedback" id="error-catatan_approval"></div>
                        </div>
                        @endif

                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Upload Surat Dokter</label>
                            <input type="file" class="form-control form-control-solid" name="upload" id="upload" accept=".pdf,.jpg,.jpeg,.png" />
                            <div class="form-text">Format: PDF, JPG, JPEG, PNG (Max: 2MB)</div>
                            <div class="invalid-feedback" id="error-upload"></div>
                            <div id="current_file" class="mt-2"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btn_submit">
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

<!-- Modal Detail -->
<div class="modal fade" id="modal_detail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Detail Pengajuan Sakit</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <div class="modal-body py-10 px-lg-17">
                <div class="scroll-y me-n7 pe-7" id="detail_content">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>

            <div class="modal-footer flex-center">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Approve/Reject -->
<div class="modal fade" id="modal_approve" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="approve_modal_title">Approve Pengajuan</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="form_approve">
                @csrf
                <input type="hidden" name="pengajuan_id" id="approve_pengajuan_id">
                
                <div class="modal-body py-10 px-lg-17">
                    <div class="scroll-y me-n7 pe-7">
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Status</label>
                            <select class="form-select form-select-solid" name="status" id="approve_status" required>
                                <option value="">Pilih Status</option>
                                <option value="approved">Approve</option>
                                <option value="rejected">Reject</option>
                            </select>
                            <div class="invalid-feedback" id="error-approve_status"></div>
                        </div>

                        <div class="fv-row mb-7">
                            <label class="fs-6 fw-semibold mb-2">Catatan</label>
                            <textarea class="form-control form-control-solid" name="catatan_approval" id="approve_catatan" rows="4" placeholder="Masukkan catatan approval (opsional)"></textarea>
                            <div class="invalid-feedback" id="error-approve_catatan"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btn_approve_submit">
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

@endsection
@push('scripts')
<script>
$(document).ready(function() {
    const isAdmin = $('#is_admin').val() === '1';
    
    // Fungsi untuk menghitung dan menampilkan hari sakit
    function updatePreviewHariSakit() {
        const startDate = startDatePicker.selectedDates[0];
        const endDate = endDatePicker.selectedDates[0];
        
        if (!startDate || !endDate) {
            $('#previewHariSakit').hide();
            return;
        }
        
        if (endDate < startDate) {
            $('#previewHariSakit').hide();
            return;
        }
        
        // Array nama hari dalam bahasa Indonesia
        const namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                          'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        
        let daftarHariHTML = '<div class="d-flex flex-wrap gap-2">';
        let currentDate = new Date(startDate);
        let totalHari = 0;
        
        // Loop dari start_date sampai end_date
        while (currentDate <= endDate) {
            const dayName = namaHari[currentDate.getDay()];
            const dayNum = currentDate.getDate();
            const monthName = namaBulan[currentDate.getMonth()];
            const year = currentDate.getFullYear();
            
            // Cek apakah akhir pekan
            const isWeekend = currentDate.getDay() === 0 || currentDate.getDay() === 6;
            const badgeClass = isWeekend ? 'badge-light-warning' : 'badge-light-primary';
            
            daftarHariHTML += `
                <span class="badge ${badgeClass} fs-7 fw-semibold">
                    ${dayName}, ${dayNum} ${monthName} ${year}
                </span>
            `;
            
            totalHari++;
            
            // Pindah ke hari berikutnya
            currentDate.setDate(currentDate.getDate() + 1);
        }
        
        daftarHariHTML += '</div>';
        
        // Update tampilan
        $('#totalHari').text(totalHari);
        $('#daftarHari').html(daftarHariHTML);
        $('#previewHariSakit').slideDown();
    }

    // Initialize Flatpickr for modal dates
    const startDatePicker = flatpickr("#start_date", {
        dateFormat: "Y-m-d",
        locale: "id",
        onChange: function() {
            updatePreviewHariSakit();
        }
    });

    const endDatePicker = flatpickr("#end_date", {
        dateFormat: "Y-m-d",
        locale: "id",
        onChange: function() {
            updatePreviewHariSakit();
        }
    });

    // Initialize Flatpickr for filter dates
    const filterStartDatePicker = flatpickr("#filterStartDate", {
        dateFormat: "Y-m-d",
        locale: "id"
    });

    const filterEndDatePicker = flatpickr("#filterEndDate", {
        dateFormat: "Y-m-d",
        locale: "id"
    });

    // Initialize Select2 for filters
    $('#filterKaryawan').select2();
    $('#filterStatus').select2();
    $('#filterAtasan').select2();

    // Initialize DataTable
    let table = $('#pengajuan_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('pengajuansakit.data') }}",
            type: 'GET',
            data: function(d) {
                d.search_value = $('#searchInput').val();
                d.karyawan_id = $('#filterKaryawan').val();
                d.status = $('#filterStatus').val();
                d.atasan_id = $('#filterAtasan').val();
                d.start_date = $('#filterStartDate').val();
                d.end_date = $('#filterEndDate').val();
                d.has_upload = $('#filterDokumen').val();
            }
        },
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'user_name', name: 'user_name', orderable: false, searchable: false},
            {data: 'periode', name: 'start_date'},
            {data: 'durasi', name: 'durasi', orderable: false, searchable: false},
            {data: 'approved_by_name', name: 'approved_by_name', orderable: false, searchable: false},
            {data: 'status', name: 'status'},
            {data: 'upload', name: 'upload', orderable: false, searchable: false},
            { data: 'created_by', name: 'created_by' },
            { data: 'updated_by', name: 'updated_by' },
            {data: 'action', name: 'action', orderable: false, searchable: false}
        ],
        order: [[2, 'desc']],
        searching: false,
        language: {
            processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Loading...',
            emptyTable: "Tidak ada data pengajuan sakit",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ditemukan data yang sesuai",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    // Search dengan keyup (debounce 500ms)
    let searchTimeout;
    $('#searchInput').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.ajax.reload();
        }, 500);
    });

    // Filter change events
    $('#filterKaryawan, #filterStatus, #filterAtasan, #filterDokumen').on('change', function() {
        table.ajax.reload();
    });

    $('#filterStartDate, #filterEndDate').on('change', function() {
        table.ajax.reload();
    });

    // Reset Filter
    $('#btnResetFilter').on('click', function() {
        $('#searchInput').val('');
        $('#filterKaryawan').val('').trigger('change');
        $('#filterStatus').val('').trigger('change');
        $('#filterAtasan').val('').trigger('change');
        $('#filterDokumen').val('');
        filterStartDatePicker.clear();
        filterEndDatePicker.clear();
        table.ajax.reload();
    });

    $('#btn-add').click(function() {
        resetForm();
        $('#modal_title').text('Tambah Pengajuan Sakit');
        $('#method').val('POST');
        
        // Initialize Select2 untuk modal
        if(isAdmin) {
            initSelect2();
        }
        
        // Clear datepicker
        startDatePicker.clear();
        endDatePicker.clear();
        
        // Hide preview
        $('#previewHariSakit').hide();
        
        $('#modal_form').modal('show');
    });

    $('#btn-export').on('click', function(e) {
        e.preventDefault();

        // Ambil nilai filter yang sedang aktif
        const params = new URLSearchParams({
            karyawan_id : $('#filterKaryawan').val()  || '',
            status      : $('#filterStatus').val()    || '',
            atasan_id   : $('#filterAtasan').val()    || '',
            start_date  : $('#filterStartDate').val() || '',
            end_date    : $('#filterEndDate').val()   || '',
            has_upload  : $('#filterDokumen').val()   || '',
        });

        // Buka URL export dengan filter yang sama seperti tabel
        window.location.href = `{{ route('pengajuansakit.export') }}?${params.toString()}`;
    });

    // Function untuk initialize Select2
    function initSelect2() {
        $('#karyawan_id').select2({
            dropdownParent: $('#modal_form'),
            placeholder: 'Pilih Pegawai',
            allowClear: true,
            width: '100%'
        });
    }

    // Auto-update nama atasan ketika memilih pegawai (untuk admin)
    if(isAdmin) {
        $(document).on('change', '#karyawan_id', function() {
            let atasanName = $(this).find('option:selected').data('atasan-name');
            $('#atasan_name_display').val(atasanName || '-');
        });
    }

    $(document).on('click', '.btn-edit', function() {
        let id = $(this).data('id');
        
        $.ajax({
            url: `/manage-pengajuansakit/${id}/edit`,
            type: 'GET',
            success: function(response) {
                if(response.success) {
                    resetForm();
                    $('#modal_title').text('Edit Pengajuan Sakit');
                    $('#method').val('PUT');
                    $('#pengajuan_id').val(response.data.id);
                    
                    if(isAdmin) {
                        // Initialize Select2 terlebih dahulu
                        initSelect2();
                        
                        // Set value setelah Select2 diinisialisasi
                        $('#karyawan_id').val(response.data.karyawan_id).trigger('change');
                        $('#status').val(response.data.status);
                        $('#catatan_approval').val(response.data.catatan_approval);
                    }
                    
                    // Set tanggal menggunakan Flatpickr
                    if (response.data.start_date) {
                        startDatePicker.setDate(response.data.start_date);
                    }
                    if (response.data.end_date) {
                        endDatePicker.setDate(response.data.end_date);
                    }
                    
                    // Trigger preview setelah data di-set
                    updatePreviewHariSakit();
                    
                    if(response.data.upload) {
                        $('#current_file').html(`
                            <div class="alert alert-info d-flex align-items-center p-5">
                                <i class="ki-duotone ki-file fs-2hx text-info me-4">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                <div class="d-flex flex-column">
                                    <span>File saat ini tersimpan</span>
                                    <a href="/storage/${response.data.upload}" target="_blank" class="fw-bold">Lihat File</a>
                                </div>
                            </div>
                        `);
                    }
                    
                    $('#modal_form').modal('show');
                }
            },
            error: function(xhr) {
                if(xhr.status === 403) {
                    Swal.fire('Akses Ditolak!', 'Anda tidak memiliki akses untuk mengubah data ini', 'error');
                } else {
                    Swal.fire('Error!', 'Gagal memuat data', 'error');
                }
            }
        });
    });

    $(document).on('click', '.btn-show', function() {
        let id = $(this).data('id');
        
        $.ajax({
            url: `/manage-pengajuansakit/${id}`,
            type: 'GET',
            success: function(response) {
                if(response.success) {
                    let data = response.data;
                    let statusBadge = {
                        'pending': '<span class="badge badge-warning">Pending</span>',
                        'approved': '<span class="badge badge-success">Approved</span>',
                        'rejected': '<span class="badge badge-danger">Rejected</span>'
                    };
                    
                    let html = `
                        <div class="row mb-7">
                            <label class="col-lg-4 fw-semibold text-muted">Status</label>
                            <div class="col-lg-8">
                                ${statusBadge[data.status]}
                            </div>
                        </div>
                    `;
                    
                    if(data.atasan && data.atasan_obj) {
                        html += `
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Atasan</label>
                                <div class="col-lg-8">
                                    <span class="fw-bold fs-6 text-gray-800">${data.atasan_obj.nama_lengkap}</span>
                                </div>
                            </div>
                        `;
                    }
                    
                    if(data.catatan_approval) {
                        html += `
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Catatan</label>
                                <div class="col-lg-8">
                                    <span class="fw-semibold fs-6 text-gray-800">${data.catatan_approval}</span>
                                </div>
                            </div>
                        `;
                    }
                    
                    if(data.approved_at) {
                        html += `
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Waktu Approval</label>
                                <div class="col-lg-8">
                                    <span class="fw-semibold fs-6 text-gray-800">${formatDateTime(data.approved_at)}</span>
                                </div>
                            </div>
                        `;
                    }
                    
                    if(data.upload) {
                        html += `
                            <div class="row mb-7">
                                <label class="col-lg-4 fw-semibold text-muted">Dokumen</label>
                                <div class="col-lg-8">
                                    <a href="/storage/${data.upload}" target="_blank" class="btn btn-sm btn-light-primary">
                                        <i class="fas fa-file-download"></i> Download Dokumen
                                    </a>
                                </div>
                            </div>
                        `;
                    }
                    
                    $('#detail_content').html(html);
                    $('#modal_detail').modal('show');
                }
            },
            error: function(xhr) {
                if(xhr.status === 403) {
                    Swal.fire('Akses Ditolak!', 'Anda tidak memiliki akses untuk melihat data ini', 'error');
                } else {
                    Swal.fire('Error!', 'Gagal memuat data', 'error');
                }
            }
        });
    });

    $('#form_pengajuan').submit(async function(e) {
        e.preventDefault();
        if ($('#btn_submit').prop('disabled')) return;
        $('#btn_submit').attr('data-kt-indicator', 'on').prop('disabled', true);
        const resetButton = () => $('#btn_submit').removeAttr('data-kt-indicator').prop('disabled', false);

        let formData = new FormData(this);

        // Foto surat dokter dari HP sering berukuran besar: perkecil dulu supaya upload lancar.
        const uploadFile = $('#upload')[0]?.files?.[0];
        if (uploadFile && window.haadhirCompressImage) {
            const smaller = await window.haadhirCompressImage(uploadFile);
            if (smaller !== uploadFile) formData.set('upload', smaller, smaller.name);
        }

        // Form bisa lama terbuka (pilih foto, pindah aplikasi): pakai token CSRF terbaru.
        if (window.haadhirRefreshCsrf) {
            try {
                formData.set('_token', await window.haadhirRefreshCsrf());
            } catch (err) {
                if (err.message === 'unauthenticated') {
                    resetButton();
                    Swal.fire('Sesi login habis', 'Silakan login lagi, lalu ajukan ulang.', 'warning')
                        .then(() => window.location.href = "{{ route('login') }}");
                    return;
                }
            }
        }
        let id = $('#pengajuan_id').val();
        let url = id ? `/manage-pengajuansakit/${id}` : "{{ route('manage-pengajuansakit.store') }}";
        let method = $('#method').val();
        
        // Set tanggal dari Flatpickr
        let startDate = startDatePicker.selectedDates[0];
        let endDate = endDatePicker.selectedDates[0];
        if (startDate) formData.set('start_date', flatpickr.formatDate(startDate, "Y-m-d"));
        if (endDate) formData.set('end_date', flatpickr.formatDate(endDate, "Y-m-d"));
        
        if(method === 'PUT') {
            formData.append('_method', 'PUT');
        }

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if(response.success) {
                    $('#modal_form').modal('hide');
                    table.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            },
            error: function(xhr) {
                if(xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $('.is-invalid').removeClass('is-invalid');
                    $('.invalid-feedback').text('');
                    
                    $.each(errors, function(key, value) {
                        $(`#${key}`).addClass('is-invalid');
                        $(`#error-${key}`).text(value[0]);
                    });
                } else if(xhr.status === 403) {
                    Swal.fire('Akses Ditolak!', xhr.responseJSON?.message || 'Anda tidak memiliki akses', 'error');
                } else if(xhr.status === 413) {
                    Swal.fire('File terlalu besar', 'Ukuran surat dokter melebihi batas server. Coba foto ulang atau unggah PDF yang lebih kecil.', 'error');
                } else if(xhr.status === 419) {
                    Swal.fire('Sesi berakhir', 'Halaman ini terlalu lama terbuka. Muat ulang halaman, lalu ajukan lagi.', 'warning');
                } else {
                    Swal.fire('Error!', xhr.responseJSON?.message || 'Terjadi kesalahan. Coba lagi sebentar.', 'error');
                }
            },
            complete: resetButton
        });
    });

    $(document).on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/manage-pengajuansakit/${id}`,
                    type: 'POST',
                    data: {
                        '_method': 'DELETE',
                        '_token': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            table.ajax.reload();
                            Swal.fire('Dihapus!', response.message, 'success');
                        } else {
                            Swal.fire('Gagal!', response.message || 'Gagal menghapus data', 'error');
                        }
                    },
                    error: function(xhr) {
                        if(xhr.status === 403) {
                            Swal.fire('Akses Ditolak!', xhr.responseJSON.message || 'Anda tidak memiliki akses', 'error');
                        } else {
                            Swal.fire('Error!', xhr.responseJSON.message || 'Terjadi kesalahan saat menghapus', 'error');
                        }
                    }
                });
            }
        });
    });

    function resetForm() {
        $('#form_pengajuan')[0].reset();
        $('#pengajuan_id').val('');
        $('#method').val('POST');
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        $('#current_file').html('');
        
        // Clear Flatpickr
        startDatePicker.clear();
        endDatePicker.clear();
        
        // Hide preview
        $('#previewHariSakit').hide();
        
        if(isAdmin) {
            // Destroy Select2 jika sudah ada
            if ($('#karyawan_id').hasClass("select2-hidden-accessible")) {
                $('#karyawan_id').select2('destroy');
            }
            $('#atasan_name_display').val('-');
        }
    }

    function formatDate(dateString) {
        if (!dateString) return '-';
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return new Date(dateString).toLocaleDateString('id-ID', options);
    }

    function formatDateTime(dateTimeString) {
        if (!dateTimeString) return '-';
        const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };
        return new Date(dateTimeString).toLocaleDateString('id-ID', options);
    }

    // Handler untuk button approve
    $(document).on('click', '.btn-approve', function() {
        let id = $(this).data('id');
        
        $('#approve_pengajuan_id').val(id);
        $('#approve_status').val('');
        $('#approve_catatan').val('');
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        
        $('#modal_approve').modal('show');
    });

    // Handler untuk form approve
    $('#form_approve').submit(function(e) {
        e.preventDefault();
        
        let id = $('#approve_pengajuan_id').val();
        let formData = {
            '_token': $('meta[name="csrf-token"]').attr('content'),
            'status': $('#approve_status').val(),
            'catatan_approval': $('#approve_catatan').val()
        };

        $('#btn_approve_submit').attr('data-kt-indicator', 'on').prop('disabled', true);
        
        $.ajax({
            url: `/manage-pengajuansakit/${id}/approve`,
            type: 'POST',
            data: formData,
            success: function(response) {
                if(response.success) {
                    $('#modal_approve').modal('hide');
                    table.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            },
            error: function(xhr) {
                if(xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $('.is-invalid').removeClass('is-invalid');
                    $('.invalid-feedback').text('');
                    
                    $.each(errors, function(key, value) {
                        $(`#approve_${key}`).addClass('is-invalid');
                        $(`#error-approve_${key}`).text(value[0]);
                    });
                } else if(xhr.status === 403 || xhr.status === 400) {
                    Swal.fire('Gagal!', xhr.responseJSON.message || 'Terjadi kesalahan', 'error');
                } else {
                    Swal.fire('Error!', 'Terjadi kesalahan saat memproses pengajuan', 'error');
                }
            },
            complete: function() {
                $('#btn_approve_submit').removeAttr('data-kt-indicator').prop('disabled', false);
            }
        });
    });

});
</script>
@endpush
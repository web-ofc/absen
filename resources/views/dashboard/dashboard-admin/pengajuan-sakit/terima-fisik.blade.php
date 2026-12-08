@extends('layouts.master')

@section('content')
<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    Terima Fisik Dokumen Sakit
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ url('/') }}" class="text-muted text-hover-primary">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Terima Fisik Dokumen</li>
                </ul>
            </div>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container">
            <div class="card">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <h3 class="fw-bold mb-0">Daftar Pengajuan Sakit yang Approved</h3>
                    </div>
                </div>

                {{-- Filter Section --}}
                <div class="card-body border-top pt-6">
                    <div class="row g-3 mb-5">
                        {{-- Search --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Cari</label>
                            <input type="text" id="searchInput" class="form-control form-control-solid" placeholder="Cari nama karyawan...">
                        </div>

                        {{-- Filter Karyawan --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Karyawan</label>
                            <select id="filterKaryawan" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Karyawan">
                                <option value="">Semua Karyawan</option>
                                @foreach(\App\Models\Karyawan::orderBy('nama_lengkap')->get() as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Filter Atasan --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Atasan</label>
                            <select id="filterAtasan" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Atasan">
                                <option value="">Semua Atasan</option>
                                @foreach(\App\Models\Karyawan::whereHas('bawahan')->orderBy('nama_lengkap')->get() as $atasan)
                                    <option value="{{ $atasan->id }}">{{ $atasan->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Filter Status Terima Fisik --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status Terima Fisik</label>
                            <select id="filterTerimaFisik" class="form-select form-select-solid">
                                <option value="">Semua</option>
                                <option value="0">Belum Diterima</option>
                                <option value="1">Sudah Diterima</option>
                            </select>
                        </div>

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
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="terima_fisik_table">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-50px">No</th>
                                    <th class="min-w-125px">Nama Pegawai</th>
                                    <th class="min-w-150px">Periode Sakit</th>
                                    <th class="min-w-75px">Durasi</th>
                                    <th class="min-w-125px">Atasan</th>
                                    <th class="min-w-125px">Waktu Approve</th>
                                    <th class="min-w-150px">Tanggal Terima Fisik</th>
                                    <th class="min-w-100px">Status</th>
                                    <th class="min-w-100px">Dokumen</th>
                                    <th class="min-w-125px">Dibuat Oleh</th>
                                    <th class="min-w-125px">Update Terakhir</th>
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
@endsection

@push('scripts')
<script>
$(document).ready(function() {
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
    $('#filterAtasan').select2();

    // Initialize DataTable
    let table = $('#terima_fisik_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('terimafisiksakits.data') }}",
            type: 'GET',
            data: function(d) {
                d.search_value = $('#searchInput').val();
                d.karyawan_id = $('#filterKaryawan').val();
                d.atasan_id = $('#filterAtasan').val();
                d.start_date = $('#filterStartDate').val();
                d.end_date = $('#filterEndDate').val();
                d.has_terima_fisik = $('#filterTerimaFisik').val();
            }
        },
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'user_name', name: 'user_name', orderable: false, searchable: false},
            {data: 'periode', name: 'start_date'},
            {data: 'durasi', name: 'durasi', orderable: false, searchable: false},
            {data: 'approved_by_name', name: 'approved_by_name', orderable: false, searchable: false},
            {data: 'approved_at', name: 'approved_at'},
            {data: 'tanggal_terima_fisik', name: 'tanggal_terima_fisik', orderable: false, searchable: false},
            {data: 'status_terima', name: 'status_terima', orderable: false, searchable: false},
            {data: 'upload', name: 'upload', orderable: false, searchable: false},
            {data: 'created_by', name: 'created_by'},
            {data: 'updated_by', name: 'updated_by'}
        ],
        order: [[5, 'desc']],
        searching: false,
        language: {
            processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Loading...',
            emptyTable: "Tidak ada data pengajuan yang approved",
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
    $('#filterKaryawan, #filterAtasan, #filterTerimaFisik').on('change', function() {
        table.ajax.reload();
    });

    $('#filterStartDate, #filterEndDate').on('change', function() {
        table.ajax.reload();
    });

    // Reset Filter
    $('#btnResetFilter').on('click', function() {
        $('#searchInput').val('');
        $('#filterKaryawan').val('').trigger('change');
        $('#filterAtasan').val('').trigger('change');
        $('#filterTerimaFisik').val('');
        filterStartDatePicker.clear();
        filterEndDatePicker.clear();
        table.ajax.reload();
    });

    // ✅ AUTO-SAVE Tanggal Terima Fisik saat blur
    $(document).on('change', '.tanggal-terima-fisik-input', function() {
        const input = $(this);
        const pengajuanId = input.data('pengajuan-id');
        const tanggalValue = input.val();
        const originalValue = input.attr('data-original-value') || '';
        
        // Cek apakah ada perubahan
        if (tanggalValue === originalValue) {
            return;
        }
        
       
        // Disable input sementara
        input.prop('disabled', true);
        input.addClass('opacity-50');
        
        $.ajax({
            url: "{{ url('terima-fisik-sakits') }}/" + pengajuanId + "/update-tanggal",
            type: 'PUT',
            data: {
                _token: "{{ csrf_token() }}",
                tanggal_terima_fisik: tanggalValue
            },
            success: function(response) {
                if (response.success) {
                    // Update original value
                    input.attr('data-original-value', tanggalValue);
                    
                    // Flash green border
                    input.addClass('border-success');
                    setTimeout(() => {
                        input.removeClass('border-success');
                    }, 1000);
                    
                    // Toast notification
                    Swal.fire({
                        text: 'Tanggal terima fisik tersimpan',
                        icon: 'success',
                        toast: true,
                        position: 'top-end',
                        timer: 2000,
                        showConfirmButton: false,
                        timerProgressBar: true
                    });
                    
                    // Optional: reload table untuk update "Updated By"
                    // table.ajax.reload(null, false);
                } else {
                    input.val(originalValue);
                    input.addClass('border-danger');
                    setTimeout(() => {
                        input.removeClass('border-danger');
                    }, 1000);
                    
                    Swal.fire({
                        text: response.message || 'Gagal menyimpan tanggal',
                        icon: 'error',
                        toast: true,
                        position: 'top-end',
                        timer: 3000,
                        showConfirmButton: false
                    });
                }
            },
            error: function(xhr) {
                input.val(originalValue);
                input.addClass('border-danger');
                setTimeout(() => {
                    input.removeClass('border-danger');
                }, 1000);
                
                let errorMsg = 'Terjadi kesalahan saat menyimpan tanggal.';
                
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    errorMsg = Object.values(errors).flat().join(', ');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    text: errorMsg,
                    icon: 'error',
                    toast: true,
                    position: 'top-end',
                    timer: 3000,
                    showConfirmButton: false
                });
            },
            complete: function() {
                input.prop('disabled', false);
                input.removeClass('opacity-50');
            }
        });
    });

    // Set original value saat table load
    $(document).on('draw.dt', '#terima_fisik_table', function() {
        $('.tanggal-terima-fisik-input').each(function() {
            $(this).attr('data-original-value', $(this).val());
        });
    });
});
</script>
@endpush
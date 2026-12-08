@extends('layouts.master')

@section('title', 'Outside Zone Management')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                <input type="text" id="searchInput" class="form-control form-control-solid w-250px ps-13" placeholder="Cari karyawan, alasan...">
            </div>
        </div>
        <div class="card-toolbar">
            <div class="d-flex justify-content-end gap-2" data-kt-subscription-table-toolbar="base">
                @if($isAdmin)
                <!-- Filter Status -->
                <select id="filterStatus" class="form-select form-select-solid w-150px">
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="reject">Rejected</option>
                </select>
                @endif

                <!-- Button Tambah -->
                <button type="button" class="btn btn-primary" id="btn_add">
                    <i class="ki-duotone ki-plus fs-2"></i>
                    Tambah Outside Zone
                </button>
            </div>
        </div>
    </div>

    <div class="card-body pt-0">
        <table id="outsidezone-table" class="table align-middle table-row-dashed fs-6 gy-5">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th class="min-w-50px">No</th>
                    <th class="min-w-150px">Nama Karyawan</th>
                    <th class="min-w-150px">Periode</th>
                    <th class="min-w-80px">Durasi</th>
                    <th class="min-w-100px">Status</th>
                    <th class="min-w-200px">Alasan</th>
                    @if($isAdmin)
                    <th class="min-w-125px">Approved By</th>
                    @endif
                    <th class="text-end min-w-100px">Aksi</th>
                </tr>
            </thead>
            <tbody class="fw-semibold text-gray-600"></tbody>
        </table>
    </div>
</div>

@include('dashboard.dashboard-admin.outsidezones.modal')
@include('dashboard.dashboard-admin.outsidezones.modal-detail')
@include('dashboard.dashboard-admin.outsidezones.modal-approve')
@endsection

@push('scripts')
<script>
$(function() {
    const isAdmin = {{ $isAdmin ? 'true' : 'false' }};
    
    // Inisialisasi DataTable
    var table = $('#outsidezone-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('outsidezones.data') }}",
            data: function(d) {
                d.status = $('#filterStatus').val();
                d.search_value = $('#searchInput').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'nama_karyawan', name: 'nama_karyawan', orderable: false }, // ✅ TAMBAH orderable: false
            { data: 'periode', name: 'periode', orderable: false },
            { data: 'durasi', name: 'durasi', orderable: false },
            { data: 'status', name: 'status', orderable: false },
            { data: 'alasan', name: 'alasan', orderable: false },
            @if($isAdmin)
            { data: 'approved_by_name', name: 'approved_by_name', orderable: false },
            @endif
            { 
                data: 'actions', 
                name: 'actions', 
                orderable: false, 
                searchable: false,
                className: 'text-end'
            },
        ],
        // ❌ HAPUS baris order: [[1, 'desc']],
        order: [[2, 'desc']],
        language: {
            processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
            emptyTable: "Tidak ada data outside zone",
            zeroRecords: "Tidak ada data yang cocok",
        }
    });

    // Filter Status
    $('#filterStatus').on('change', function() {
        table.ajax.reload();
    });

    // Search dengan debounce
    let searchTimeout;
    $('#searchInput').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.ajax.reload();
        }, 500);
    });

    // ========== TAMBAH DATA ==========
    $('#btn_add').click(function() {
        $('#modal_title').text('Tambah Outside Zone');
        $('#method').val('POST');
        $('#form_outsidezone')[0].reset();
        $('#outsidezone_id').val('');
        
        // Reset validation
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        
        if (isAdmin) {
            $('#karyawan_id').val('').trigger('change');
        }
        
        $('#modal_form').modal('show');
    });

    // Inisialisasi Select2 setelah modal ditampilkan
    $('#modal_form').on('shown.bs.modal', function () {
        if (isAdmin) {
            $('#karyawan_id').select2({
                dropdownParent: $('#modal_form'),
                placeholder: 'Pilih Karyawan',
                allowClear: true
            });
        }
    });

    // ========== SUBMIT FORM (CREATE/UPDATE) ==========
    $('#form_outsidezone').submit(function(e) {
        e.preventDefault();
        
        let submitBtn = $(this).find('button[type="submit"]');
        if (submitBtn.prop('disabled')) {
            return false;
        }

        submitBtn.prop('disabled', true);
        let originalText = submitBtn.html();
        submitBtn.html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');

        let formData = new FormData(this);
        let id = $('#outsidezone_id').val();
        let method = $('#method').val();
        let url = id ? `/manage-outsidezones/${id}` : "{{ route('manage-outsidezones.store') }}";

        if(method === 'PUT') formData.append('_method', 'PUT');

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                $('#modal_form').modal('hide');
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    showConfirmButton: false,
                    timer: 1500
                });
            },
            error: function(xhr) {
                if(xhr.status === 422){
                    let errors = xhr.responseJSON.errors;
                    $('.is-invalid').removeClass('is-invalid');
                    $('.invalid-feedback').text('');
                    $.each(errors, function(key, value){
                        $(`#${key}`).addClass('is-invalid');
                        $(`#error-${key}`).text(value[0]);
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan'
                    });
                }
            },
            complete: function() {
                submitBtn.prop('disabled', false);
                submitBtn.html(originalText);
            }
        });
    });

    // ========== SHOW DETAIL ==========
    $('#outsidezone-table').on('click', '.btn-show', function() {
        let id = $(this).data('id');
        
        $.ajax({
            url: `/manage-outsidezones/${id}`,
            type: 'GET',
            success: function(response) {
                let data = response.data;
                $('#detail_nama_karyawan').text(data.karyawan?.nama_lengkap || '-');
                $('#detail_periode').text(
                    new Date(data.start_date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) + 
                    ' - ' + 
                    new Date(data.end_date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
                );
                
                let start = new Date(data.start_date);
                let end = new Date(data.end_date);
                let days = Math.ceil((end - start) / (1000 * 60 * 60 * 24)) + 1;
                $('#detail_durasi').text(days + ' hari');
                
                let statusBadge = {
                    'pending': '<span class="badge badge-warning">Pending</span>',
                    'approved': '<span class="badge badge-success">Approved</span>',
                    'reject': '<span class="badge badge-danger">Rejected</span>'
                };
                $('#detail_status').html(statusBadge[data.status] || '-');
                $('#detail_alasan').text(data.alasan || '-');
                $('#detail_approved_by').text(data.atasan?.nama_lengkap || '-');
                $('#detail_approved_at').text(
                    data.approved_at 
                        ? new Date(data.approved_at).toLocaleString('id-ID', { 
                            day: '2-digit', 
                            month: 'short', 
                            year: 'numeric', 
                            hour: '2-digit', 
                            minute: '2-digit' 
                          }) 
                        : '-'
                );
                
                $('#modal_detail').modal('show');
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal memuat data', 'error');
            }
        });
    });

    // ========== EDIT DATA ==========
    $('#outsidezone-table').on('click', '.btn-edit', function() {
        let id = $(this).data('id');
        
        $.get(`/manage-outsidezones/${id}/edit`, function(response) {
            let data = response.data;
            $('#modal_title').text('Edit Outside Zone');
            $('#method').val('PUT');
            $('#outsidezone_id').val(data.id);
            $('#start_date').val(data.start_date);
            $('#end_date').val(data.end_date);
            $('#alasan').val(data.alasan);
            
            if (isAdmin) {
                $('#karyawan_id').val(data.karyawan_id).trigger('change');
                $('#status').val(data.status);
            }
            
            // Reset validation
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            
            $('#modal_form').modal('show');
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal memuat data', 'error');
        });
    });

    // ========== APPROVE/REJECT (ADMIN ONLY) ==========
    $('#outsidezone-table').on('click', '.btn-approve', function() {
        let id = $(this).data('id');
        $('#approve_id').val(id);
        $('#approve_note').val('');
        
        // Reset validation
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        
        $('#modal_approve').modal('show');
    });

    // Variable untuk menyimpan status yang dipilih
    let selectedStatus = '';

    // Set status saat klik button approve
    $('#btn_approve').click(function() {
        selectedStatus = 'approved';
        processApproval();
    });

    // Set status saat klik button reject
    $('#btn_reject').click(function() {
        selectedStatus = 'reject';
        processApproval();
    });

    // Function untuk proses approval
    function processApproval() {
        let approveBtn = $('#btn_approve');
        let rejectBtn = $('#btn_reject');
        
        if (approveBtn.prop('disabled') || rejectBtn.prop('disabled')) {
            return false;
        }

        let id = $('#approve_id').val();
        
        // Disable semua button
        approveBtn.prop('disabled', true);
        rejectBtn.prop('disabled', true);
        
        let originalApproveText = approveBtn.html();
        let originalRejectText = rejectBtn.html();
        
        if (selectedStatus === 'approved') {
            approveBtn.html('<span class="spinner-border spinner-border-sm me-2"></span>Memproses...');
        } else {
            rejectBtn.html('<span class="spinner-border spinner-border-sm me-2"></span>Memproses...');
        }

        $.ajax({
            url: `/manage-outsidezones/${id}/approve`,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                status: selectedStatus
            },
            success: function(response) {
                $('#modal_approve').modal('hide');
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    showConfirmButton: false,
                    timer: 1500
                });
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: xhr.responseJSON?.message || 'Terjadi kesalahan'
                });
            },
            complete: function() {
                approveBtn.prop('disabled', false);
                rejectBtn.prop('disabled', false);
                approveBtn.html(originalApproveText);
                rejectBtn.html(originalRejectText);
            }
        });
    }

    // ========== DELETE DATA ==========
    $('#outsidezone-table').on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus data ini?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/manage-outsidezones/${id}`,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Dihapus!',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 1500
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menghapus data'
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush
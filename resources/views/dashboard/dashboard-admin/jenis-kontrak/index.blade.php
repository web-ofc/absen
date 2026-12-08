@extends('layouts.master')

@section('title', 'Jenis Kontrak')

@section('content')
<!--begin::Card-->
<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2>Jenis Kontrak</h2>
        </div>
        <div class="card-toolbar">
            <button type="button" class="btn btn-primary" id="btn-add">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah Data
            </button>
        </div>
    </div>
    <!--end::Card header-->
    
    <!--begin::Card body-->
    <div class="card-body pt-0">
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="jeniskontrak_table">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th width="50">No</th>
                    <th>Kode Kontrak</th>
                    <th>Nama Kontrak</th>
                    <th>Status Fitur Cuti</th>
                    <th>Tanggal Dibuat</th>
                    <th width="150" class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-600 fw-semibold">
            </tbody>
        </table>
    </div>
    <!--end::Card body-->
</div>
<!--end::Card-->

<!--begin::Modal-->
<div class="modal fade" id="modal_form" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modal_title">Tambah Data</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            
            <form id="form_jeniskontrak">
                @csrf
                <input type="hidden" id="id" name="id">
                <div class="modal-body py-10 px-lg-17">
                    <div class="scroll-y me-n7 pe-7">
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Kode Kontrak</label>
                            <input type="text" class="form-control" placeholder="Masukkan kode kontrak" name="kode_kontrak" id="kode_kontrak" />
                            <div class="invalid-feedback" id="error-kode_kontrak"></div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Nama Kontrak</label>
                            <input type="text" class="form-control" placeholder="Masukkan nama kontrak" name="nama_kontrak" id="nama_kontrak" />
                            <div class="invalid-feedback" id="error-nama_kontrak"></div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Status Fitur Cuti</label>
                            <select class="form-select" name="hidden_fitur_cuti" id="hidden_fitur_cuti">
                                <option value="">Pilih Status</option>
                                <option value="1">Hidden</option>
                                <option value="0">Visible</option>
                            </select>
                            <div class="invalid-feedback" id="error-hidden_fitur_cuti"></div>
                        </div>
                        <!--end::Input group-->
                    </div>
                </div>
                
                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btn-submit">
                        <span class="indicator-label">Simpan</span>
                        <span class="indicator-progress" style="display: none;">
                            Mohon tunggu...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--end::Modal-->
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Setup CSRF Token untuk semua AJAX request
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        
        let table;
        let isEdit = false;
        let editId = null;
        
        // Initialize DataTable
        table = $('#jeniskontrak_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('jeniskontrak.data') }}",
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'kode_kontrak', name: 'kode_kontrak'},
                {data: 'nama_kontrak', name: 'nama_kontrak'},
                {data: 'hidden_fitur_cuti', name: 'hidden_fitur_cuti'},
                {
                    data: 'created_at', 
                    name: 'created_at',
                    render: function(data) {
                        return moment(data).format('DD/MM/YYYY HH:mm');
                    }
                },
                {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end'}
            ],
            language: {
                processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Memuat...',
                emptyTable: 'Tidak ada data',
                info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
                infoFiltered: '(disaring dari _MAX_ total data)',
                lengthMenu: 'Tampilkan _MENU_ data',
                loadingRecords: 'Memuat...',
                search: 'Cari:',
                zeroRecords: 'Data tidak ditemukan',
                paginate: {
                    first: 'Pertama',
                    last: 'Terakhir',
                    next: 'Selanjutnya',
                    previous: 'Sebelumnya'
                }
            }
        });
        
        // Button Add
        $('#btn-add').click(function() {
            isEdit = false;
            editId = null;
            $('#modal_title').text('Tambah Data');
            $('#form_jeniskontrak')[0].reset();
            $('.form-control, .form-select').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            $('#modal_form').modal('show');
        });
        
        // Button Edit
        $(document).on('click', '.btn-edit', function() {
            let id = $(this).data('id');
            isEdit = true;
            editId = id;
            
            $.ajax({
                url: "{{ url('manage-jeniskontrak') }}/" + id + "/edit",
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#modal_title').text('Edit Data');
                        $('#id').val(response.data.id);
                        $('#kode_kontrak').val(response.data.kode_kontrak);
                        $('#nama_kontrak').val(response.data.nama_kontrak);
                        $('#hidden_fitur_cuti').val(response.data.hidden_fitur_cuti ? '1' : '0');
                        $('.form-control, .form-select').removeClass('is-invalid');
                        $('.invalid-feedback').text('');
                        $('#modal_form').modal('show');
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil data'
                    });
                }
            });
        });
        
        // Form Submit
        $('#form_jeniskontrak').submit(function(e) {
            e.preventDefault();
            
            let url = isEdit 
                ? "{{ url('manage-jeniskontrak') }}/" + editId 
                : "{{ route('manage-jeniskontrak.store') }}";
            
            let formData = new FormData(this);
            
            // Add method for Laravel
            if (isEdit) {
                formData.append('_method', 'PUT');
            }
            
            // Disable button and show spinner
            let btnSubmit = $('#btn-submit');
            btnSubmit.prop('disabled', true);
            btnSubmit.find('.indicator-label').hide();
            btnSubmit.find('.indicator-progress').show();
            
            // Clear previous errors
            $('.form-control, .form-select').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $('#modal_form').modal('hide');
                        table.ajax.reload();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 1500
                        });
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, value) {
                            $('#' + key).addClass('is-invalid');
                            $('#error-' + key).text(value[0]);
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON.message || 'Terjadi kesalahan'
                        });
                    }
                },
                complete: function() {
                    // Enable button and hide spinner
                    btnSubmit.prop('disabled', false);
                    btnSubmit.find('.indicator-label').show();
                    btnSubmit.find('.indicator-progress').hide();
                }
            });
        });
        
        // Button Delete
        $(document).on('click', '.btn-delete', function() {
            let id = $(this).data('id');
            
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data akan dihapus secara permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('manage-jeniskontrak') }}/" + id,
                        type: 'POST',
                        data: {
                            _method: 'DELETE',
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            if (response.success) {
                                table.ajax.reload();
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: response.message,
                                    showConfirmButton: false,
                                    timer: 1500
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: xhr.responseJSON.message || 'Terjadi kesalahan'
                            });
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
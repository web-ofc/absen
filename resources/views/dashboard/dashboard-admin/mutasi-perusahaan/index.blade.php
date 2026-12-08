@extends('layouts.master')

@section('title', 'Mutasi Perusahaan')

@section('content')
<!--begin::Card-->
<div class="card card-flush">
    <!--begin::Card header-->
    <div class="card-header align-items-center py-5 gap-2 gap-md-5">
        <div class="card-title">
            <!--begin::Search-->
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-4">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                <input type="text" id="searchInput" class="form-control form-control-solid w-250px ps-12" placeholder="Cari mutasi..." />
            </div>
            <!--end::Search-->
        </div>
        <!--begin::Card toolbar-->
        <div class="card-toolbar flex-row-fluid justify-content-end gap-5">
            <button type="button" class="btn btn-primary" id="addBtn">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah Mutasi
            </button>
        </div>
        <!--end::Card toolbar-->
    </div>
    <!--end::Card header-->
    
    <!--begin::Card body-->
    <div class="card-body pt-0">
        <!--begin::Table-->
        <table id="mutasiTable" class="table align-middle table-row-dashed fs-6 gy-5">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th class="w-10px pe-2">
                        <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                            <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#mutasiTable .form-check-input" value="1" />
                        </div>
                    </th>
                    <th class="min-w-100px">Nama Karyawan</th>
                    <th class="min-w-100px">Tanggal Mutasi</th>
                    <th class="min-w-100px">Jenis Mutasi</th>
                    <th class="min-w-125px">Perusahaan Lama</th>
                    <th class="min-w-125px">Perusahaan Baru</th>
                    <th class="min-w-200px">Dibuat Oleh</th>
                    <th class="min-w-200px">Update Terakhir</th>
                    <th class="text-end min-w-100px">Aksi</th>
                </tr>
            </thead>
            <tbody class="fw-semibold text-gray-600">
            </tbody>
        </table>
        <!--end::Table-->
    </div>
    <!--end::Card body-->
</div>
<!--end::Card-->

<!--begin::Modal - Create/Edit-->
<div class="modal fade" id="mutasiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <!--begin::Modal header-->
            <div class="modal-header" id="kt_modal_header">
                <h2 class="fw-bold" id="modalTitle">Tambah Mutasi Perusahaan</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <!--end::Modal header-->

            <!--begin::Modal body-->
            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                <form id="mutasiForm" class="form">
                    @csrf
                    <input type="hidden" id="id" name="id">
                    <input type="hidden" id="method" name="_method" value="POST">

                    <!--begin::Input group - Karyawan-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Nama Karyawan</label>
                        <select class="form-select form-select-solid" name="karyawan_id" id="karyawan_id" data-control="select2" data-placeholder="Pilih karyawan" data-dropdown-parent="#mutasiModal">
                            <option></option>
                            @foreach ($karyawans as $k)
                                <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" id="error-karyawan_id"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Input group - Tanggal-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Tanggal Mutasi</label>
                        <input type="date" name="tgl_mutasi" id="tgl_mutasi" class="form-control form-control-solid" />
                        <div class="invalid-feedback" id="error-tgl_mutasi"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Input group - Jenis-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Jenis Mutasi</label>
                        <select name="jenis_mutasi" id="jenis_mutasi" class="form-select form-select-solid" data-control="select2" data-placeholder="Pilih jenis mutasi" data-dropdown-parent="#mutasiModal">
                            <option></option>
                            <option value="Mutasi Internal">Mutasi Internal</option>
                            <option value="Mutasi Eksternal">Mutasi Eksternal</option>
                            <option value="Rotasi">Rotasi</option>
                        </select>
                        <div class="invalid-feedback" id="error-jenis_mutasi"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Input group - Perusahaan Lama-->
                    <div class="fv-row mb-7">
                        <label class="fs-6 fw-semibold mb-2">Perusahaan Lama</label>
                        <select name="company_lama_id" id="company_lama_id" class="form-select form-select-solid" data-control="select2" data-placeholder="Pilih perusahaan lama (opsional)" data-allow-clear="true" data-dropdown-parent="#mutasiModal">
                            <option></option>
                            @foreach ($companies as $c)
                                <option value="{{ $c->id }}">{{ $c->company_name }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" id="error-company_lama_id"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Input group - Perusahaan Baru-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Perusahaan Baru</label>
                        <select name="company_baru_id" id="company_baru_id" class="form-select form-select-solid" data-control="select2" data-placeholder="Pilih perusahaan baru" data-dropdown-parent="#mutasiModal">
                            <option></option>
                            @foreach ($companies as $c)
                                <option value="{{ $c->id }}">{{ $c->company_name }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" id="error-company_baru_id"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Actions-->
                    <div class="text-center pt-15">
                        <button type="reset" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="saveBtn" class="btn btn-primary">
                            <span class="indicator-label">Simpan</span>
                            <span class="indicator-progress">Menyimpan... 
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                        </button>
                    </div>
                    <!--end::Actions-->
                </form>
            </div>
            <!--end::Modal body-->
        </div>
    </div>
</div>
<!--end::Modal-->
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let modal = new bootstrap.Modal(document.getElementById('mutasiModal'));
    let form = $('#mutasiForm');
    let saveBtn = $('#saveBtn');
    let isEdit = false;

    // Initialize DataTable
    let table = $('#mutasiTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('mutasiperusahaan.data') }}",
        columns: [
            { 
                data: 'DT_RowIndex', 
                name: 'DT_RowIndex', 
                orderable: false, 
                searchable: false,
                className: 'text-center'
            },
            { data: 'karyawan_name', name: 'karyawan_name' },
            { data: 'tgl_mutasi_formatted', name: 'tgl_mutasi' },
            { data: 'jenis_badge', name: 'jenis_mutasi', orderable: false },
            { data: 'company_lama_name', name: 'company_lama_name' },
            { data: 'company_baru_name', name: 'company_baru_name' },
            { data: 'created_by', name: 'created_by' },
            { data: 'updated_by', name: 'updated_by' },
            { 
                data: 'action', 
                name: 'action', 
                orderable: false, 
                searchable: false, 
                className: 'text-end' 
            }
        ],
        order: [[2, 'desc']],
        pageLength: 10,
        
    });

    // Custom search
    $('#searchInput').on('keyup', function() {
        table.search(this.value).draw();
    });

    // Clear validation errors
    function clearValidationErrors() {
        $('.form-control, .form-select').removeClass('is-invalid');
        $('.invalid-feedback').text('');
    }

    // Show validation errors
    function showValidationErrors(errors) {
        clearValidationErrors();
        $.each(errors, function(field, messages) {
            let input = $(`[name="${field}"]`);
            input.addClass('is-invalid');
            $(`#error-${field}`).text(messages[0]);
        });
    }

    // Tambah data
    $('#addBtn').click(function() {
        isEdit = false;
        form.trigger('reset');
        $('#id').val('');
        $('#method').val('POST');
        $('#modalTitle').text('Tambah Mutasi Perusahaan');
        clearValidationErrors();
        
        // Reset select2
        $('[data-control="select2"]').val(null).trigger('change');
        
        modal.show();
    });

    // Simpan data (Create/Update)
    form.submit(function(e) {
        e.preventDefault();
        
        // Disable button and show loading
        saveBtn.attr('data-kt-indicator', 'on').prop('disabled', true);
        clearValidationErrors();

        let id = $('#id').val();
        let url = id ? `/manage-mutasiperusahaan/${id}` : "{{ route('manage-mutasiperusahaan.store') }}";
        let method = id ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            method: method,
            data: form.serialize(),
            success: function(res) {
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        showConfirmButton: false,
                        timer: 1500
                    });
                    modal.hide();
                    table.ajax.reload();
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    // Validation error
                    showValidationErrors(xhr.responseJSON.errors);
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        text: xhr.responseJSON.message || 'Periksa kembali form Anda',
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan pada server',
                    });
                }
            },
            complete: function() {
                saveBtn.removeAttr('data-kt-indicator').prop('disabled', false);
            }
        });
    });

    // Edit data
    $(document).on('click', '.editBtn', function() {
        isEdit = true;
        let id = $(this).data('id');
        
        $.ajax({
            url: `/manage-mutasiperusahaan/${id}/edit`,
            method: 'GET',
            success: function(data) {
                $('#modalTitle').text('Edit Mutasi Perusahaan');
                $('#id').val(data.id);
                $('#method').val('PUT');
                $('#tgl_mutasi').val(data.tgl_mutasi);
                
                // Set select2 values
                $('#karyawan_id').val(data.karyawan_id).trigger('change');
                $('#jenis_mutasi').val(data.jenis_mutasi).trigger('change');
                $('#company_lama_id').val(data.company_lama_id).trigger('change');
                $('#company_baru_id').val(data.company_baru_id).trigger('change');
                
                clearValidationErrors();
                modal.show();
            },
            error: function() {
                Swal.fire('Error', 'Data tidak dapat dimuat', 'error');
            }
        });
    });

    // Hapus data
    $(document).on('click', '.deleteBtn', function() {
        let id = $(this).data('id');
        
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Data mutasi ini akan dihapus secara permanen!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/manage-mutasiperusahaan/${id}`,
                    method: 'DELETE',
                    data: { 
                        _token: "{{ csrf_token() }}" 
                    },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Terhapus!',
                                text: res.message,
                                showConfirmButton: false,
                                timer: 1500
                            });
                            table.ajax.reload();
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan saat menghapus data',
                        });
                    }
                });
            }
        });
    });

    // Reset modal on close
    $('#mutasiModal').on('hidden.bs.modal', function() {
        form.trigger('reset');
        clearValidationErrors();
    });
});
</script>
@endpush
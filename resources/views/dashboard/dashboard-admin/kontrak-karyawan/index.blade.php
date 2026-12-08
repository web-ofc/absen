@extends('layouts.master')

@section('title', 'Kontrak Karyawan')

@section('content')
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0">
                    Kontrak Karyawan
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-400 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Kontrak Karyawan</li>
                </ul>
            </div>
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container">
            
            <!--begin::Card-->
            <div class="card">
                <!--begin::Card header-->
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <div class="d-flex align-items-center position-relative my-1">
                            <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <input type="text" id="search-input" class="form-control form-control-solid w-250px ps-13" placeholder="Search kontrak..." />
                        </div>
                    </div>
                    <div class="card-toolbar">
                        <div class="d-flex justify-content-end">
                            <button type="button" class="btn btn-primary" id="btn-add">
                                <i class="ki-duotone ki-plus fs-2"></i>
                                Tambah Kontrak
                            </button>
                        </div>
                    </div>
                </div>
                <!--end::Card header-->

                <!--begin::Card body-->
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kontrak-table">
                            <thead>
                                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                                    <th class="w-10px pe-2">#</th>
                                    <th class="min-w-125px">Nama Karyawan</th>
                                    <th class="min-w-100px">NIK</th>
                                    <th class="min-w-100px">No Kontrak</th>
                                    <th class="min-w-150px">Jenis Kontrak</th>
                                    <th class="min-w-150px">Periode Kontrak</th>
                                    <th class="min-w-100px">Status</th>
                                    <th class="min-w-100px">File Kontrak</th>
                                    <th class="min-w-125px">Dibuat Oleh</th>
                                    <th class="min-w-125px">Update Terakhir</th>
                                    <th class="text-end min-w-100px">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold">
                            </tbody>
                        </table>
                    </div>
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->

        </div>
    </div>
    <!--end::Content-->
</div>

<!--begin::Modal-->
<div class="modal fade" id="kt_modal_kontrak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header" id="kt_modal_kontrak_header">
                <h2 class="fw-bold" id="modal-title">Tambah Kontrak Karyawan</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="kt_modal_kontrak_form" class="form">
                @csrf
                <input type="hidden" id="kontrak_id" name="kontrak_id">
                
                <div class="modal-body py-10 px-lg-17">
                    <div class="scroll-y me-n7 pe-7" id="kt_modal_kontrak_scroll" data-kt-scroll="true" data-kt-scroll-activate="{default: false, lg: true}" data-kt-scroll-max-height="auto" data-kt-scroll-dependencies="#kt_modal_kontrak_header" data-kt-scroll-wrappers="#kt_modal_kontrak_scroll" data-kt-scroll-offset="300px">
                        
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Karyawan</label>
                            <select class="form-select form-select-solid" id="karyawan_id" name="karyawan_id" data-control="select2" data-placeholder="Pilih karyawan..." data-dropdown-parent="#kt_modal_kontrak">
                                <option></option>
                            </select>
                            <div class="invalid-feedback" id="error-karyawan_id"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">No Kontrak</label>
                            <input type="text" class="form-control form-control-solid" id="no_kontrak" name="no_kontrak" placeholder="Masukkan nomor kontrak" />
                            <div class="invalid-feedback" id="error-no_kontrak"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Jenis Kontrak</label>
                            <select class="form-select form-select-solid" id="jenis_kontrak_id" name="jenis_kontrak_id" data-control="select2" data-placeholder="Pilih jenis kontrak..." data-dropdown-parent="#kt_modal_kontrak">
                                <option></option>
                            </select>
                            <div class="invalid-feedback" id="error-jenis_kontrak_id"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group-->
                        <div class="row g-9 mb-7">
                            <div class="col-md-6 fv-row">
                                <label class="required fs-6 fw-semibold mb-2">Tanggal Mulai</label>
                                <input type="date" class="form-control form-control-solid" id="start_date_kontrak" name="start_date_kontrak" />
                                <div class="invalid-feedback" id="error-start_date_kontrak"></div>
                            </div>
                            <div class="col-md-6 fv-row">
                                <label class="fs-6 fw-semibold mb-2">Tanggal Akhir</label>
                                <input type="date" class="form-control form-control-solid" id="end_date_kontrak" name="end_date_kontrak" />
                                <div class="invalid-feedback" id="error-end_date_kontrak"></div>
                                <div class="form-text">Kosongkan jika kontrak tidak tetap</div>
                            </div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="fs-6 fw-semibold mb-2">File Kontrak</label>
                            <input type="file" class="form-control form-control-solid" id="file_kontrak" name="file_kontrak" accept=".pdf,.doc,.docx" />
                            <div class="form-text">Format: PDF, DOC, DOCX. Max: 2MB</div>
                            <div class="invalid-feedback" id="error-file_kontrak"></div>
                            <div id="current-file-info" class="mt-2 d-none">
                                <small class="text-muted">
                                    File saat ini: <a href="#" id="current-file-link" target="_blank" class="text-primary">Lihat file</a>
                                </small>
                            </div>
                        </div>
                        <!--end::Input group-->

                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="reset" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="kt_modal_kontrak_submit" class="btn btn-primary">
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
    "use strict";

    let table;
    let modal;
    let form;
    let submitButton;

    $(document).ready(function() {
        // Setup CSRF Token
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        // Initialize modal
        modal = new bootstrap.Modal(document.getElementById('kt_modal_kontrak'));
        form = document.getElementById('kt_modal_kontrak_form');
        submitButton = document.getElementById('kt_modal_kontrak_submit');

        // Initialize DataTable
        initDataTable();

        // Initialize Select2 for karyawan
        $('#karyawan_id').select2({
            ajax: {
                url: '{{ route("get.karyawan") }}',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return {
                        q: params.term,
                        page: params.page || 1
                    };
                },
                processResults: function(data) {
                    return {
                        results: data.results
                    };
                },
                cache: true
            },
            placeholder: 'Pilih karyawan...',
            minimumInputLength: 0,
            allowClear: true
        });

        // Initialize Select2 for jenis kontrak
        $('#jenis_kontrak_id').select2({
            ajax: {
                url: '{{ route("get.jeniskontrak") }}',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return {
                        q: params.term,
                        page: params.page || 1
                    };
                },
                processResults: function(data) {
                    return {
                        results: data.results
                    };
                },
                cache: true
            },
            placeholder: 'Pilih jenis kontrak...',
            minimumInputLength: 0,
            allowClear: true
        });

        // Add button
        $('#btn-add').on('click', function() {
            resetForm();
            $('#modal-title').text('Tambah Kontrak Karyawan');
            modal.show();
        });

        // Edit button
        $(document).on('click', '.btn-edit', function() {
            const id = $(this).data('id');
            editKontrak(id);
        });

        // Delete button
        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id');
            deleteKontrak(id);
        });

        // Form submit
        $(form).on('submit', function(e) {
            e.preventDefault();
            submitForm();
        });

        // Search
        $('#search-input').on('keyup', function() {
            table.search(this.value).draw();
        });
    });

    function initDataTable() {
        table = $('#kontrak-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route("kontrak.data") }}',
                type: 'GET'
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'karyawan_nama', name: 'karyawan.nama_lengkap' },
                { data: 'karyawan_nik', name: 'karyawan.nik' },
                { data: 'no_kontrak', name: 'no_kontrak' },
                { data: 'jenis_kontrak_nama', name: 'jenisKontrak.nama_kontrak' },
                { data: 'periode_kontrak', name: 'periode_kontrak', orderable: false },
                { data: 'status_kontrak', name: 'status_kontrak', orderable: false },
                { data: 'file_kontrak', name: 'file_kontrak', orderable: false },
                { data: 'created_by', name: 'created_by' },
                { data: 'updated_by', name: 'updated_by' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' }
            ],
            order: [[1, 'asc']],
            columnDefs: [
                { targets: 0, className: 'text-center' }
            ],
            language: {
                processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Memuat...',
                emptyTable: 'Tidak ada data',
                info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '(difilter dari _MAX_ total data)',
                lengthMenu: 'Tampilkan _MENU_ data',
                search: 'Cari:',
                paginate: {
                    first: 'Pertama',
                    last: 'Terakhir',
                    next: 'Selanjutnya',
                    previous: 'Sebelumnya'
                }
            }
        });
    }

    function resetForm() {
        form.reset();
        $('#kontrak_id').val('');
        $('#karyawan_id').val(null).trigger('change');
        $('#jenis_kontrak_id').val(null).trigger('change');
        $('#current-file-info').addClass('d-none');
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
    }

    function editKontrak(id) {
        $.ajax({
            url: `/manage-kontrak/${id}`,
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    const data = response.data;
                    
                    $('#modal-title').text('Edit Kontrak Karyawan');
                    $('#kontrak_id').val(data.id);
                    
                    // Set karyawan dengan Select2
                    if (data.karyawan) {
                        const karyawanOption = new Option(
                            data.karyawan.nama_lengkap + ' (' + data.karyawan.nik + ')',
                            data.karyawan.id,
                            true,
                            true
                        );
                        $('#karyawan_id').append(karyawanOption).trigger('change');
                    }
                    
                    // Set jenis kontrak dengan Select2
                    if (data.jenis_kontrak) {
                        const jenisKontrakOption = new Option(
                            data.jenis_kontrak.nama_kontrak + ' (' + data.jenis_kontrak.kode_kontrak + ')',
                            data.jenis_kontrak.id,
                            true,
                            true
                        );
                        $('#jenis_kontrak_id').append(jenisKontrakOption).trigger('change');
                    }
                    
                    $('#no_kontrak').val(data.no_kontrak);
                    $('#start_date_kontrak').val(data.start_date_kontrak);
                    $('#end_date_kontrak').val(data.end_date_kontrak);
                    
                    // Show current file info if exists
                    if (data.file_kontrak) {
                        $('#current-file-info').removeClass('d-none');
                        $('#current-file-link').attr('href', `/storage/${data.file_kontrak}`);
                    }
                    
                    modal.show();
                }
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Gagal mengambil data kontrak'
                });
            }
        });
    }

    function submitForm() {
        const formData = new FormData(form);
        const kontrakId = $('#kontrak_id').val();
        const url = kontrakId ? `/manage-kontrak/${kontrakId}` : '{{ route("manage-kontrak.store") }}';
        
        if (kontrakId) {
            formData.append('_method', 'PUT');
        }

        // Show loading
        submitButton.disabled = true;
        submitButton.querySelector('.indicator-label').style.display = 'none';
        submitButton.querySelector('.indicator-progress').style.display = 'inline-block';

        // Clear previous errors
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: response.message,
                        showConfirmButton: false,
                        timer: 1500
                    });
                    
                    modal.hide();
                    table.ajax.reload();
                    resetForm();
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    
                    $.each(errors, function(key, value) {
                        const input = $(`#${key}`);
                        input.addClass('is-invalid');
                        $(`#error-${key}`).text(value[0]);
                    });
                    
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        text: 'Silakan periksa kembali form Anda'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan saat menyimpan data'
                    });
                }
            },
            complete: function() {
                // Hide loading
                submitButton.disabled = false;
                submitButton.querySelector('.indicator-label').style.display = 'inline-block';
                submitButton.querySelector('.indicator-progress').style.display = 'none';
            }
        });
    }

    function deleteKontrak(id) {
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Data kontrak akan dihapus permanen!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/manage-kontrak/${id}`,
                    type: 'DELETE',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Terhapus!',
                                text: response.message,
                                showConfirmButton: false,
                                timer: 1500
                            });
                            
                            table.ajax.reload();
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Oops...',
                            text: xhr.responseJSON?.message || 'Gagal menghapus data'
                        });
                    }
                });
            }
        });
    }
</script>
@endpush
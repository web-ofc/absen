@extends('layouts.master')

@section('content')
<div class="app-main flex-column flex-row-fluid" id="kt_app_main">
    <div class="d-flex flex-column flex-column-fluid">
        <!--begin::Toolbar-->
        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
            <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
                <!--begin::Page title-->
                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                    <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                        Balance Cuti
                    </h1>
                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Balance Cuti</li>
                    </ul>
                </div>
                <!--end::Page title-->
            </div>
        </div>
        <!--end::Toolbar-->

        <!--begin::Content-->
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="">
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
                                <input type="text" id="kt_search" class="form-control form-control-solid w-250px ps-13" placeholder="Cari balance cuti..." />
                            </div>
                        </div>
                        <div class="card-toolbar">
                            <div class="d-flex justify-content-end gap-2" data-kt-user-table-toolbar="base">
                                <button type="button" class="btn btn-light-danger" id="btn_open_bulk_balance_minus_from_balance">
                                    <i class="ki-duotone ki-check-square fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    Cuti Minus → Unpaid Leave
                                    <span id="badge_minus_count" class="badge badge-danger ms-2 d-none">0</span>
                                </button>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_add_balance">
                                    <i class="ki-duotone ki-plus fs-2"></i>
                                    Tambah Balance
                                </button>
                            </div>
                        </div>
                    </div>
                    <!--end::Card header-->

                    <!--begin::Card body-->
                    <div class="card-body py-4">
                        <!--begin::Table-->
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_balance_cuti_table">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-50px">No</th>
                                    <th class="min-w-200px">Karyawan</th>
                                    <th class="min-w-100px">Periode</th>
                                    <th class="min-w-100px">Balance</th>
                                    <th class="min-w-150px">Keterangan</th>
                                    <th class="min-w-125px">Tanggal Dibuat</th>
                                    <th class="text-end min-w-100px">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold">
                            </tbody>
                        </table>
                        <!--end::Table-->
                    </div>
                    <!--end::Card body-->
                </div>
                <!--end::Card-->
            </div>
        </div>
        <!--end::Content-->
    </div>
</div>

<!--begin::Modal Add Balance-->
<div class="modal fade" id="kt_modal_add_balance" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header" id="kt_modal_add_balance_header">
                <h2 class="fw-bold">Tambah Balance Cuti</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <div class="modal-body px-5 my-7">
                <form id="kt_modal_add_balance_form" class="form">
                    <div class="d-flex flex-column scroll-y px-5 px-lg-10" id="kt_modal_add_balance_scroll">
                        
                        <!--begin::Input group - Karyawan-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Karyawan</label>
                            <select class="form-select form-select-solid" data-control="select2" data-dropdown-parent="#kt_modal_add_balance" data-placeholder="Pilih Karyawan" name="karyawan_id" id="add_karyawan_id">
                                <option value="">Pilih Karyawan</option>
                            </select>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group - Periode-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Periode Cuti</label>
                            <select class="form-select form-select-solid" data-control="select2" data-dropdown-parent="#kt_modal_add_balance" data-placeholder="Pilih Periode" name="periodecuti_id" id="add_periodecuti_id">
                                <option value="">Pilih Periode</option>
                            </select>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group - Balance Amount-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Jumlah Balance</label>
                            <input type="number" class="form-control form-control-solid" placeholder="Masukkan jumlah balance" name="balance_amount" id="add_balance_amount" step="0.5" />
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group - Keterangan-->
                        <div class="fv-row mb-7">
                            <label class="fw-semibold fs-6 mb-2">Keterangan</label>
                            <textarea class="form-control form-control-solid" rows="3" placeholder="Keterangan (optional)" name="keterangan" id="add_keterangan"></textarea>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                    </div>

                    <div class="text-center pt-10">
                        <button type="reset" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="kt_modal_add_balance_submit">
                            <span class="indicator-label">Simpan</span>
                            <span class="indicator-progress">Please wait...
                                <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!--end::Modal Add-->

<!--begin::Modal Edit Balance-->
<div class="modal fade" id="kt_modal_edit_balance" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header" id="kt_modal_edit_balance_header">
                <h2 class="fw-bold">Edit Balance Cuti</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <div class="modal-body px-5 my-7">
                <form id="kt_modal_edit_balance_form" class="form">
                    <input type="hidden" name="balance_id" id="edit_balance_id">
                    
                    <div class="d-flex flex-column scroll-y px-5 px-lg-10" id="kt_modal_edit_balance_scroll">
                        
                        <!--begin::Input group - Karyawan-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Karyawan</label>
                            <select class="form-select form-select-solid" data-control="select2" data-dropdown-parent="#kt_modal_edit_balance" data-placeholder="Pilih Karyawan" name="karyawan_id" id="edit_karyawan_id">
                                <option value="">Pilih Karyawan</option>
                            </select>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group - Periode-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Periode Cuti</label>
                            <select class="form-select form-select-solid" data-control="select2" data-dropdown-parent="#kt_modal_edit_balance" data-placeholder="Pilih Periode" name="periodecuti_id" id="edit_periodecuti_id">
                                <option value="">Pilih Periode</option>
                            </select>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group - Balance Amount-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Jumlah Balance</label>
                            <input type="number" class="form-control form-control-solid" placeholder="Masukkan jumlah balance" name="balance_amount" id="edit_balance_amount" step="0.5" />
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group - Keterangan-->
                        <div class="fv-row mb-7">
                            <label class="fw-semibold fs-6 mb-2">Keterangan</label>
                            <textarea class="form-control form-control-solid" rows="3" placeholder="Keterangan (optional)" name="keterangan" id="edit_keterangan"></textarea>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                    </div>

                    <div class="text-center pt-10">
                        <button type="reset" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="kt_modal_edit_balance_submit">
                            <span class="indicator-label">Update</span>
                            <span class="indicator-progress">Please wait...
                                <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!--end::Modal Edit-->

@include('dashboard.dashboard-admin.saldo-cuti.partials.modal-bulk-balance-minus')

@endsection

@push('scripts')
<script>
    "use strict";

    var KTBalanceCutiList = function () {
        var table;
        var datatable;

        var initDatatable = function () {
            datatable = $('#kt_balance_cuti_table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('balancecuti.data') }}",
                    type: 'GET'
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'karyawan_nama', name: 'karyawan.nama_lengkap' },
                    { data: 'periode', name: 'periodeCuti.periode_tahun' },
                    { data: 'balance_amount', name: 'balance_amount' },
                    { data: 'keterangan', name: 'keterangan', defaultContent: '-' },
                    { data: 'created_at_formatted', name: 'created_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                order: [[5, 'desc']],
                columnDefs: [
                    { targets: 0, className: 'text-center' },
                    { targets: 3, className: 'text-end' }
                ],
                language: {
                    emptyTable: "Tidak ada data balance cuti",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                    infoFiltered: "(difilter dari _MAX_ total data)",
                    lengthMenu: "Tampilkan _MENU_ data",
                    loadingRecords: "Memuat...",
                    processing: "Memproses...",
                    search: "Cari:",
                    zeroRecords: "Data tidak ditemukan",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "Selanjutnya",
                        previous: "Sebelumnya"
                    }
                }
            });

            table = datatable.$;

            // Search
            $('#kt_search').on('keyup', function () {
                datatable.search(this.value).draw();
            });
        };

        // Init Select2 untuk Modal Add
        var initAddSelect2 = function() {
            // Karyawan Select2
            $('#add_karyawan_id').select2({
                ajax: {
                    url: "{{ route('balancecuti.karyawan-list') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: data.results
                        };
                    },
                    cache: true
                },
                placeholder: 'Pilih Karyawan',
                minimumInputLength: 0,
                dropdownParent: $('#kt_modal_add_balance')
            });

            // Periode Select2
            $('#add_periodecuti_id').select2({
                ajax: {
                    url: "{{ route('balancecuti.periode-list') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: data.results
                        };
                    },
                    cache: true
                },
                placeholder: 'Pilih Periode',
                minimumInputLength: 0,
                dropdownParent: $('#kt_modal_add_balance')
            });
        };

        // Init Select2 untuk Modal Edit
        var initEditSelect2 = function() {
            // Karyawan Select2
            $('#edit_karyawan_id').select2({
                ajax: {
                    url: "{{ route('balancecuti.karyawan-list') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: data.results
                        };
                    },
                    cache: true
                },
                placeholder: 'Pilih Karyawan',
                minimumInputLength: 0,
                dropdownParent: $('#kt_modal_edit_balance')
            });

            // Periode Select2
            $('#edit_periodecuti_id').select2({
                ajax: {
                    url: "{{ route('balancecuti.periode-list') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: data.results
                        };
                    },
                    cache: true
                },
                placeholder: 'Pilih Periode',
                minimumInputLength: 0,
                dropdownParent: $('#kt_modal_edit_balance')
            });
        };

        // Handle Add Form Submit
        var handleAddSubmit = function() {
            const form = document.getElementById('kt_modal_add_balance_form');
            const submitButton = document.getElementById('kt_modal_add_balance_submit');

            $(form).on('submit', function(e) {
                e.preventDefault();

                submitButton.setAttribute('data-kt-indicator', 'on');
                submitButton.disabled = true;

                // Clear previous errors
                $(form).find('.is-invalid').removeClass('is-invalid');
                $(form).find('.invalid-feedback').html('');

                const formData = {
                    karyawan_id: $('#add_karyawan_id').val(),
                    periodecuti_id: $('#add_periodecuti_id').val(),
                    balance_amount: $('#add_balance_amount').val(),
                    keterangan: $('#add_keterangan').val(),
                    confirm: form.dataset.confirm || 0,
                    _token: '{{ csrf_token() }}'
                };

                $.ajax({
                    url: "{{ route('manage-balancecuti.store') }}",
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        submitButton.removeAttribute('data-kt-indicator');
                        submitButton.disabled = false;
                        form.dataset.confirm = '';

                        Swal.fire({
                            text: response.message,
                            icon: "success",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        }).then(function() {
                            $('#kt_modal_add_balance').modal('hide');
                            form.reset();
                            $('#add_karyawan_id').val(null).trigger('change');
                            $('#add_periodecuti_id').val(null).trigger('change');
                            datatable.ajax.reload();
                        });
                    },
                    error: function(xhr) {
                        submitButton.removeAttribute('data-kt-indicator');
                        submitButton.disabled = false;
                        form.dataset.confirm = '';

                        if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON.needs_confirm) {
                            Swal.fire({
                                title: 'Balance melebihi jatah',
                                text: xhr.responseJSON.message,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Tetap simpan',
                                cancelButtonText: 'Batal',
                                buttonsStyling: false,
                                customClass: { confirmButton: 'btn btn-warning me-2', cancelButton: 'btn btn-light' }
                            }).then(function (r) {
                                if (r.isConfirmed) {
                                    form.dataset.confirm = '1';
                                    $(form).trigger('submit');
                                }
                            });
                            return;
                        }

                        if (xhr.status === 422) {
                            const errors = xhr.responseJSON.errors;
                            
                            $.each(errors, function(key, value) {
                                const input = $('[name="' + key + '"]');
                                input.addClass('is-invalid');
                                input.closest('.fv-row').find('.invalid-feedback').html(value[0]);
                            });

                            Swal.fire({
                                text: xhr.responseJSON.message || "Mohon periksa kembali form anda.",
                                icon: "error",
                                buttonsStyling: false,
                                confirmButtonText: "Ok",
                                customClass: {
                                    confirmButton: "btn btn-primary"
                                }
                            });
                        } else {
                            Swal.fire({
                                text: "Terjadi kesalahan. Silakan coba lagi.",
                                icon: "error",
                                buttonsStyling: false,
                                confirmButtonText: "Ok",
                                customClass: {
                                    confirmButton: "btn btn-primary"
                                }
                            });
                        }
                    }
                });
            });
        };

        // Handle Edit Form Submit
        var handleEditSubmit = function() {
            const form = document.getElementById('kt_modal_edit_balance_form');
            const submitButton = document.getElementById('kt_modal_edit_balance_submit');

            $(form).on('submit', function(e) {
                e.preventDefault();

                submitButton.setAttribute('data-kt-indicator', 'on');
                submitButton.disabled = true;

                // Clear previous errors
                $(form).find('.is-invalid').removeClass('is-invalid');
                $(form).find('.invalid-feedback').html('');

                const balanceId = $('#edit_balance_id').val();
                const formData = {
                    karyawan_id: $('#edit_karyawan_id').val(),
                    periodecuti_id: $('#edit_periodecuti_id').val(),
                    balance_amount: $('#edit_balance_amount').val(),
                    keterangan: $('#edit_keterangan').val(),
                    confirm: form.dataset.confirm || 0,
                    _token: '{{ csrf_token() }}',
                    _method: 'PUT'
                };

                $.ajax({
                    url: "{{ url('manage-balancecuti') }}/" + balanceId,
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        submitButton.removeAttribute('data-kt-indicator');
                        submitButton.disabled = false;
                        form.dataset.confirm = '';

                        Swal.fire({
                            text: response.message,
                            icon: "success",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        }).then(function() {
                            $('#kt_modal_edit_balance').modal('hide');
                            form.reset();
                            datatable.ajax.reload();
                        });
                    },
                    error: function(xhr) {
                        submitButton.removeAttribute('data-kt-indicator');
                        submitButton.disabled = false;
                        form.dataset.confirm = '';

                        if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON.needs_confirm) {
                            Swal.fire({
                                title: 'Balance melebihi jatah',
                                text: xhr.responseJSON.message,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Tetap simpan',
                                cancelButtonText: 'Batal',
                                buttonsStyling: false,
                                customClass: { confirmButton: 'btn btn-warning me-2', cancelButton: 'btn btn-light' }
                            }).then(function (r) {
                                if (r.isConfirmed) {
                                    form.dataset.confirm = '1';
                                    $(form).trigger('submit');
                                }
                            });
                            return;
                        }

                        if (xhr.status === 422) {
                            const errors = xhr.responseJSON.errors;
                            
                            $.each(errors, function(key, value) {
                                const input = $('#edit_' + key);
                                input.addClass('is-invalid');
                                input.closest('.fv-row').find('.invalid-feedback').html(value[0]);
                            });

                            Swal.fire({
                                text: xhr.responseJSON.message || "Mohon periksa kembali form anda.",
                                icon: "error",
                                buttonsStyling: false,
                                confirmButtonText: "Ok",
                                customClass: {
                                    confirmButton: "btn btn-primary"
                                }
                            });
                        } else {
                            Swal.fire({
                                text: "Terjadi kesalahan. Silakan coba lagi.",
                                icon: "error",
                                buttonsStyling: false,
                                confirmButtonText: "Ok",
                                customClass: {
                                    confirmButton: "btn btn-primary"
                                }
                            });
                        }
                    }
                });
            });
        };

        return {
            init: function () {
                initDatatable();
                initAddSelect2();
                initEditSelect2();
                handleAddSubmit();
                handleEditSubmit();
            }
        };
    }();

    // Edit Balance Function
    window.editBalance = function(balanceId) {
        // Clear form first
        $('#kt_modal_edit_balance_form')[0].reset();
        $('#edit_karyawan_id').val(null).trigger('change');
        $('#edit_periodecuti_id').val(null).trigger('change');
        
        // Get data
        $.ajax({
            url: "{{ url('manage-balancecuti') }}/" + balanceId,
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    const data = response.data;
                    
                    // Set balance ID
                    $('#edit_balance_id').val(data.id);
                    
                    // Set Karyawan dengan option baru
                    const karyawanOption = new Option(data.karyawan_nama, data.karyawan_id, true, true);
                    $('#edit_karyawan_id').append(karyawanOption).trigger('change');
                    
                    // Set Periode dengan option baru
                    const periodeOption = new Option(data.periode_text, data.periodecuti_id, true, true);
                    $('#edit_periodecuti_id').append(periodeOption).trigger('change');
                    
                    // Set other fields
                    $('#edit_balance_amount').val(data.balance_amount);
                    $('#edit_keterangan').val(data.keterangan);
                    
                    // Show modal
                    $('#kt_modal_edit_balance').modal('show');
                }
            },
            error: function(xhr) {
                Swal.fire({
                    text: "Gagal mengambil data balance.",
                    icon: "error",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
            }
        });
    };

    // Delete Balance Function
    window.deleteBalance = function(balanceId) {
        Swal.fire({
            text: "Apakah Anda yakin ingin menghapus balance cuti ini?",
            icon: "warning",
            showCancelButton: true,
            buttonsStyling: false,
            confirmButtonText: "Ya, hapus!",
            cancelButtonText: "Batal",
            customClass: {
                confirmButton: "btn btn-danger",
                cancelButton: "btn btn-secondary"
            }
        }).then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('manage-balancecuti') }}/" + balanceId,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        Swal.fire({
                            text: response.message,
                            icon: "success",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        }).then(function() {
                            $('#kt_balance_cuti_table').DataTable().ajax.reload(null, false);
                            if (typeof window.refreshMinusBadgeCount === 'function') {
                                window.refreshMinusBadgeCount("{{ $currentPeriode->id ?? '' }}");
                            }
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            text: "Gagal menghapus data.",
                            icon: "error",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                    }
                });
            }
        });
    };

    // Reset form saat modal ditutup
    $('#kt_modal_add_balance').on('hidden.bs.modal', function () {
        $('#kt_modal_add_balance_form')[0].reset();
        $('#add_karyawan_id').val(null).trigger('change');
        $('#add_periodecuti_id').val(null).trigger('change');
        $(this).find('.is-invalid').removeClass('is-invalid');
        $(this).find('.invalid-feedback').html('');
    });

    $('#kt_modal_edit_balance').on('hidden.bs.modal', function () {
        $('#kt_modal_edit_balance_form')[0].reset();
        $('#edit_karyawan_id').val(null).trigger('change');
        $('#edit_periodecuti_id').val(null).trigger('change');
        $(this).find('.is-invalid').removeClass('is-invalid');
        $(this).find('.invalid-feedback').html('');
    });

    // On document ready
    KTUtil.onDOMContentLoaded(function () {
        KTBalanceCutiList.init();

        $('#btn_open_bulk_balance_minus_from_balance').on('click', function () {
            window.openBulkBalanceMinusModal("{{ $currentPeriode->id ?? '' }}");
        });

        if (typeof window.refreshMinusBadgeCount === 'function') {
            window.refreshMinusBadgeCount("{{ $currentPeriode->id ?? '' }}");
        }
    });
</script>
@endpush
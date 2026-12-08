@extends('layouts.master')

@section('title', 'Izin Pulang Cepat')

@section('content')
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    Izin Pulang Cepat
                </h1>
            </div>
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
                            <i class="ki-outline ki-magnifier fs-3 position-absolute ms-5"></i>
                            <input type="text" id="search-input" class="form-control form-control-solid w-250px ps-13" placeholder="Search..."/>
                        </div>
                    </div>
                    <div class="card-toolbar">
                        <button type="button" class="btn btn-primary" onclick="addData()">
                            <i class="ki-outline ki-plus fs-2"></i>
                            Tambah Izin Pulang Cepat
                        </button>
                    </div>
                </div>
                <!--end::Card header-->

                <!--begin::Card body-->
                <div class="card-body py-4">
                    <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_izin">
                        <thead>
                            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                <th class="min-w-50px">No</th>
                                <th class="min-w-150px">Karyawan</th>
                                <th class="min-w-150px">Atasan</th>
                                <th class="min-w-100px">Tanggal</th>
                                <th class="min-w-200px">Alasan</th>
                                <th class="min-w-100px">Status</th>
                                <th class="min-w-100px">Approved At</th>
                                <th class="min-w-100px">Dibuat Oleh</th>
                                <th class="min-w-100px">Update Terakhir</th>
                                <th class="text-end min-w-100px">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 fw-semibold">
                        </tbody>
                    </table>
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->
        </div>
    </div>
    <!--end::Content-->
</div>

<!--begin::Modal-->
<div class="modal fade" id="kt_modal_izin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header" id="kt_modal_izin_header">
                <h2 class="fw-bold" id="modal-title">Tambah Izin Pulang Cepat</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-outline ki-cross fs-1"></i>
                </div>
            </div>

            <div class="modal-body px-5 my-7">
                <form id="kt_modal_izin_form" class="form">
                    <input type="hidden" id="izin_id" name="izin_id">
                    <input type="hidden" id="form_method" value="store">

                    <div class="d-flex flex-column scroll-y px-5 px-lg-10" style="max-height: 60vh;">
                        
                        @if(auth()->user()->role === 'admin')
                        <!--begin::Input group - Karyawan (Admin Only)-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Karyawan</label>
                            <select class="form-select form-select-solid" name="karyawan_id" id="karyawan_id" data-control="select2" data-placeholder="Pilih Karyawan" data-dropdown-parent="#kt_modal_izin">
                                <option></option>
                                @foreach($karyawans as $karyawan)
                                    <option value="{{ $karyawan->id }}">{{ $karyawan->nama_lengkap }} ({{ $karyawan->nik }})</option>
                                @endforeach
                            </select>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                      
                        @endif

                        <!--begin::Input group - Tanggal-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Tanggal</label>
                            <input type="date" class="form-control form-control-solid" name="date" id="date"/>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group - Alasan-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Alasan</label>
                            <textarea class="form-control form-control-solid" rows="3" name="alasan" id="alasan" placeholder="Masukkan alasan pulang cepat"></textarea>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->

                        @if(auth()->user()->role === 'admin')
                        <!--begin::Input group - Status (Admin Only)-->
                        <div class="fv-row mb-7">
                            <label class="required fw-semibold fs-6 mb-2">Status</label>
                            <select class="form-select form-select-solid" name="status" id="status" data-control="select2" data-placeholder="Pilih Status" data-dropdown-parent="#kt_modal_izin">
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="reject">Rejected</option>
                            </select>
                            <div class="fv-plugins-message-container invalid-feedback"></div>
                        </div>
                        <!--end::Input group-->
                        @endif

                    </div>

                    <div class="text-center pt-15">
                        <button type="reset" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="submit-button">
                            <span class="indicator-label">Simpan</span>
                            <span class="indicator-progress">Please wait...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!--end::Modal-->
@endsection

@push('scripts')
<script>
"use strict";

var KTIzinPulangCepat = function () {
    var table;
    var datatable;
    var modal;
    var form;
    var submitButton;

    var initDatatable = function () {
        datatable = $('#kt_table_izin').DataTable({
            searchDelay: 500,
            processing: true,
            serverSide: true,
            order: [[0, 'desc']],
            stateSave: false,
            ajax: {
                url: "{{ route('izinpulcep.data') }}",
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'karyawan_nama', name: 'karyawan.nama_lengkap' },
                { data: 'atasan_nama', name: 'atasan.nama_lengkap' },
                { data: 'tanggal', name: 'date' },
                { data: 'alasan', name: 'alasan' },
                { data: 'status_badge', name: 'status', orderable: false },
                { data: 'approved_date', name: 'approved_at' },
                { data: 'created', name: 'created' },
                { data: 'updated', name: 'updated' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' }
            ],
            columnDefs: [
                {
                    targets: 0,
                    className: 'text-center'
                }
            ]
        });

        table = datatable.$;

        // Search
        $('#search-input').on('keyup', function () {
            datatable.search(this.value).draw();
        });
    }

    var initModal = function () {
        modal = new bootstrap.Modal(document.querySelector('#kt_modal_izin'));
    }

    var initSelect2 = function () {
        @if(auth()->user()->role === 'admin')
        $('#karyawan_id').select2({
            dropdownParent: $('#kt_modal_izin')
        });

        $('#status').select2({
            dropdownParent: $('#kt_modal_izin'),
            minimumResultsForSearch: -1
        });

        
        @endif
    }

    var handleForm = function () {
        var validator = FormValidation.formValidation(
            form,
            {
                fields: {
                    @if(auth()->user()->role === 'admin')
                    'karyawan_id': {
                        validators: {
                            notEmpty: {
                                message: 'Karyawan harus dipilih'
                            }
                        }
                    },
                    'status': {
                        validators: {
                            notEmpty: {
                                message: 'Status harus dipilih'
                            }
                        }
                    },
                    @endif
                    'date': {
                        validators: {
                            notEmpty: {
                                message: 'Tanggal harus diisi'
                            }
                        }
                    },
                    'alasan': {
                        validators: {
                            notEmpty: {
                                message: 'Alasan harus diisi'
                            }
                        }
                    }
                },
                plugins: {
                    trigger: new FormValidation.plugins.Trigger(),
                    bootstrap: new FormValidation.plugins.Bootstrap5({
                        rowSelector: '.fv-row',
                        eleInvalidClass: '',
                        eleValidClass: ''
                    })
                }
            }
        );

        submitButton.addEventListener('click', function (e) {
            e.preventDefault();

            if (validator) {
                validator.validate().then(function (status) {
                    if (status == 'Valid') {
                        submitButton.setAttribute('data-kt-indicator', 'on');
                        submitButton.disabled = true;

                        var formData = new FormData(form);
                        var url = '';
                        var method = '';
                        var izinId = document.getElementById('izin_id').value;
                        var formMethod = document.getElementById('form_method').value;

                        if (formMethod === 'update') {
                            url = "{{ route('manage-izinpulcep.update', ':id') }}".replace(':id', izinId);
                            method = 'POST';
                            formData.append('_method', 'PUT');
                        } else {
                            url = "{{ route('manage-izinpulcep.store') }}";
                            method = 'POST';
                        }

                        fetch(url, {
                            method: method,
                            body: formData,
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            submitButton.removeAttribute('data-kt-indicator');
                            submitButton.disabled = false;

                            if (data.success) {
                                Swal.fire({
                                    text: data.message,
                                    icon: "success",
                                    buttonsStyling: false,
                                    confirmButtonText: "Ok!",
                                    customClass: {
                                        confirmButton: "btn btn-primary"
                                    }
                                }).then(function (result) {
                                    if (result.isConfirmed) {
                                        modal.hide();
                                        datatable.ajax.reload();
                                    }
                                });
                            } else {
                                Swal.fire({
                                    text: data.message,
                                    icon: "error",
                                    buttonsStyling: false,
                                    confirmButtonText: "Ok!",
                                    customClass: {
                                        confirmButton: "btn btn-primary"
                                    }
                                });
                            }
                        })
                        .catch(error => {
                            submitButton.removeAttribute('data-kt-indicator');
                            submitButton.disabled = false;
                            
                            Swal.fire({
                                text: "Terjadi kesalahan saat menyimpan data",
                                icon: "error",
                                buttonsStyling: false,
                                confirmButtonText: "Ok!",
                                customClass: {
                                    confirmButton: "btn btn-primary"
                                }
                            });
                        });
                    }
                });
            }
        });
    }

    return {
        init: function () {
            table = document.querySelector('#kt_table_izin');
            
            if (!table) {
                return;
            }

            initDatatable();
            initModal();
            form = document.querySelector('#kt_modal_izin_form');
            submitButton = document.querySelector('#submit-button');
            initSelect2();
            handleForm();
        },
         getDatatable: function() { // ✅ TAMBAH FUNGSI INI
            return datatable;
        }
    };
}();

// Add Data Function
window.addData = function() {
    document.getElementById('modal-title').innerText = 'Tambah Izin Pulang Cepat';
    document.getElementById('izin_id').value = '';
    document.getElementById('form_method').value = 'store';
    document.getElementById('kt_modal_izin_form').reset();
    document.getElementById('date').value = '';
    document.getElementById('alasan').value = '';
    
    @if(auth()->user()->role === 'admin')
    $('#karyawan_id').val(null).trigger('change');
    $('#status').val('pending').trigger('change');
    @endif
    
    $('#kt_modal_izin').modal('show');
}

// Edit Data Function
window.editData = function(id) {
    fetch("{{ route('manage-izinpulcep.show', ':id') }}".replace(':id', id))
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('modal-title').innerText = 'Edit Izin Pulang Cepat';
                document.getElementById('izin_id').value = data.data.id;
                document.getElementById('form_method').value = 'update';
                document.getElementById('date').value = data.data.date;
                document.getElementById('alasan').value = data.data.alasan;
                
                @if(auth()->user()->role === 'admin')
                $('#karyawan_id').val(data.data.karyawan_id).trigger('change');
                $('#status').val(data.data.status).trigger('change');
                @endif
                
                $('#kt_modal_izin').modal('show');
            } else {
                Swal.fire({
                    text: data.message,
                    icon: "error",
                    buttonsStyling: false,
                    confirmButtonText: "Ok!",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
            }
        })
        .catch(error => {
            Swal.fire({
                text: "Gagal mengambil data",
                icon: "error",
                buttonsStyling: false,
                confirmButtonText: "Ok!",
                customClass: {
                    confirmButton: "btn btn-primary"
                }
            });
        });
}

// Delete Data Function
window.deleteData = function(id) {
    Swal.fire({
        text: "Apakah anda yakin ingin menghapus data ini?",
        icon: "warning",
        showCancelButton: true,
        buttonsStyling: false,
        confirmButtonText: "Ya, Hapus!",
        cancelButtonText: "Batal",
        customClass: {
            confirmButton: "btn btn-danger",
            cancelButton: "btn btn-secondary"
        }
    }).then(function (result) {
        if (result.isConfirmed) {
            fetch("{{ route('manage-izinpulcep.destroy', ':id') }}".replace(':id', id), {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                    'Accept': 'application/json' // ✅ TAMBAH INI
                }
            })
            .then(response => {
                // ✅ CEK STATUS DULU SEBELUM PARSE JSON
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // ✅ LANGSUNG RELOAD
                    KTIzinPulangCepat.getDatatable().ajax.reload(null, false);
                    
                    Swal.fire({
                        text: data.message,
                        icon: "success",
                        buttonsStyling: false,
                        confirmButtonText: "Ok!",
                        timer: 2000,
                        customClass: {
                            confirmButton: "btn btn-primary"
                        }
                    });
                } else {
                    Swal.fire({
                        text: data.message || "Gagal menghapus data",
                        icon: "error",
                        buttonsStyling: false,
                        confirmButtonText: "Ok!",
                        customClass: {
                            confirmButton: "btn btn-primary"
                        }
                    });
                }
            })
            .catch(error => {
                console.error('Delete error:', error); // ✅ LOG ERROR KE CONSOLE
                Swal.fire({
                    text: "Terjadi kesalahan saat menghapus data",
                    icon: "error",
                    buttonsStyling: false,
                    confirmButtonText: "Ok!",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
            });
        }
    });
}

// On document ready
KTUtil.onDOMContentLoaded(function () {
    KTIzinPulangCepat.init();
});
</script>
@endpush
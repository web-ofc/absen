@extends('layouts.master')

@section('title', 'Periode Cuti')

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
                <input type="text" id="searchInput" class="form-control form-control-solid w-250px ps-12" placeholder="Cari periode..." />
            </div>
            <!--end::Search-->
        </div>
        <!--begin::Card toolbar-->
        <div class="card-toolbar flex-row-fluid justify-content-end gap-5">
            <button type="button" class="btn btn-primary" id="addBtn">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah Periode
            </button>
        </div>
        <!--end::Card toolbar-->
    </div>
    <!--end::Card header-->
    
    <!--begin::Card body-->
    <div class="card-body pt-0">
        <!--begin::Table-->
        <table id="periodeCutiTable" class="table align-middle table-row-dashed fs-6 gy-5">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th class="w-10px pe-2">No</th>
                    <th class="min-w-125px">Periode Tahun</th>
                    <th class="min-w-200px">Rentang Expired Cuti</th>
                    <th class="min-w-100px">Status</th>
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
<div class="modal fade" id="periodeCutiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <!--begin::Modal header-->
            <div class="modal-header">
                <h2 class="fw-bold" id="modalTitle">Tambah Periode Cuti</h2>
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
                <form id="periodeCutiForm" class="form">
                    @csrf
                    <input type="hidden" id="id" name="id">
                    <input type="hidden" id="method" name="_method" value="POST">

                    <!--begin::Input group - Periode Tahun-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Periode Tahun</label>
                        <input type="text" name="periode_tahun" id="periode_tahun" 
                               class="form-control form-control-solid" 
                               placeholder="Contoh: 2026 - 2027" />
                        <div class="form-text">Format bebas sesuai kebutuhan perusahaan</div>
                        <div class="invalid-feedback" id="error-periode_tahun"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Input group - Tanggal Mulai-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Tanggal Mulai Expired Cuti</label>
                        <input type="date" name="expired_cuti_start" id="expired_cuti_start" 
                               class="form-control form-control-solid" />
                        <div class="form-text">Tanggal awal periode expired cuti karyawan</div>
                        <div class="invalid-feedback" id="error-expired_cuti_start"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Input group - Tanggal Selesai-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Tanggal Selesai Expired Cuti</label>
                        <input type="date" name="expired_cuti_end" id="expired_cuti_end" 
                               class="form-control form-control-solid" />
                        <div class="form-text">Tanggal akhir periode expired cuti karyawan</div>
                        <div class="invalid-feedback" id="error-expired_cuti_end"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Notice-->
                    <div class="notice d-flex bg-light-primary rounded border-primary border border-dashed p-6">
                        <i class="ki-duotone ki-information fs-2tx text-primary me-4">
                            <span class="path1"></span>
                            <span class="path2"></span>
                            <span class="path3"></span>
                        </i>
                        <div class="d-flex flex-stack flex-grow-1">
                            <div class="fw-semibold">
                                <h4 class="text-gray-900 fw-bold">Informasi</h4>
                                <div class="fs-6 text-gray-700">
                                    Periode cuti menentukan kapan cuti karyawan akan expired atau hangus.
                                </div>
                            </div>
                        </div>
                    </div>
                    <!--end::Notice-->

                    <!--begin::Actions-->
                    <div class="text-center pt-10">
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
    let modal = new bootstrap.Modal(document.getElementById('periodeCutiModal'));
    let form = $('#periodeCutiForm');
    let saveBtn = $('#saveBtn');

    // Initialize DataTable
    let table = $('#periodeCutiTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('periodecutis.data') }}",
        columns: [
            {
                data: 'DT_RowIndex', 
                name: 'DT_RowIndex', 
                orderable: false, 
                searchable: false,
                className: 'text-center'
            },
            { data: 'periode_tahun_badge', name: 'periode_tahun' },
            { data: 'expired_range', name: 'expired_cuti_start', orderable: false },
            { data: 'status', name: 'status', orderable: false, searchable: false },
            { 
                data: 'action', 
                name: 'action', 
                orderable: false, 
                searchable: false, 
                className: 'text-end' 
            }
        ],
        order: [[1, 'desc']],
        pageLength: 10,
    });

    // Custom search
    $('#searchInput').on('keyup', function() {
        table.search(this.value).draw();
    });

    // Clear validation errors
    function clearValidationErrors() {
        $('.form-control').removeClass('is-invalid');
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

    // Load next periode data otomatis
    function loadNextPeriode() {
        $.ajax({
            url: '/manage-periodecutis/get-next-periode',
            method: 'GET',
            success: function(res) {
                if (res.success) {
                    $('#periode_tahun').val(res.data.periode_tahun);
                    $('#expired_cuti_start').val(res.data.expired_cuti_start);
                    $('#expired_cuti_end').val(res.data.expired_cuti_end);
                    
                    // Disable input periode tahun agar tidak bisa diubah
                    $('#periode_tahun').prop('readonly', true);
                    
                    // Tampilkan info
                    Swal.fire({
                        icon: 'info',
                        title: 'Periode Otomatis',
                        html: `Periode berikutnya: <strong>${res.data.periode_tahun}</strong><br><small class="text-muted">Tanggal sudah diatur otomatis, Anda bisa menyesuaikan jika diperlukan</small>`,
                        timer: 7000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }
            },
            error: function() {
                $('#periode_tahun').prop('readonly', false);
            }
        });
    }

    // Tambah data - Auto fill periode berikutnya
    $('#addBtn').click(function() {
        form.trigger('reset');
        $('#id').val('');
        $('#method').val('POST');
        $('#modalTitle').text('Tambah Periode Cuti');
        clearValidationErrors();
        
        // Load periode berikutnya otomatis
        loadNextPeriode();
        
        modal.show();
    });

    // Simpan data (Create/Update)
    form.submit(function(e) {
        e.preventDefault();
        
        // Cegah double submit
        if (saveBtn.prop('disabled')) {
            return false;
        }
        
        // Disable button and show loading (Metronic style)
        saveBtn.attr('data-kt-indicator', 'on').prop('disabled', true);
        clearValidationErrors();

        let id = $('#id').val();
        let url = id ? `/manage-periodecutis/${id}` : "{{ route('manage-periodecutis.store') }}";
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
        let id = $(this).data('id');
        
        $.ajax({
            url: `/manage-periodecutis/${id}/edit`,
            method: 'GET',
            success: function(data) {
                $('#modalTitle').text('Edit Periode Cuti');
                $('#id').val(data.id);
                $('#method').val('PUT');
                $('#periode_tahun').val(data.periode_tahun);
                $('#expired_cuti_start').val(data.expired_cuti_start);
                $('#expired_cuti_end').val(data.expired_cuti_end);
                
                // Saat edit, periode tahun bisa diubah
                $('#periode_tahun').prop('readonly', false);
                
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
            html: 'Periode cuti ini akan dihapus.<br><small class="text-muted">Hanya periode terakhir yang dapat dihapus</small>',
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
                    url: `/manage-periodecutis/${id}`,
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
    $('#periodeCutiModal').on('hidden.bs.modal', function() {
        form.trigger('reset');
        clearValidationErrors();
        $('#periode_tahun').prop('readonly', false);
    });
});
</script>
@endpush
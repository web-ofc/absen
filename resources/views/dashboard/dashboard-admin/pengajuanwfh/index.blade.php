@extends('layouts.master')

@section('title', 'Pengajuan Work From Home')

@section('content')
<!--begin::Card-->
<div class="card card-flush">
    <!--begin::Card header-->
    <div class="card-header align-items-center py-5 gap-2 gap-md-5">
        <div class="card-title">
            <h3 class="fw-bold mb-0">Daftar Pengajuan Work From Home</h3>
        </div>
        <!--begin::Card toolbar-->
       @if(Auth::user()->role === 'admin')
        <div class="card-toolbar">
            <button type="button" class="btn btn-primary" id="addBtn">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah Pengajuan
            </button>
        </div>
        @endif
        <!--end::Card toolbar-->
    </div>
    <!--end::Card header-->
    
    <!--begin::Card body-->
    <div class="card-body pt-0">
        <!--begin::Table-->
        <table id="pengajuanTable" class="table align-middle table-row-dashed fs-6 gy-5">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th class="w-10px pe-2">No</th>
                    <th class="min-w-150px">Karyawan</th>
                    <th class="min-w-150px">Atasan</th>
                    <th class="min-w-100px">Tanggal WFH</th>
                    <th class="min-w-200px">Alasan</th>
                    <th class="min-w-100px">Bukti</th>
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
<div class="modal fade" id="wfhModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <!--begin::Modal header-->
            <div class="modal-header">
                <h2 class="fw-bold" id="modalTitle">Tambah Pengajuan WFH</h2>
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
                <form id="wfhForm" class="form" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="id" name="id">
                    <input type="hidden" id="method" name="_method" value="POST">

                    <!--begin::Input group - Karyawan (Hanya untuk Admin)-->
                    @if($user->role === 'admin')
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Karyawan</label>
                        <select class="form-select form-select-solid" name="karyawan_id" id="karyawan_id" 
                                data-control="select2" 
                                data-placeholder="Pilih karyawan" 
                                data-dropdown-parent="#wfhModal">
                            <option></option>
                            @foreach ($karyawans as $k)
                                <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" id="error-karyawan_id"></div>
                    </div>
                    @else
                    <div class="fv-row mb-7">
                        <label class="fs-6 fw-semibold mb-2">Karyawan</label>
                        <input type="text" class="form-control form-control-solid" 
                               value="{{ $user->karyawan->nama_lengkap ?? '-' }}" disabled>
                    </div>
                    @endif
                    <!--end::Input group-->

                    <!--begin::Input group - Tanggal-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Tanggal Work From Home</label>
                        <input type="date" name="date" id="date" class="form-control form-control-solid" />
                        <div class="invalid-feedback" id="error-date"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Input group - Alasan-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Alasan Work From Home</label>
                        <textarea name="alasan" id="alasan" rows="4" 
                                  class="form-control form-control-solid" 
                                  placeholder="Jelaskan alasan mengajukan WFH..."></textarea>
                        <div class="invalid-feedback" id="error-alasan"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Input group - Upload-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Upload Bukti</label>
                        <input type="file" name="upload" id="upload" 
                               class="form-control form-control-solid" 
                               accept=".pdf,.jpg,.jpeg,.png" />
                        <div class="form-text">Format: PDF, JPG, JPEG, PNG. Max: 2MB</div>
                        <div class="invalid-feedback" id="error-upload"></div>
                        
                        <!-- Preview file yang sudah diupload -->
                        <div id="currentFilePreview" class="mt-3" style="display: none;">
                            <div class="alert alert-info d-flex align-items-center">
                                <i class="ki-duotone ki-file fs-2x me-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                <div>
                                    <strong>File saat ini:</strong><br>
                                    <a href="#" id="currentFileLink" target="_blank" class="text-primary">Lihat file</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!--end::Input group-->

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

@if(session('success'))
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: "{{ session('success') }}",
        showConfirmButton: false,
        timer: 2000
    });
@endif

@if(session('error'))
    Swal.fire({
        icon: 'error',
        title: 'Gagal!',
        text: "{{ session('error') }}",
        showConfirmButton: true
    });
@endif

$(document).ready(function() {
    let modal = new bootstrap.Modal(document.getElementById('wfhModal'));
    let form = $('#wfhForm');
    let saveBtn = $('#saveBtn');
    const isAdmin = {{ $user->role === 'admin' ? 'true' : 'false' }};

    // Initialize DataTable
    let table = $('#pengajuanTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('pengajuanwfh.data') }}",
        columns: [
            {
                data: 'DT_RowIndex', 
                name: 'DT_RowIndex', 
                orderable: false, 
                searchable: false,
                className: 'text-center'
            },
            { data: 'karyawan', name: 'karyawan.nama_lengkap' },
            { data: 'atasan', name: 'atasan.nama_lengkap' },
            { data: 'date_formatted', name: 'date' },
            { data: 'alasan', name: 'alasan' },
            { data: 'upload_link', name: 'upload', orderable: false, searchable: false },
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
        order: [[3, 'desc']],
        pageLength: 10,
        language: {
            emptyTable: "Tidak ada data pengajuan WFH",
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
        form.trigger('reset');
        $('#id').val('');
        $('#method').val('POST');
        $('#modalTitle').text('Tambah Pengajuan WFH');
        $('#currentFilePreview').hide();
        clearValidationErrors();
        
        // Reset select2 untuk admin
        if (isAdmin) {
            $('#karyawan_id').val(null).trigger('change');
        }
        
        modal.show();
    });

    // Simpan data (Create/Update)
    form.submit(function(e) {
        e.preventDefault();
        
        // Disable button and show loading
        saveBtn.attr('data-kt-indicator', 'on').prop('disabled', true);
        clearValidationErrors();

        let id = $('#id').val();
        let url = id ? `/manage-pengajuanwfh/${id}` : "{{ route('manage-pengajuanwfh.store') }}";
        let formData = new FormData(this);
        
        if (id) {
            formData.append('_method', 'PUT');
        }

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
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
            url: `/manage-pengajuanwfh/${id}/edit`,
            method: 'GET',
            success: function(data) {
                $('#modalTitle').text('Edit Pengajuan WFH');
                $('#id').val(data.id);
                $('#method').val('PUT');
                $('#date').val(data.date);
                $('#alasan').val(data.alasan);
                
                // Set karyawan_id untuk admin
                if (isAdmin) {
                    $('#karyawan_id').val(data.karyawan_id).trigger('change');
                }
                
                // Tampilkan file yang sudah diupload
                if (data.upload) {
                    $('#currentFilePreview').show();
                    $('#currentFileLink').attr('href', '/storage/' + data.upload);
                } else {
                    $('#currentFilePreview').hide();
                }
                
                clearValidationErrors();
                modal.show();
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: xhr.responseJSON?.message || 'Data tidak dapat dimuat'
                });
            }
        });
    });

    // Hapus data
    $(document).on('click', '.deleteBtn', function() {
        let id = $(this).data('id');
        
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Pengajuan WFH ini akan dihapus secara permanen!',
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
                    url: `/manage-pengajuanwfh/${id}`,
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
    $('#wfhModal').on('hidden.bs.modal', function() {
        form.trigger('reset');
        clearValidationErrors();
        $('#currentFilePreview').hide();
        if (isAdmin) {
            $('#karyawan_id').val(null).trigger('change');
        }
    });

    
});
</script>
@endpush
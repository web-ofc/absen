@extends('layouts.master')

@section('title', 'Announcement')

@section('content')
<!--begin::Card-->
<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2>Data Announcement</h2>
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
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="announcement_table">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th width="50">No</th>
                    <th width="80">Gambar</th>
                    <th>Judul</th>
                    <th>Durasi</th>
                    <th>Status</th>
                    <th width="150" class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-600 fw-semibold"></tbody>
        </table>
    </div>
    <!--end::Card body-->
</div>
<!--end::Card-->

<!--begin::Modal-->
<div class="modal fade" id="modal_form" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-700px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modal_title">Tambah Announcement</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="form_announcement" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="record_id" name="id">

                <div class="modal-body py-10 px-lg-17">
                    <div class="row g-5">

                        {{-- Judul --}}
                        <div class="col-md-12">
                            <label class="required fs-6 fw-semibold mb-2">Judul</label>
                            <input type="text" class="form-control form-control-solid" placeholder="Masukkan judul announcement" name="title" id="title">
                            <div class="invalid-feedback" id="error-title"></div>
                        </div>

                        {{-- Deskripsi --}}
                        <div class="col-md-12">
                            <label class="fs-6 fw-semibold mb-2">Deskripsi</label>
                            <textarea class="form-control form-control-solid" placeholder="Masukkan deskripsi..." name="description" id="description" rows="4"></textarea>
                            <div class="invalid-feedback" id="error-description"></div>
                        </div>

                        {{-- Upload Gambar --}}
                        <div class="col-md-12">
                            <label class="fs-6 fw-semibold mb-2">Gambar</label>
                            <input type="file" class="form-control form-control-solid" name="image" id="image" accept=".jpg,.jpeg,.png,.webp">
                            <div class="form-text">Format: JPG, JPEG, PNG, WEBP (Max: 2MB)</div>
                            <div class="invalid-feedback" id="error-image"></div>

                            {{-- Preview gambar existing (saat edit) --}}
                            <div id="current_image_preview" style="display: none;" class="mt-3">
                                <div class="alert alert-light-info d-flex align-items-center p-3">
                                    <i class="ki-duotone ki-picture fs-2x text-info me-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    <div class="flex-grow-1 d-flex align-items-center gap-4">
                                        <img id="current_image_thumb" src="" alt="Preview" class="rounded" style="width: 80px; height: 50px; object-fit: cover;">
                                        <span class="fw-bold text-gray-700">Gambar saat ini (kosongkan jika tidak ingin mengubah)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Tanggal Mulai --}}
                        <div class="col-md-6">
                            <label class="fs-6 fw-semibold mb-2">Tanggal Mulai</label>
                            <input type="text" class="form-control form-control-solid" placeholder="Pilih tanggal mulai" name="start_date" id="start_date">
                            <div class="form-text">Kosongkan jika langsung tampil</div>
                            <div class="invalid-feedback" id="error-start_date"></div>
                        </div>

                        {{-- Tanggal Selesai --}}
                        <div class="col-md-6">
                            <label class="fs-6 fw-semibold mb-2">Tanggal Selesai</label>
                            <input type="text" class="form-control form-control-solid" placeholder="Pilih tanggal selesai" name="end_date" id="end_date">
                            <div class="form-text">Kosongkan jika tampil selamanya</div>
                            <div class="invalid-feedback" id="error-end_date"></div>
                        </div>

                        {{-- Status --}}
                        <div class="col-md-12">
                            <label class="required fs-6 fw-semibold mb-2">Status</label>
                            <select class="form-select form-select-solid" name="is_active" id="is_active">
                                <option value="1">Aktif</option>
                                <option value="0">Tidak Aktif</option>
                            </select>
                            <div class="invalid-feedback" id="error-is_active"></div>
                        </div>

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
$(document).ready(function () {
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    let isEdit = false;
    let editId = null;

    // Flatpickr
    const startDatePicker = flatpickr('#start_date', {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'j F Y',
        locale: 'id',
        disableMobile: true,
    });

    const endDatePicker = flatpickr('#end_date', {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'j F Y',
        locale: 'id',
        disableMobile: true,
    });

    // DataTable
    let table = $('#announcement_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('announcements.data') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'image_preview', name: 'image_preview', orderable: false, searchable: false },
            { data: 'title', name: 'title' },
            { data: 'duration', name: 'duration', orderable: false, searchable: false },
            { data: 'is_active_badge', name: 'is_active_badge', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' },
        ],
        order: [[0, 'desc']],
        language: {
            processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Memuat...',
            emptyTable: 'Tidak ada data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Menampilkan 0 data',
            lengthMenu: 'Tampilkan _MENU_ data',
            search: 'Cari:',
            zeroRecords: 'Data tidak ditemukan',
            paginate: {
                first: 'Pertama', last: 'Terakhir',
                next: 'Selanjutnya', previous: 'Sebelumnya'
            }
        }
    });

    // Reset form helper
    function resetForm() {
        $('#form_announcement')[0].reset();
        $('.form-control, .form-select').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        $('#current_image_preview').hide();
        $('#current_image_thumb').attr('src', '');
        startDatePicker.clear();
        endDatePicker.clear();
        $('#is_active').val('1');
    }

    // Btn Add
    $('#btn-add').click(function () {
        isEdit = false;
        editId = null;
        resetForm();
        $('#modal_title').text('Tambah Announcement');
        $('#modal_form').modal('show');
    });

    // Btn Edit
    $(document).on('click', '.btn-edit', function () {
        let id = $(this).data('id');
        isEdit = true;
        editId = id;

        $.ajax({
            url: "{{ url('manage-announcement') }}/" + id + "/edit",
            type: 'GET',
            success: function (response) {
                if (response.success) {
                    resetForm();
                    let d = response.data;
                    $('#modal_title').text('Edit Announcement');
                    $('#record_id').val(d.id);
                    $('#title').val(d.title);
                    $('#description').val(d.description);
                    $('#is_active').val(d.is_active ? '1' : '0');

                    // Set dates
                    if (d.start_date) startDatePicker.setDate(d.start_date);
                    if (d.end_date)   endDatePicker.setDate(d.end_date);

                    // Preview gambar existing
                    if (d.image) {
                        $('#current_image_thumb').attr('src', '/storage/' + d.image);
                        $('#current_image_preview').show();
                    }

                    $('#modal_form').modal('show');
                }
            },
            error: function () {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal mengambil data' });
            }
        });
    });

    // Form Submit
    $('#form_announcement').submit(function (e) {
        e.preventDefault();

        let url    = isEdit ? "{{ url('manage-announcement') }}/" + editId : "{{ route('manage-announcement.store') }}";
        let formData = new FormData(this);

        // Format tanggal dari flatpickr
        if (startDatePicker.selectedDates[0]) {
            formData.set('start_date', flatpickr.formatDate(startDatePicker.selectedDates[0], 'Y-m-d'));
        } else {
            formData.set('start_date', '');
        }
        if (endDatePicker.selectedDates[0]) {
            formData.set('end_date', flatpickr.formatDate(endDatePicker.selectedDates[0], 'Y-m-d'));
        } else {
            formData.set('end_date', '');
        }

        if (isEdit) formData.append('_method', 'PUT');

        let $btn = $('#btn-submit');
        $btn.prop('disabled', true);
        $btn.find('.indicator-label').hide();
        $btn.find('.indicator-progress').show();
        $('.form-control, .form-select').removeClass('is-invalid');
        $('.invalid-feedback').text('');

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                if (res.success) {
                    $('#modal_form').modal('hide');
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, showConfirmButton: false, timer: 1500 });
                }
            },
            error: function (xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $.each(errors, function (key, value) {
                        $('#' + key).addClass('is-invalid');
                        $('#error-' + key).text(value[0]);
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Terjadi kesalahan' });
                }
            },
            complete: function () {
                $btn.prop('disabled', false);
                $btn.find('.indicator-label').show();
                $btn.find('.indicator-progress').hide();
            }
        });
    });

    // Btn Delete
    $(document).on('click', '.btn-delete', function () {
        let id = $(this).data('id');

        Swal.fire({
            title: 'Hapus Announcement?',
            text: 'Data akan dihapus secara permanen termasuk gambarnya!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('manage-announcement') }}/" + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: $('meta[name="csrf-token"]').attr('content') },
                    success: function (res) {
                        if (res.success) {
                            table.ajax.reload();
                            Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, showConfirmButton: false, timer: 1500 });
                        }
                    },
                    error: function (xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Terjadi kesalahan' });
                    }
                });
            }
        });
    });
});
</script>
@endpush
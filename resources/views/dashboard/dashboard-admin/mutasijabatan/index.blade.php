@extends('layouts.master')
@section('title', 'Mutasi Jabatan')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold mb-0">Daftar Mutasi Jabatan</h3>
        </div>
        <div class="card-toolbar">
            <button class="btn btn-primary" id="btnAdd">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah Mutasi
            </button>
        </div>
    </div>

    <div class="card-body pt-0">
        <div class="table-responsive">
            <table id="mutasiTable" class="table align-middle table-row-dashed fs-6 gy-5">
                <thead>
                    <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                        <th class="min-w-50px">No</th>
                        <th class="min-w-150px">Nama Karyawan</th>
                        <th class="min-w-150px">Tanggal Mutasi</th>
                        <th class="min-w-100px">Jenis Mutasi</th>
                        <th class="min-w-150px">Jabatan Lama</th>
                        <th class="min-w-150px">Jabatan Baru</th>
                        <th class="min-w-200px">Dibuat Oleh</th>
                        <th class="min-w-200px">Update Terakhir</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

{{-- Modal Create/Edit --}}
<div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modalTitle">Tambah Mutasi Jabatan</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1"></i>
                </div>
            </div>

            <form id="formMutasi">
                @csrf
                <input type="hidden" id="mutasi_id">
                <input type="hidden" id="method" value="POST">

                <div class="modal-body py-10 px-lg-17">
                    <div class="row g-5">

                        {{-- Karyawan --}}
                        <div class="col-md-12">
                            <label class="required fs-6 fw-semibold mb-2">Karyawan</label>
                            <select name="karyawan_id" id="karyawan_id" 
                                class="form-select form-select-solid" 
                                data-control="select2"
                                data-dropdown-parent="#modalForm"
                                data-placeholder="Pilih Karyawan">
                                <option value="">Pilih Karyawan</option>
                                @foreach ($karyawans as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-karyawan_id"></div>
                        </div>

                        {{-- Tanggal Mutasi --}}
                        <div class="col-md-6">
                            <label class="required fs-6 fw-semibold mb-2">Tanggal Mutasi</label>
                            <input type="date" name="tgl_mutasi" id="tgl_mutasi" class="form-control form-control-solid">
                            <div class="invalid-feedback" id="error-tgl_mutasi"></div>
                        </div>

                        {{-- Jenis Mutasi --}}
                        <div class="col-md-6">
                            <label class="required fs-6 fw-semibold mb-2">Jenis Mutasi</label>
                            <select name="jenis_mutasi" id="jenis_mutasi" class="form-select form-select-solid">
                                <option value="">Pilih Jenis</option>
                                <option value="Promosi">Promosi</option>
                                <option value="Demosi">Demosi</option>
                                <option value="Rotasi">Rotasi</option>
                            </select>
                            <div class="invalid-feedback" id="error-jenis_mutasi"></div>
                        </div>

                        {{-- Jabatan Lama --}}
                        <div class="col-md-6">
                            <label class="fs-6 fw-semibold mb-2">Jabatan Lama</label>
                            <select name="jabatan_lama_id" id="jabatan_lama_id"
                                class="form-select form-select-solid"
                                data-control="select2"
                                data-dropdown-parent="#modalForm"
                                data-placeholder="Pilih Jabatan Lama">
                                <option value="">Pilih Jabatan Lama</option>
                                @foreach ($jabatans as $j)
                                    <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-jabatan_lama_id"></div>
                        </div>

                        {{-- Jabatan Baru --}}
                        <div class="col-md-6">
                            <label class="required fs-6 fw-semibold mb-2">Jabatan Baru</label>
                            <select name="jabatan_baru_id" id="jabatan_baru_id"
                                class="form-select form-select-solid"
                                data-control="select2"
                                data-dropdown-parent="#modalForm"
                                data-placeholder="Pilih Jabatan Baru">
                                <option value="">Pilih Jabatan Baru</option>
                                @foreach ($jabatans as $j)
                                    <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-jabatan_baru_id"></div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Simpan</span>
                        <span class="indicator-progress">Menyimpan...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    // Inisialisasi Select2
    $('#modalForm').on('shown.bs.modal', function () {
        $('#karyawan_id, #jabatan_lama_id, #jabatan_baru_id').select2();
    });

    // DataTables
    let table = $('#mutasiTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('mutasijabatan.data') }}",
        columns: [
            {data: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'karyawan_name', name: 'karyawan_name'},
            {data: 'tgl_mutasi', name: 'tgl_mutasi'},
            {data: 'jenis_badge', name: 'jenis_badge', orderable: false, searchable: false},
            {data: 'jabatan_lama_name', name: 'jabatan_lama_name'},
            {data: 'jabatan_baru_name', name: 'jabatan_baru_name'},
            { data: 'created_by', name: 'created_by' },
            { data: 'updated_by', name: 'updated_by' },
            {data: 'action', name: 'action', className: 'text-end', orderable: false, searchable: false},
        ]
    });

    // Tambah
    $('#btnAdd').on('click', function() {
        $('#formMutasi')[0].reset();
        $('#modalTitle').text('Tambah Mutasi Jabatan');
        $('#mutasi_id').val('');
        $('#method').val('POST');
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        $('#karyawan_id, #jabatan_lama_id, #jabatan_baru_id').val('').trigger('change');
        $('#modalForm').modal('show');
    });

    // Submit Form
    $('#formMutasi').on('submit', function(e) {
        e.preventDefault();
        let id = $('#mutasi_id').val();
        let url = id ? `/manage-mutasijabatan/${id}` : "{{ route('manage-mutasijabatan.store') }}";
        let formData = new FormData(this);
        if (id) formData.append('_method', 'PUT');

        // ⬇️ Tambahin di sini
        let $submitBtn = $('#formMutasi button[type="submit"]');
        $submitBtn.prop('disabled', true);
        $submitBtn.find('.indicator-label').hide();
        $submitBtn.find('.indicator-progress').show();

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.success) {
                    $('#modalForm').modal('hide');
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message });
                }
                // ⬇️ Tambahin di akhir
                $submitBtn.prop('disabled', false);
                $submitBtn.find('.indicator-label').show();
                $submitBtn.find('.indicator-progress').hide();
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    $.each(xhr.responseJSON.errors, function(key, value) {
                        $(`#${key}`).addClass('is-invalid');
                        $(`#error-${key}`).text(value[0]);
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Terjadi kesalahan server.' });
                }
                // ⬇️ Tambahin di akhir juga
                $submitBtn.prop('disabled', false);
                $submitBtn.find('.indicator-label').show();
                $submitBtn.find('.indicator-progress').hide();
            }
        });
    });


    // Edit
    $(document).on('click', '.editBtn', function() {
        let id = $(this).data('id');
        $.get(`/manage-mutasijabatan/${id}/edit`, function(res) {
            $('#modalTitle').text('Edit Mutasi Jabatan');
            $('#mutasi_id').val(res.id);
            $('#method').val('PUT');
            $('#karyawan_id').val(res.karyawan_id).trigger('change');
            $('#tgl_mutasi').val(res.tgl_mutasi);
            $('#jenis_mutasi').val(res.jenis_mutasi);
            $('#jabatan_lama_id').val(res.jabatan_lama_id).trigger('change');
            $('#jabatan_baru_id').val(res.jabatan_baru_id).trigger('change');
            $('#modalForm').modal('show');
        });
    });

    // Delete
    $(document).on('click', '.deleteBtn', function() {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Data?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/manage-mutasijabatan/${id}`,
                    method: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        table.ajax.reload();
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message });
                    },
                    error: function() {
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Terjadi kesalahan saat menghapus data' });
                    }
                });
            }
        });
    });
});
</script>
@endpush

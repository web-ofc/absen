@extends('layouts.master')
@section('title', 'Kategori Cuti')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2 class="fw-bold">Daftar Kategori Cuti</h2>
        </div>
        <div class="card-toolbar">
            <button class="btn btn-primary" id="btn_add">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah
            </button>
        </div>
    </div>

    <div class="card-body pt-0">
        <table id="cuti-table" class="table align-middle table-row-dashed fs-6 gy-5">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th class="min-w-50px">ID</th>
                    <th class="min-w-200px">Kategori Cuti</th>
                    <th class="min-w-200px">Deskripsi</th>
                    <th class="min-w-125px">Status Saldo</th>
                    <th class="min-w-125px">Cuti Setengah Hari</th>
                    <th class="text-end min-w-100px">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

@include('dashboard.dashboard-admin.cutikategori.modal')
@endsection

@push('scripts')
<script>
$(function() {
    var table = $('#cuti-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('cutis.data') }}",
        columns: [
            { data: 'id', name: 'id' },
            { data: 'kategori_cuti', name: 'kategori_cuti' },
            { 
                data: 'deskripsi', 
                name: 'deskripsi',
                render: function(data) {
                    return data || '<span class="text-muted">-</span>';
                }
            },
            { data: 'status_saldo_label', name: 'status_saldo_label', orderable: false, searchable: false },
            { data: 'is_half_day', name: 'is_half_day', orderable: false, searchable: false },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' },
        ]
    });

    $('#btn_add').click(function() {
        $('#modal_title').text('Tambah Kategori Cuti');
        $('#method').val('POST');
        $('#form_cuti')[0].reset();
        $('#cuti_id').val('');
        $('#status_saldo').prop('checked', false);
        $('#is_half_day').prop('checked', false);
        $('#modal_form').modal('show');
    });

    $('#form_cuti').submit(function(e) {
        e.preventDefault();
        let formData = new FormData(this);
        let id = $('#cuti_id').val();
        let url = id ? `/manage-cutis/${id}` : "{{ route('manage-cutis.store') }}";
        let method = $('#method').val();

        if (method === 'PUT') formData.append('_method', 'PUT');

        formData.set('status_saldo', $('#status_saldo').is(':checked') ? 1 : 0);
        formData.set('is_half_day', $('#is_half_day').is(':checked') ? 1 : 0);

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#modal_form').modal('hide');
                table.ajax.reload();
                Swal.fire('Berhasil!', response.message, 'success');
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $('.is-invalid').removeClass('is-invalid');
                    $('.invalid-feedback').text('');
                    $.each(errors, function(key, value) {
                        $(`#${key}`).addClass('is-invalid');
                        $(`#error-${key}`).text(value[0]);
                    });
                } else {
                    Swal.fire('Error', xhr.responseJSON.message || 'Terjadi kesalahan', 'error');
                }
            }
        });
    });

    $('#cuti-table').on('click', '.btn-edit', function() {
        let id = $(this).data('id');
        $.get(`/manage-cutis/${id}/edit`, function(data) {
            $('#modal_title').text('Edit Kategori Cuti');
            $('#method').val('PUT');
            $('#cuti_id').val(data.id);
            $('#kategori_cuti').val(data.kategori_cuti);
            $('#deskripsi').val(data.deskripsi);
            $('#max_hari').val(data.max_hari ?? '');
            $('#status_saldo').prop('checked', data.status_saldo);
            $('#is_half_day').prop('checked', data.is_half_day);
            $('#modal_form').modal('show');
        });
    });

    $('#cuti-table').on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Hapus data ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/manage-cutis/${id}`,
                    type: 'DELETE',
                    data: {_token: '{{ csrf_token() }}'},
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire('Dihapus!', response.message, 'success');
                    }
                });
            }
        });
    });
});
</script>
@endpush
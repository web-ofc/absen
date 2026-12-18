@extends('layouts.master')

@section('content')
<div class="card p-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Daftar Jadwal Kerja</h2>
        <a href="{{ route('manage-workschedules.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Jadwal
        </a>
    </div>

    <div class="table-responsive">
        <table id="workschedule-table" class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Jam Mulai</th>
                    <th>Jam Selesai</th>
                    <th>Hari Kerja</th>
                    <th>Deskripsi</th>
                    <th>Lintas Hari</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')

<script>
$(document).ready(function() {
    $('#workschedule-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('workschedules.data') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'start_time', name: 'start_time' },
            { data: 'end_time', name: 'end_time' },
            { data: 'work_days_label', name: 'work_days', orderable: false, searchable: false },
            { data: 'description', name: 'description' },
            { data: 'cross_midnight', name: 'cross_midnight' },
            { data: 'is_active', name: 'is_active' },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ]
    });
});

function deleteSchedule(id, name) {
    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Anda tidak akan bisa mengembalikan data jadwal " + name + " ini!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ url('manage-workschedules') }}/" + id,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    _method: 'DELETE'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire(
                            'Dihapus!',
                            response.message,
                            'success'
                        );
                        $('#workschedule-table').DataTable().ajax.reload();
                    } else {
                        Swal.fire(
                            'Gagal!',
                            response.message,
                            'error'
                        );
                    }
                },
                error: function(xhr) {
                    Swal.fire(
                        'Gagal!',
                        'Terjadi kesalahan saat menghapus data.',
                        'error'
                    );
                }
            });
        }
    });
}
</script>
@endpush
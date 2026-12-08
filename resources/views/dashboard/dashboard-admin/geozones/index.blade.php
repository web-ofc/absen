@extends('layouts.master')

@section('content')
<div class="card p-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Daftar Geozone</h2>
        <a href="{{ route('manage-geozones.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Geozone
        </a>
    </div>

    <div class="card-title">
        <div class="d-flex align-items-center position-relative my-1">
            <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                <span class="path1"></span>
                <span class="path2"></span>
            </i>
            <input type="text" data-kt-jabatan-table-filter="search" class="form-control form-control-solid w-250px ps-13" placeholder="Search" />
        </div>
    </div>

    <div class="table-responsive">
        <table id="geozone-table" class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Latitude</th>
                    <th>Longitude</th>
                    <th>Radius (m)</th>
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
    var table = $('#geozone-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('geozones.data') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'latitude', name: 'latitude' },
            { data: 'longitude', name: 'longitude' },
            { data: 'radius', name: 'radius' },
            { data: 'is_active', name: 'is_active' },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ]
    });

     $('[data-kt-jabatan-table-filter="search"]').on('keyup', function() {
        table.search(this.value).draw();
    });
});

function deleteGeozone(id, name) {
    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Anda tidak akan bisa mengembalikan data geozone " + name + " ini!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ url('manage-geozones') }}/" + id,
                type: 'POST', // Gunakan POST untuk method DELETE di form HTML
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
                        $('#geozone-table').DataTable().ajax.reload();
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
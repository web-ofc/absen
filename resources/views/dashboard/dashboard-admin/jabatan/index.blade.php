@extends('layouts.master')

@section('content')

<div class="card p-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        {{-- Diubah: Judul dan Route Create --}}
        <h2>Daftar Jabatan</h2> 
        <a href="{{ route('manage-jabatan.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Jabatan
        </a>
    </div>

    <div class="card-title">
        <div class="d-flex align-items-center position-relative my-1">
            <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                <span class="path1"></span>
                <span class="path2"></span>
            </i>
            <input type="text" data-kt-jabatan-table-filter="search" class="form-control form-control-solid w-250px ps-13" placeholder="Cari jabatan..." />
        </div>
    </div>

    <div class="table-responsive">
        {{-- Diubah: ID Tabel --}}
        <table id="jabatan-table" class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Jabatan</th>
                    <th>Nama Jabatan</th>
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
    // Inisialisasi Yajra Datatables untuk Jabatan
    var table = $('#jabatan-table').DataTable({
        processing: true,
        serverSide: true,
        // Diubah: Route ajax ke jabatan.data (sesuai route yang Anda definisikan)
        ajax: "{{ route('jabatan.data') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'kode_jabatan', name: 'kode_jabatan' }, 
            { data: 'nama_jabatan', name: 'nama_jabatan' }, 
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ]
    });

    $('[data-kt-jabatan-table-filter="search"]').on('keyup', function() {
        table.search(this.value).draw();
    });
});

// Sesuaikan fungsi deleteCompany menjadi deleteJabatan
function deleteJabatan(id, name) {
    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Anda tidak akan bisa mengembalikan data jabatan " + name + " ini!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                // Diubah: URL ke manage-jabatan
                url: "{{ url('manage-jabatan') }}/" + id,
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
                        // Diubah: ID tabel untuk reload
                        $('#jabatan-table').DataTable().ajax.reload();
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
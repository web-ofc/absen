@extends('layouts.master')

@section('content')
<div class="card p-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Daftar Perusahaan</h2>
        {{-- Ganti route ke manage-companies.create --}}
        <a href="{{ route('manage-companies.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Perusahaan
        </a>
    </div>

    <div class="table-responsive">
        {{-- Ganti ID tabel --}}
        <table id="company-table" class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Perusahaan</th>
                    <th>User Pembuat</th> {{-- Diubah dari ID User Admin menjadi User Pembuat --}}
                    <th>Logo</th>
                    <th>TTD</th>
                     <th>Nama Penandatangan</th>
                    <th>Jabatan</th> {{-- TAMBAHKAN INI --}}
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
    // Inisialisasi Yajra Datatables untuk Company
    $('#company-table').DataTable({
        processing: true,
        serverSide: true,
        {{-- Ganti route ajax ke companies.data --}}
        ajax: "{{ route('companies.data') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'code', name: 'code' },
            { data: 'company_name', name: 'company_name' },
            
            // Ambil data dari 'user_name' yang kita buat di Controller
            { data: 'user_name', name: 'user.name' }, 
            
            // Ganti nama kolom data/name untuk logo
            { 
                data: 'logo_thumbnail', 
                name: 'logo', 
                orderable: false, 
                searchable: false,
            },
            { 
                data: 'ttd_thumbnail', 
                name: 'ttd', 
                orderable: false, 
                searchable: false,
            },
            { data: 'nama_ttd_display', name: 'nama_ttd' },
            { data: 'jabatan_ttd_display', name: 'jabatan_ttd' }, // TAMBAHKAN INI
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ]
    });
});

{{-- Sesuaikan fungsi deleteCompany --}}
function deleteCompany(id, name) {
    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Anda tidak akan bisa mengembalikan data perusahaan " + name + " ini!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                {{-- Ganti URL ke manage-companies --}}
                url: "{{ url('manage-companies') }}/" + id,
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
                        {{-- Ganti ID tabel untuk reload --}}
                        $('#company-table').DataTable().ajax.reload();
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

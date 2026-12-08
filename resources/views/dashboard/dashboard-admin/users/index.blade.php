@extends('layouts.master')
@section('title')
    {{ $title ?? 'List Users' }}
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-users me-2"></i>Data User Terdaftar</h2>
                <a href="{{ route('manage-user.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Daftar User Baru
                </a>
            </div>
            
            
            <div class="card">
                <div class="card-body">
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
                        <table class="table table-striped" id="users-table" style="width: 100%"> 
                            <thead>
                                <tr>
                                    <th width="10%">Foto</th>
                                    <th width="15%">Nama</th>
                                    <th width="15%">Email</th>
                                    <th width="15%">Jam Kerja</th>
                                    <th width="10%">Karyawan Info</th>
                                    <th width="10%">Status</th>
                                    <th width="10%">Jadwal Kerja</th>
                                    <th width="15%">Lokasi Absen</th>
                                    <th width="8%">Bebas Waktu</th>
                                    <th width="8%">Bebas Lokasi</th>
                                    <th width="9%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- Baris data akan diisi secara otomatis oleh Yajra --}}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Inisialisasi Yajra Datatables
           var table = $('#users-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('users.data') }}',
                columns: [
                    { data: 'photo', name: 'photo', orderable: false, searchable: false, width: '10%' },
                    { data: 'name', name: 'name', width: '15%' },
                    { data: 'email', name: 'email', width: '15%' },
                    { data: 'daily_work_hours', name: 'daily_work_hours', orderable: false, searchable: false, width: '15%' }, // ✅ baru
                    { data: 'karyawan_info', name: 'karyawan_info', orderable: false, searchable: false, width: '15%' }, // ✅ baru
                    { data: 'status', name: 'status', orderable: false, width: '10%' },
                    { data: 'work_schedule_info', name: 'work_schedule_info', orderable: false, searchable: false, width: '10%' },
                    { data: 'geozones_info', name: 'geozones_info', orderable: false, searchable: false, width: '15%' },
                    { data: 'can_anytime', name: 'can_anytime', orderable: false, width: '8%' },
                    { data: 'can_attend_anywhere', name: 'can_attend_anywhere', orderable: false, width: '8%' },
                    { data: 'action', name: 'action', orderable: false, searchable: false, width: '9%' }
                ],
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                responsive: true,
                autoWidth: false,
            });


            $('[data-kt-jabatan-table-filter="search"]').on('keyup', function() {
                table.search(this.value).draw();
            });
        });

        function deleteUser(id, name) {
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: `Yakin ingin menghapus user ${name}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ url('manage-user') }}/${id}`,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    title: 'Berhasil!',
                                    text: response.message,
                                    icon: 'success',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                                $('#users-table').DataTable().ajax.reload();
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'Terjadi kesalahan saat menghapus user',
                                    icon: 'error'
                                });
                            }
                        },
                        error: function() {
                            Swal.fire({
                                title: 'Error!',
                                text: 'Terjadi kesalahan saat menghapus user',
                                icon: 'error'
                            });
                        }
                    });
                }
            });
        }
    </script>
@endpush
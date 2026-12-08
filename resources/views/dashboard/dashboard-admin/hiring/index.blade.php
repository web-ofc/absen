@extends('layouts.master')

@section('title', 'Manajemen Hiring Karyawan')

@section('content')
<!--begin::Card-->
<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <!--begin::Card title-->
        <div class="card-title">
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                <input type="text" id="kt_datatable_search_calon" class="form-control form-control-solid w-250px ps-13" placeholder="Cari calon karyawan..."/>
            </div>
        </div>
    </div>
    <!--end::Card header-->

    <!--begin::Card body-->
    <div class="card-body pt-0">
        <!--begin::Table-->
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_datatable_calon_karyawan">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th class="w-10px pe-2">
                        <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                            <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#kt_datatable_calon_karyawan .form-check-input" value="1" />
                        </div>
                    </th>
                    <th class="min-w-125px">Nama Lengkap</th>
                    <th class="min-w-125px">Email</th>
                    <th class="min-w-125px">No. KTP</th>
                    <th class="min-w-125px">No. Telp</th>
                    <th class="min-w-100px">Jenis Kelamin</th>
                    <th class="min-w-100px">Status</th>
                    <th class="min-w-100px">Dibuat</th>
                    <th class="min-w-150px">Dokumen</th> <!-- TAMBAHKAN INI -->
                    <th class="text-end min-w-100px">Actions</th>
                </tr>
            </thead>
            <tbody class="fw-semibold text-gray-600">
                <!-- Data will be loaded via DataTables -->
            </tbody>
        </table>
        <!--end::Table-->
    </div>
    <!--end::Card body-->
</div>
<!--end::Card-->

<!--begin::Modal Detail-->
<div class="modal fade" id="kt_modal_detail_calon" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-900px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Detail Calon Karyawan</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                <div id="detail-content">
                    <!-- Content will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>
</div>
<!--end::Modal Detail-->

<!--begin::Modal Dokumen-->
<div class="modal fade" id="kt_modal_dokumen" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-900px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Dokumen Calon Karyawan</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                <div id="dokumen-content">
                    <!-- Content will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>
</div>
<!--end::Modal Dokumen-->

@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Initialize DataTable
        const table = $('#kt_datatable_calon_karyawan').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('hiring.data') }}",
                type: 'GET'
            },
            columns: [
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row, meta) {
                        return `<div class="form-check form-check-sm form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" value="${row.id}" />
                                </div>`;
                    }
                },
                {data: 'nama_lengkap', name: 'nama_lengkap'},
                {data: 'email_pribadi', name: 'email_pribadi'},
                {data: 'no_ktp', name: 'no_ktp'},
                {data: 'telp_pribadi', name: 'telp_pribadi'},
                {data: 'jenis_kelamin', name: 'jenis_kelamin'},
                {data: 'status_pernikahan', name: 'status_pernikahan'},
                {data: 'created_at', name: 'created_at'},
                {data: 'dokumen', name: 'dokumen', orderable: false, searchable: false}, // TAMBAHKAN INI
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    className: 'text-end'
                }
            ],
            order: [[8, 'desc']], // KARENA SEKARANG ADA KOLOM BARU
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            language: {
                processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Loading...',
                search: '',
                searchPlaceholder: 'Search...',
                lengthMenu: 'Show _MENU_',
                info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                infoEmpty: 'No entries found',
                infoFiltered: '(filtered from _MAX_ total entries)',
                zeroRecords: 'No matching records found',
                emptyTable: 'No data available in table',
                paginate: {
                    first: 'First',
                    last: 'Last',
                    next: 'Next',
                    previous: 'Previous'
                }
            },
            drawCallback: function() {
                KTMenu.createInstances();
            }
        });

        // Custom search
        $('#kt_datatable_search_calon').on('keyup', function() {
            table.search(this.value).draw();
        });

        // Detail button click
        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id');
            
            $.ajax({
                url: `/manage-hiring/${id}`,
                type: 'GET',
                beforeSend: function() {
                    $('#detail-content').html('<div class="text-center"><span class="spinner-border spinner-border-lg align-middle"></span></div>');
                },
                success: function(response) {
                    if(response.success) {
                        const data = response.data;
                        let html = `
                            <div class="row g-5">
                                <!-- Informasi Personal -->
                                <div class="col-12">
                                    <div class="border-bottom pb-3 mb-5">
                                        <h4 class="text-gray-800 fw-bold">Informasi Personal</h4>
                                    </div>
                                    <div class="row g-5">
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">Nama Lengkap</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.nama_lengkap || '-'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">Email Pribadi</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.email_pribadi || '-'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">No. KTP</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.no_ktp || '-'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">Jenis Kelamin</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">Tempat, Tanggal Lahir</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.tempat_tanggal_lahir || '-'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">Agama</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.agama || '-'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">Status Pernikahan</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.status_pernikahan || '-'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">Golongan Darah</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.gol_darah || '-'}</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Informasi Kontak & Alamat -->
                                <div class="col-12">
                                    <div class="border-bottom pb-3 mb-5">
                                        <h4 class="text-gray-800 fw-bold">Informasi Kontak & Alamat</h4>
                                    </div>
                                    <div class="row g-5">
                                        <div class="col-md-12">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">Alamat</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.alamat || '-'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">No. Telepon</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.telp_pribadi || '-'}</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Informasi Keuangan -->
                                <div class="col-12">
                                    <div class="border-bottom pb-3 mb-5">
                                        <h4 class="text-gray-800 fw-bold">Informasi Keuangan</h4>
                                    </div>
                                    <div class="row g-5">
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">NPWP</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.no_npwp || '-'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">Nama Bank</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.nama_bank || '-'}</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-gray-600 fw-semibold fs-7 mb-2">No. Rekening</label>
                                            <div class="text-gray-800 fw-bold fs-6">${data.no_rek || '-'}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        $('#detail-content').html(html);
                        $('#kt_modal_detail_calon').modal('show');
                    }
                },
                error: function() {
                    toastr.error('Gagal mengambil data');
                }
            });
        });

        // Convert to Karyawan
        $(document).on('click', '.btn-convert', function() {
            const id = $(this).data('id');
            const nama = $(this).data('nama');
            
            Swal.fire({
                title: 'Konfirmasi',
                text: `Yakin ingin menjadikan ${nama} sebagai karyawan?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya!',
                cancelButtonText: 'Batal!',
                customClass: {
                    confirmButton: 'btn btn-primary',
                    cancelButton: 'btn btn-secondary'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/manage-hiring/${id}`,
                        type: 'PUT',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if(response.success) {
                                Swal.fire({
                                    title: 'Berhasil!',
                                    html: `${response.message}`,
                                    icon: 'success',
                                    confirmButtonText: 'OK',
                                    customClass: {
                                        confirmButton: 'btn btn-primary'
                                    }
                                });
                                table.ajax.reload();
                            } else {
                                toastr.error(response.message);
                            }
                        },
                        error: function(xhr) {
                            const message = xhr.responseJSON?.message || 'Terjadi kesalahan';
                            toastr.error(message);
                        }
                    });
                }
            });
        });

        // Delete button
        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id');
            const nama = $(this).data('nama');
            
            Swal.fire({
                title: 'Hapus Data',
                text: `Yakin ingin menghapus data ${nama}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                customClass: {
                    confirmButton: 'btn btn-danger',
                    cancelButton: 'btn btn-secondary'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/manage-hiring/${id}`,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if(response.success) {
                                toastr.success(response.message);
                                table.ajax.reload();
                            } else {
                                toastr.error(response.message);
                            }
                        },
                        error: function(xhr) {
                            const message = xhr.responseJSON?.message || 'Terjadi kesalahan';
                            toastr.error(message);
                        }
                    });
                }
            });
        });

        // Button Dokumen click
        $(document).on('click', '.btn-dokumen', function() {
            const id = $(this).data('id');
            
            $.ajax({
                url: `/manage-hiring/${id}`,
                type: 'GET',
                beforeSend: function() {
                    $('#dokumen-content').html('<div class="text-center"><span class="spinner-border spinner-border-lg align-middle"></span></div>');
                },
                success: function(response) {
                    if(response.success) {
                        const data = response.data;
                        const docs = [
                            {label: 'NPWP', file: data.file_npwp},
                            {label: 'SKCK', file: data.file_skck},
                            {label: 'KTP', file: data.file_ktp},
                            {label: 'Kartu Keluarga', file: data.file_kk},
                            {label: 'Ijazah', file: data.file_ijazah},
                            {label: 'Pas Foto', file: data.file_pas_foto}
                        ];
                        
                        let html = '<div class="row g-5">';
                        
                        docs.forEach(doc => {
                            const hasFile = doc.file && doc.file !== null && doc.file !== '';
                            const badgeClass = hasFile ? 'success' : 'danger';
                            const statusText = hasFile ? 'Tersedia' : 'Belum Upload';
                            const iconClass = hasFile ? 'check-circle' : 'cross-circle';
                            
                            html += `
                                <div class="col-md-6">
                                    <div class="card card-flush h-100">
                                        <div class="card-body d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex align-items-center mb-3">
                                                    <i class="ki-duotone ki-document fs-2x text-primary me-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    <div class="flex-grow-1">
                                                        <h4 class="mb-1">${doc.label}</h4>
                                                        <span class="badge badge-light-${badgeClass}">
                                                            <i class="ki-duotone ki-${iconClass} fs-7">
                                                                <span class="path1"></span>
                                                                <span class="path2"></span>
                                                            </i>
                                                            ${statusText}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            ${hasFile ? `
                                                <div class="text-end">
                                                    <a href="/storage/${doc.file}" target="_blank" class="btn btn-sm btn-light-primary">
                                                        <i class="ki-duotone ki-eye fs-4">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                            <span class="path3"></span>
                                                        </i>
                                                        Lihat File
                                                    </a>
                                                    <a href="/storage/${doc.file}" download class="btn btn-sm btn-light-success">
                                                        <i class="ki-duotone ki-download fs-4">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                            <span class="path3"></span>
                                                            <span class="path4"></span>
                                                            <span class="path5"></span>
                                                        </i>
                                                        Download
                                                    </a>
                                                </div>
                                            ` : '<p class="text-muted mb-0">File belum diupload</p>'}
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        
                        html += '</div>';
                        
                        $('#dokumen-content').html(html);
                        $('#kt_modal_dokumen').modal('show');
                    }
                },
                error: function() {
                    toastr.error('Gagal mengambil data dokumen');
                }
            });
        });
    });
</script>
@endpush
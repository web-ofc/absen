@extends('layouts.master')

@section('title', 'Data Karyawan')

@section('content')
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
            <!--begin::Page title-->
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">Data Karyawan</h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Dashboard</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Karyawan</li>
                </ul>
            </div>
            <!--end::Page title-->
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-fluid">
            <!--begin::Card-->
            <div class="card">
                <!--begin::Card header-->
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <!--begin::Search-->
                        <div class="d-flex align-items-center position-relative my-1">
                            <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <input type="text" id="search-input" class="form-control form-control-solid w-250px ps-13" placeholder="Cari karyawan...">
                        </div>
                        <!--end::Search-->
                    </div>
                    <div class="card-toolbar">
                        <!--begin::Toolbar-->
                        <div class="d-flex justify-content-end gap-2" data-kt-customer-table-toolbar="base">
                            <!--begin::Filter-->
                            <button type="button" class="btn btn-light-primary" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                                <i class="ki-duotone ki-filter fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Filter
                            </button>
                            <!--begin::Menu-->
                            <div class="menu menu-sub menu-sub-dropdown w-300px w-md-400px" data-kt-menu="true">
                                <!--begin::Header-->
                                <div class="px-7 py-5">
                                    <div class="fs-5 text-gray-900 fw-bold">Opsi Filter</div>
                                </div>
                                <!--end::Header-->
                                <!--begin::Separator-->
                                <div class="separator border-gray-200"></div>
                                <!--end::Separator-->
                                <!--begin::Content-->
                                <div class="px-7 py-5" data-kt-customer-table-filter="form">
                                    <!--begin::Input group-->
                                    <div class="mb-5">
                                        <label class="form-label fs-6 fw-semibold">Perusahaan:</label>
                                        <select class="form-select form-select-solid fw-bold" id="company_filter" data-placeholder="Semua Perusahaan" data-allow-clear="true">
                                            <option value="">Semua Perusahaan</option>
                                        </select>
                                    </div>
                                    <!--end::Input group-->
                                    <!--begin::Input group-->
                                    <div class="mb-5">
                                        <label class="form-label fs-6 fw-semibold">Jabatan:</label>
                                        <select class="form-select form-select-solid fw-bold" id="jabatan_filter" data-placeholder="Semua Jabatan" data-allow-clear="true">
                                            <option value="">Semua Jabatan</option>
                                        </select>
                                    </div>
                                    <!--end::Input group-->
                                    <!--begin::Input group-->
                                    <div class="mb-5">
                                        <label class="form-label fs-6 fw-semibold">Jenis Kontrak:</label>
                                        <select class="form-select form-select-solid fw-bold" id="kontrak_filter" data-placeholder="Semua Jenis" data-allow-clear="true">
                                            <option value="">Semua Jenis</option>
                                            <!-- ✅ Option akan diisi via JavaScript dari database -->
                                        </select>
                                    </div>
                                    <!--end::Input group-->
                                    <!--begin::Input group-->
                                    <div class="mb-5">
                                        <label class="form-label fs-6 fw-semibold">Status Kontrak:</label>
                                        <select class="form-select form-select-solid fw-bold" id="status_kontrak_filter" data-placeholder="Semua Status" data-allow-clear="true">
                                            <option value="">Semua Status</option>
                                            <option value="aktif">Aktif</option>
                                            <option value="akan_expired">Akan Expired (30 Hari)</option>
                                            <option value="expired">Expired</option>
                                            <option value="permanen">Permanen</option>
                                        </select>
                                    </div>
                                    <!--end::Input group-->
                                    <!--begin::Input group-->
                                    <div class="mb-5">
                                        <label class="form-label fs-6 fw-semibold">Sisa Cuti:</label>
                                        <select class="form-select form-select-solid fw-bold" id="cuti_filter" data-placeholder="Semua Kondisi" data-allow-clear="true">
                                            <option value="">Semua Kondisi</option>
                                            <option value="banyak">Banyak (>5 Hari)</option>
                                            <option value="sedikit">Sedikit (1-5 Hari)</option>
                                            <option value="habis">Habis (0 Hari)</option>
                                        </select>
                                    </div>
                                    <!--end::Input group-->
                                    <!--begin::Input group-->
                                    <div class="mb-5">
                                        <label class="form-label fs-6 fw-semibold">Status Pernikahan:</label>
                                        <select class="form-select form-select-solid fw-bold" id="status_pernikahan_filter" data-placeholder="Semua Status" data-allow-clear="true">
                                            <option value="">Semua Status</option>
                                            <option value="belum menikah">Belum Menikah</option>
                                            <option value="menikah">Menikah</option>
                                            <option value="janda/duda">Janda/Duda</option>
                                        </select>
                                    </div>
                                    <!--end::Input group-->
                                    <!--begin::Input group-->
                                    <div class="mb-5">
                                        <label class="form-label fs-6 fw-semibold">Status Karyawan:</label>
                                        <select class="form-select form-select-solid fw-bold" id="status_resign_filter" data-placeholder="Semua Status" data-allow-clear="true">
                                            <option value="">Semua Status</option>
                                            <option value="aktif">Aktif</option>
                                            <option value="resign">Resign</option>
                                        </select>
                                    </div>
                                    <!--end::Input group-->
                                    <!--begin::Actions-->
                                    <div class="d-flex justify-content-end">
                                        <button type="button" class="btn btn-light btn-active-light-primary fw-semibold me-2 px-6" id="reset_filter">Reset</button>
                                        <button type="button" class="btn btn-primary fw-semibold px-6" id="apply_filter">Terapkan</button>
                                    </div>
                                    <!--end::Actions-->
                                </div>
                                <!--end::Content-->
                            </div>
                            <!--end::Menu-->
                            <!--end::Filter-->
                            
                            <a href="{{ route('manage-karyawan.create') }}" class="btn btn-primary">
                                <i class="ki-duotone ki-plus fs-2"></i>
                                Tambah Karyawan
                            </a>

                            <a href="#" id="export-btn" class="btn btn-light-success">
                                <i class="ki-duotone ki-exit-up fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Export Excel
                            </a>
                        </div>
                        <!--end::Toolbar-->
                    </div>
                </div>
                <!--end::Card header-->

                <!--begin::Card body-->
                <div class="card-body pt-0">
                    <!--begin::Table-->
                    <table class="table align-middle table-row-dashed fs-6 gy-5" id="karyawan-table">
                        <thead>
                            <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                <th class="w-10px pe-2">
                                    <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                                        <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#karyawan-table .form-check-input" value="1">
                                    </div>
                                </th>
                                <th class="min-w-125px">NIK</th>
                                <th class="min-w-125px">Nama Lengkap</th>
                                <th class="min-w-125px">Join Date</th>
                                <th class="min-w-125px">Email</th>
                                <th class="min-w-100px">Telepon</th>
                                <th class="min-w-125px">Status Pernikahan</th>
                                <th class="min-w-125px">Jabatan</th>
                                <th class="min-w-125px">Kontrak</th>
                                <th class="min-w-125px">Sisa Cuti</th>
                                <th class="min-w-100px">Status</th>
                                <th class="min-w-125px">Dibuat Oleh</th>
                                <th class="min-w-125px">Last Update</th>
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
        </div>
    </div>
    <!--end::Content-->
</div>
<!--end::Content wrapper-->
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Load filter options
    $.get("{{ route('karyawan.filter-options') }}", function(data) {
        // Populate companies dropdown
        data.companies.forEach(function(company) {
            $('#company_filter').append(`<option value="${company.id}">${company.company_name}</option>`);
        });
        
        // Populate jabatans dropdown
        data.jabatans.forEach(function(jabatan) {
            $('#jabatan_filter').append(`<option value="${jabatan.id}">${jabatan.nama_jabatan}</option>`);
        });

         // ✅ TAMBAHKAN: Populate jenis kontrak dropdown
        data.jenis_kontraks.forEach(function(kontrak) {
            $('#kontrak_filter').append(`<option value="${kontrak.id}">${kontrak.nama_kontrak}</option>`);
        });
    });

    // Initialize DataTable dengan optimasi
    var table = $('#karyawan-table').DataTable({
        processing: true,
        serverSide: true,
        deferRender: true, // Optimasi rendering
        ajax: {
            url: "{{ route('karyawan.data') }}",
            type: 'GET',
            data: function(d) {
                d.company_filter = $('#company_filter').val();
                d.jabatan_filter = $('#jabatan_filter').val();
                d.kontrak_filter = $('#kontrak_filter').val();
                d.status_kontrak_filter = $('#status_kontrak_filter').val();
                d.cuti_filter = $('#cuti_filter').val();
                d.status_pernikahan_filter = $('#status_pernikahan_filter').val();
                d.status_resign_filter = $('#status_resign_filter').val(); // ✅ TAMBAHAN
            }
        },
        columns: [
            {
                data: 'DT_RowIndex', 
                name: 'DT_RowIndex', 
                orderable: false, 
                searchable: false,
                render: function(data, type, row) {
                    return `<div class="form-check form-check-sm form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" value="${row.id}">
                    </div>`;
                }
            },
            {data: 'nik', name: 'nik'},
            {data: 'nama_lengkap', name: 'nama_lengkap'},
            {data: 'join_date', name: 'join_date'},
            {
                data: 'email_pribadi', 
                name: 'email_pribadi',
                render: function(data) {
                    return data || '-';
                }
            },
            {
                data: 'telp_pribadi', 
                name: 'telp_pribadi',
                render: function(data) {
                    return data || '-';
                }
            },
            {
                data: 'status_pernikahan', 
                name: 'status_pernikahan',
                render: function(data) {
                    let badgeClass = '';
                    switch(data) {
                        case 'belum menikah':
                            badgeClass = 'badge-light-primary';
                            break;
                        case 'menikah':
                            badgeClass = 'badge-light-success';
                            break;
                        case 'janda/duda':
                            badgeClass = 'badge-light-warning';
                            break;
                    }
                    return `<span class="badge ${badgeClass}">${data}</span>`;
                }
            },
            {
                data: 'posisi',
                name: 'posisi',
                title: 'Jabatan & Perusahaan',
                orderable: false,
                searchable: false
            },
            {
                data: 'kontrak',
                name: 'kontrak',
                title: 'Kontrak',
                orderable: false,
                searchable: false,
                className: 'text-center'
            },
            {
                data: 'sisa_cuti',
                name: 'sisa_cuti',
                title: 'Sisa Cuti',
                orderable: false,
                searchable: false,
                className: 'text-center'
            },
            {
                data: 'status_resign',
                name: 'status_resign',
                title: 'Status',
                orderable: true,
                searchable: false,
                className: 'text-center'
            },
            {
            data: 'created_by', 
            name: 'createdBy.name',
            orderable: false,
            searchable: false,
            
            },
            {
            data: 'updated_by', 
            name: 'updatedBy.name',
            orderable: false,
            searchable: false,
            },
            {
                data: 'action', 
                name: 'action', 
                orderable: false, 
                searchable: false,
                className: 'text-end'
            }
        ],
        order: [[1, 'desc']],
        pageLength: 25, // Naikkan default ke 25 untuk mengurangi request
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        language: {
            processing: '<div class="d-flex justify-content-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>',
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Data tidak ditemukan",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        },
        drawCallback: function() {
            KTMenu.createInstances();
        },
    });

    // Custom search dengan debounce untuk mengurangi request
    var searchTimeout;
    $('#search-input').on('keyup', function() {
        var value = this.value;
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.search(value).draw();
        }, 500); // Delay 500ms
    });

    // Apply filter button
    $('#apply_filter').on('click', function() {
        table.ajax.reload();
    });

    // Reset filter button
    $('#reset_filter').on('click', function() {
        $('#company_filter').val('').trigger('change');
        $('#jabatan_filter').val('').trigger('change');
        $('#kontrak_filter').val('').trigger('change');
        $('#status_kontrak_filter').val('').trigger('change');
        $('#cuti_filter').val('').trigger('change');
        $('#status_pernikahan_filter').val('').trigger('change');
        $('#status_resign_filter').val('').trigger('change'); // ✅ TAMBAHAN
        table.ajax.reload();
    });

    $(document).on('click', '.delete-btn', function() {
        let id = $(this).data('id');
        let deleteUrl = "{{ route('manage-karyawan.destroy', ':id') }}".replace(':id', id);
        
        Swal.fire({
            title: 'Hapus Data?',
            text: 'Data karyawan yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: deleteUrl, // ✅ Menggunakan named route
                    method: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: res.message,
                                timer: 2000,
                                showConfirmButton: false
                            });
                            $('#karyawan-table').DataTable().ajax.reload();
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan saat menghapus data'
                        });
                    }
                });
            }
        });
    });

    // Handle Toggle Resign
    $(document).on('click', '.toggle-resign-btn', function() {
        let id = $(this).data('id');
        let currentStatus = $(this).data('status');
        let toggleUrl = "{{ route('karyawan.toggle-resign', ':id') }}".replace(':id', id);
        
        let title = currentStatus ? 'Batalkan Status Resign?' : 'Resign Karyawan?';
        let text = currentStatus 
            ? 'Karyawan akan aktif kembali dan bisa login ke sistem.' 
            : 'Karyawan akan dinonaktifkan dan tidak bisa login ke sistem.';
        let confirmText = currentStatus ? 'Ya, Aktifkan!' : 'Ya, Resign!';
        
        Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: currentStatus ? '#50cd89' : '#f1416c',
            confirmButtonText: confirmText,
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: toggleUrl,
                    method: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: res.message,
                                timer: 2000,
                                showConfirmButton: false
                            });
                            table.ajax.reload(null, false); // Reload tanpa reset pagination
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan'
                        });
                    }
                });
            }
        });
    });

    // Export button dengan filter
    $('#export-btn').on('click', function(e) {
        e.preventDefault();
        
        // Ambil filter yang aktif
        let filters = {
            company_filter: $('#company_filter').val(),
            jabatan_filter: $('#jabatan_filter').val(),
            kontrak_filter: $('#kontrak_filter').val(),
            status_kontrak_filter: $('#status_kontrak_filter').val(),
            cuti_filter: $('#cuti_filter').val(),
            status_pernikahan_filter: $('#status_pernikahan_filter').val(),
            status_resign_filter: $('#status_resign_filter').val() // ✅ TAMBAHAN
        };
        
        // Build URL dengan query string
        let params = new URLSearchParams();
        Object.keys(filters).forEach(key => {
            if (filters[key]) {
                params.append(key, filters[key]);
            }
        });
        
        // Redirect ke route export
        window.location.href = "{{ route('karyawan.export') }}" + '?' + params.toString();
        
        // Show loading notification
        Swal.fire({
            title: 'Sedang Export...',
            html: 'Mohon tunggu, data sedang diproses.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        // Close loading setelah 3 detik
        setTimeout(() => {
            Swal.close();
        }, 3000);
    });

    // Success message
    @if(session('success'))
        Swal.fire({
            title: 'Berhasil!',
            text: "{{ session('success') }}",
            icon: 'success',
            buttonsStyling: false,
            confirmButtonText: "Ok",
            customClass: {
                confirmButton: "btn btn-primary"
            }
        });
    @endif
});
</script>
@endpush
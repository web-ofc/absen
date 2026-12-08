@extends('layouts.master')

@section('title', 'Data Jabatan & Perusahaan Karyawan')


@section('content')
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
            <!--begin::Page title-->
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    Data Jabatan & Perusahaan Karyawan
                </h1>
            </div>
            <!--end::Page title-->
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class=" ">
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
                            <input type="text" id="kt_search" class="form-control form-control-solid w-250px ps-13" placeholder="Cari karyawan..." />
                        </div>
                        <!--end::Search-->
                    </div>
                </div>
                <!--end::Card header-->

                <!--begin::Card body-->
                <div class="card-body py-4">
                    <!--begin::Table-->
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_datatable">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-50px">No</th>
                                    <th class="min-w-100px">NIK</th>
                                    <th class="min-w-150px">Nama Lengkap</th>
                                    <th class="min-w-150px">Email</th>
                                    <th class="min-w-100px">Join Date</th>
                                    <th class="min-w-150px">Jabatan Terbaru</th>
                                    <th class="min-w-100px">Tgl Mutasi Jabatan</th>
                                    <th class="min-w-150px">Perusahaan Terbaru</th>
                                    <th class="min-w-100px">Tgl Mutasi Perusahaan</th>
                                    <th class="text-end min-w-100px">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold">
                            </tbody>
                        </table>
                    </div>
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
    <!-- DataTables JS -->
    <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    
    <script>
        "use strict";

        var KTDatatablesServerSide = function () {
            var table;
            var dt;

            var initDatatable = function () {
                dt = $("#kt_datatable").DataTable({
                    searchDelay: 500,
                    processing: true,
                    serverSide: true,
                    order: [[2, 'asc']], // Sort by nama_lengkap
                    stateSave: false,
                    ajax: {
                        url: "{{ route('jabatanperusahaankaryawan.data') }}",
                    },
                    columns: [
                        { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                        { data: 'nik', name: 'nik' },
                        { data: 'nama_lengkap', name: 'nama_lengkap' },
                        { data: 'email_pribadi', name: 'email_pribadi' },
                        { data: 'join_date_formatted', name: 'join_date', searchable: false },
                        { data: 'status_jabatan', name: 'nama_jabatan_terbaru' },
                        { data: 'tgl_mutasi_jabatan', name: 'tgl_mutasi_jabatan_terakhir', searchable: false },
                        { data: 'status_perusahaan', name: 'company_name_terbaru' },
                        { data: 'tgl_mutasi_perusahaan', name: 'tgl_mutasi_perusahaan_terakhir', searchable: false },
                        { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' },
                    ],
                    columnDefs: [
                        {
                            targets: 0,
                            className: 'text-center'
                        }
                    ],
                    language: {
                        processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Loading...',
                        search: 'Cari:',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                        infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
                        infoFiltered: '(difilter dari _MAX_ total data)',
                        paginate: {
                            first: 'Pertama',
                            last: 'Terakhir',
                            next: 'Selanjutnya',
                            previous: 'Sebelumnya'
                        },
                        emptyTable: 'Tidak ada data yang tersedia',
                        zeroRecords: 'Tidak ada data yang cocok'
                    }
                });

                table = dt.$;

                // Custom search handler
                $('#kt_search').on('keyup', function () {
                    dt.search(this.value).draw();
                });
            }

            return {
                init: function () {
                    initDatatable();
                }
            };
        }();

        // On document ready
        KTUtil.onDOMContentLoaded(function () {
            KTDatatablesServerSide.init();
        });
    </script>
@endpush
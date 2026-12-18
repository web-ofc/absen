@extends('layouts.master')

@section('title', 'Saldo Cuti Karyawan')

@section('content')
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
            <!--begin::Page title-->
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    {{ isset($atasanId) ? 'Saldo Cuti Tim' : 'Saldo Cuti Karyawan' }}
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Saldo Cuti</li>
                </ul>
            </div>
            <!--end::Page title-->
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-fluid">
            @if(!empty($isAdmin) && !empty($missingStartDateCuti) && $missingStartDateCuti->isNotEmpty())
            <div class="alert alert-dismissible fade show d-flex align-items-start justify-content-between rounded-3 px-5 py-4 mb-6" style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 3px solid #d97706;">
                <div class="pe-4">
                    <div class="fw-semibold mb-1" style="color: #0f172a; font-size: 14px;">
                        {{ $missingStartDateCuti->count() }} karyawan PKWT/PKWTT belum memiliki Start Date Cuti
                    </div>
                    <div class="mb-3" style="color: #64748b; font-size: 12.5px;">
                        Lengkapi Start Date Cuti agar perhitungan saldo cuti aktif untuk karyawan berikut:
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($missingStartDateCuti as $emp)
                            <a href="{{ route('manage-karyawan.show', $emp->id) }}" target="_blank"
                               class="text-decoration-none fw-semibold px-3 py-1 rounded-2"
                               style="font-size: 12px; background: #f8fafc; border: 1px solid #e2e8f0; color: #334155;">
                                {{ $emp->nama_lengkap }} <span style="color: #94a3b8;">({{ $emp->kode_kontrak }})</span> &rarr;
                            </a>
                        @endforeach
                    </div>
                </div>
                <button type="button" class="btn btn-icon btn-sm btn-active-light-secondary flex-shrink-0" data-bs-dismiss="alert" aria-label="Tutup">
                    <i class="ki-duotone ki-cross fs-3 text-gray-500"><span class="path1"></span><span class="path2"></span></i>
                </button>
            </div>
            @endif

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
                    <div class="card-toolbar">
                        <div class="d-flex flex-wrap justify-content-end gap-2" data-kt-user-table-toolbar="base">
                            <select id="periode_filter" class="form-select form-select-solid w-175px">
                                <option value="">Semua Periode</option>
                                @foreach($periodes as $periode)
                                <option value="{{ $periode->id }}"
                                    {{ isset($currentPeriode) && $currentPeriode->id == $periode->id ? 'selected' : '' }}>
                                    {{ $periode->periode_tahun }}
                                </option>
                                @endforeach
                            </select>

                            <select id="status_saldo_filter" class="form-select form-select-solid w-175px">
                                <option value="">Semua Status Saldo</option>
                                <option value="minus">Minus (&lt; 0)</option>
                                <option value="habis">Habis (0)</option>
                                <option value="tersedia">Tersedia (&gt; 0)</option>
                            </select>

                            @if(!empty($isAdmin))
                            <!--begin::Bulk Balance Minus-->
                            <button type="button" class="btn btn-light-danger" id="btn_open_bulk_balance_minus">
                                <i class="ki-duotone ki-check-square fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Cuti Minus → Unpaid Leave
                                <span id="badge_minus_count" class="badge badge-danger ms-2 d-none">0</span>
                            </button>
                            <!--end::Bulk Balance Minus-->
                            @endif

                            <!--begin::Export-->
                            <button type="button" class="btn btn-light-primary" id="kt_export">
                                <i class="ki-duotone ki-exit-up fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Export
                            </button>
                            <!--end::Export-->
                        </div>
                    </div>
                </div>
                <!--end::Card header-->

                <!--begin::Card body-->
                <div class="card-body py-4">
                    <div class="table-responsive">
                        <!--begin::Table-->
                        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_saldocuti_table">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-45px">No</th>
                                    <th class="min-w-175px">Karyawan</th>
                                    <th class="min-w-95px text-center">Masa Kerja</th>
                                    <th class="min-w-120px">Periode</th>
                                    <th class="min-w-95px text-end" data-bs-toggle="tooltip" title="Jatah cuti tahunan reguler (12 hari atau prorata cutoff 1-23, di luar additional)">
                                        Jatah Tahunan
                                    </th>
                                    <th class="min-w-105px text-end" data-bs-toggle="tooltip" title="Akumulasi jatah reguler yang sudah bisa dipakai s/d bulan ini (maks 12)">
                                        Jatah s/d Bln Ini
                                    </th>
                                    <th class="min-w-95px text-end" data-bs-toggle="tooltip" title="Additional masa kerja sesuai Aturan Cuti Additional, terbuka 1 Januari saat periode memasuki rollover">
                                        Additional
                                    </th>
                                    <th class="min-w-90px text-end" data-bs-toggle="tooltip" title="Total cuti approved yang memotong saldo pada periode ini">
                                        Terpakai
                                    </th>
                                    <th class="min-w-95px text-end" data-bs-toggle="tooltip" title="Penyesuaian balance cuti oleh HR (termasuk hasil potong gaji)">
                                        Balance HR
                                    </th>
                                    <th class="min-w-105px text-end fw-bolder bg-light-success" data-bs-toggle="tooltip" title="Jatah s/d Bln Ini + Additional + Balance HR - Terpakai (tetap simpan histori saat expired)">
                                        SISA CUTI
                                    </th>
                                    <th class="min-w-105px text-center">Status</th>
                                    @if(!empty($isAdmin))
                                    <th class="min-w-120px text-end">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="text-gray-600 fw-semibold">
                            </tbody>
                        </table>
                        <!--end::Table-->
                    </div>
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->
        </div>
    </div>
    <!--end::Content-->
</div>
<!--end::Content wrapper-->

<!-- Hidden input untuk atasan_id -->
<input type="hidden" id="atasan_id" value="{{ $atasanId ?? '' }}">

@if(!empty($isAdmin))
    @include('dashboard.dashboard-admin.saldo-cuti.partials.modal-bulk-balance-minus')
@endif

@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        const isAdmin = {{ !empty($isAdmin) ? 'true' : 'false' }};

        const columns = [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'nama_karyawan', name: 'karyawan.nama_lengkap'},
            {data: 'masa_kerja', name: 'masa_kerja_tahun', className: 'text-center'},
            {data: 'periode', name: 'periode_tahun'},
            {data: 'jatah_tahunan_fmt', name: 'jatah_tahunan', className: 'text-end'},
            {data: 'jatah_berjalan_fmt', name: 'jatah_berjalan', className: 'text-end'},
            {data: 'additional_cuti_fmt', name: 'additional_cuti', className: 'text-end'},
            {data: 'cuti_terpakai_fmt', name: 'cuti_terpakai', className: 'text-end'},
            {data: 'balance_cuti_fmt', name: 'balance_cuti', className: 'text-end'},
            {data: 'sisa_cuti_fmt', name: 'sisa_cuti', className: 'text-end'},
            {data: 'status', name: 'status', orderable: false, searchable: false, className: 'text-center'},
        ];

        if (isAdmin) {
            columns.push({data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end'});
        }

        var table = $('#kt_saldocuti_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('saldocuti.data') }}",
                data: function(d) {
                    d.periode_cuti_id = $('#periode_filter').val();
                    d.status_saldo = $('#status_saldo_filter').val();
                    d.atasan_id = $('#atasan_id').val();
                }
            },
            columns: columns,
            order: [[9, 'asc']],
            language: {
                processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
                search: "",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                infoFiltered: "(difilter dari _MAX_ total data)",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                },
                zeroRecords: "Tidak ada data yang ditemukan",
                emptyTable: "Tidak ada data tersedia"
            },
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
        });

        $('#kt_search').on('keyup', function() {
            table.search(this.value).draw();
        });

        $('#periode_filter, #status_saldo_filter').on('change', function() {
            table.ajax.reload();
            if (isAdmin && typeof window.refreshMinusBadgeCount === 'function') {
                window.refreshMinusBadgeCount($('#periode_filter').val());
            }
        });

        if (isAdmin && typeof window.refreshMinusBadgeCount === 'function') {
            window.refreshMinusBadgeCount($('#periode_filter').val());
        }

        // Buka Modal Bulk Balance Cuti Minus
        $('#btn_open_bulk_balance_minus').on('click', function() {
            const periodeId = $('#periode_filter').val() || "{{ $currentPeriode->id ?? '' }}";
            window.openBulkBalanceMinusModal(periodeId);
        });

        // Tombol cepat per baris: Balance 1 karyawan minus ke 0
        $(document).on('click', '.btn-balance-single', function() {
            const karyawanId = $(this).data('karyawan-id');
            const periodeId = $(this).data('periode-id');
            window.openBulkBalanceMinusModal(periodeId, karyawanId);
        });

        // Export functionality
        $('#kt_export').on('click', function() {
            var periodeId = $('#periode_filter').val();
            var statusSaldo = $('#status_saldo_filter').val();
            var atasanId = $('#atasan_id').val();
            var periodeName = periodeId ? $('#periode_filter option:selected').text().trim() : 'Semua Periode';

            Swal.fire({
                title: 'Export Saldo Cuti',
                html: 'Export data periode <strong>' + periodeName + '</strong>?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Export!',
                cancelButtonText: 'Batal',
                buttonsStyling: false,
                customClass: {
                    confirmButton: "btn btn-primary me-2",
                    cancelButton: "btn btn-light"
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses Export',
                        text: 'Mohon tunggu, sedang mengunduh data...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = "{{ route('saldocuti.export') }}";

                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = "{{ csrf_token() }}";
                    form.appendChild(csrfInput);

                    if (periodeId) {
                        const periodeInput = document.createElement('input');
                        periodeInput.type = 'hidden';
                        periodeInput.name = 'periode_cuti_id';
                        periodeInput.value = periodeId;
                        form.appendChild(periodeInput);
                    }

                    if (statusSaldo) {
                        const statusInput = document.createElement('input');
                        statusInput.type = 'hidden';
                        statusInput.name = 'status_saldo';
                        statusInput.value = statusSaldo;
                        form.appendChild(statusInput);
                    }

                    if (atasanId) {
                        const atasanInput = document.createElement('input');
                        atasanInput.type = 'hidden';
                        atasanInput.name = 'atasan_id';
                        atasanInput.value = atasanId;
                        form.appendChild(atasanInput);
                    }

                    document.body.appendChild(form);
                    form.submit();
                    document.body.removeChild(form);

                    setTimeout(function() {
                        Swal.close();
                        Swal.fire({
                            text: 'Download dimulai! Periksa folder download Anda.',
                            icon: 'success',
                            timer: 3000,
                            showConfirmButton: false,
                            buttonsStyling: false
                        });
                    }, 2000);
                }
            });
        });
    });
</script>
@endpush

@extends('layouts.master')

@section('title', 'Metrix Kehadiran Karyawan')
@section('content')
<style>
.badge-light-purple {
    background-color: #00494e !important;
    color: #fff !important;
}
</style>

<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bold fs-3 mb-1">Metrix Kehadiran</span>
                <span class="text-muted mt-1 fw-semibold fs-7">Rekap kehadiran harian karyawan</span>
            </h3>
        </div>
        <div class="card-toolbar">
            <div class="d-flex align-items-center gap-2">
                <div class="d-flex align-items-center position-relative">
                    <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-3">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    <input type="text"
                        id="search-input"
                        class="form-control form-control-solid w-250px ps-10"
                        placeholder="Cari NIK / nama">
                </div>

                <select class="form-select form-select-solid w-150px" id="filter-month">
                    @for($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}" {{ $i == now()->month ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(null, $i, 1)->locale('id')->isoFormat('MMMM') }}
                        </option>
                    @endfor
                </select>

                <select class="form-select form-select-solid w-100px" id="filter-year">
                    @php
                        $currentYear = now()->year;
                        $minYear = \App\Models\Attendance::min(DB::raw('YEAR(time_in)')) ?? $currentYear;
                        $maxYear = $currentYear + 2;
                    @endphp

                    @for($y = $maxYear; $y >= $minYear; $y--)
                        <option value="{{ $y }}" {{ $y == $currentYear ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endfor
                </select>

                <button type="button" class="btn btn-light-primary" id="btn-export">
                    <i class="ki-duotone ki-exit-up fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Export
                </button>
            </div>
        </div>
    </div>

    <div class="card-body py-4">
        <div class="d-flex flex-wrap align-items-center gap-4 mb-6 fs-7 text-gray-700">
            <span class="d-flex align-items-center gap-2"><span class="legend-dot badge-light-success"></span>Hadir</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot badge-light-warning"></span>Belum absen pulang</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot badge-light-info"></span>Sakit</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot badge-light-primary"></span>Cuti</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot" style="background: linear-gradient(135deg, #b8daff 50%, #c3e6cb 50%);"></span>Cuti setengah hari</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot" style="background-color: #00494e;"></span>WFH</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot badge-danger"></span>Libur nasional</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot badge-light-danger border border-danger"></span>Akhir pekan</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot" style="background-color: #800000;"></span>Alpha</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot" style="background-color: #f1f1f4; border: 1px dashed #d8d8e5;"></span>Belum aktif</span>
            <span class="d-flex align-items-center gap-2"><span class="legend-dot badge-light-secondary"></span>Belum lewat</span>
        </div>
        <p class="text-muted fs-8 mb-5">
            Alpha dihitung mulai tanggal pertama karyawan punya data absensi, sakit, cuti, atau WFH.
            Tanggal sebelumnya ditandai belum aktif.
        </p>

        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-6 gy-5" id="metrix-table">
                <thead>
                    <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                        <th>No</th>
                        <th>NIK</th>
                        <th>Nama</th>
                        <th>Kehadiran</th>
                        <th>Ringkasan</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 fw-semibold">
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var table = $('#metrix-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('metrixkehadiran.data') }}",
            data: function(d) {
                d.month = $('#filter-month').val();
                d.year = $('#filter-year').val();
                d.search_value = $('#search-input').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, width: '2%', className: 'text-center align-middle' },
            { data: 'nik', name: 'nik', width: '5%', className: 'align-middle' },
            { data: 'nama', name: 'nama', width: '5%', className: 'align-middle' },
            { data: 'kehadiran', name: 'kehadiran', orderable: false, searchable: false, width: '60%', className: 'text-center align-middle' },
            { data: 'summary', name: 'summary', orderable: false, searchable: false, width: '20%', className: 'text-center align-middle' }
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
        language: {
            processing: "Memuat...",
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_",
            info: "_START_–_END_ dari _TOTAL_",
            infoEmpty: "0 data",
            infoFiltered: "(dari _MAX_)",
            paginate: { first: "Awal", last: "Akhir", next: "›", previous: "‹" },
            zeroRecords: "Tidak ada data",
            emptyTable: "Tidak ada data"
        },
        drawCallback: function() {
            $('[data-bs-toggle="tooltip"]').tooltip({ html: true });
        }
    });

    $('#filter-month, #filter-year').on('change', function() {
        table.ajax.reload();
    });

    let searchTimeout;
    $('#search-input').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.ajax.reload();
        }, 500);
    });

    $('#btn-export').on('click', function() {
        var month = $('#filter-month').val();
        var year = $('#filter-year').val();
        var monthName = $('#filter-month option:selected').text().trim();

        Swal.fire({
            text: 'Export data ' + monthName + ' ' + year + '?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Export',
            cancelButtonText: 'Batal',
            buttonsStyling: false,
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-light"
            }
        }).then((result) => {
            if (!result.isConfirmed) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "{{ route('metrixkehadiran.export') }}";

            [['_token', "{{ csrf_token() }}"], ['month', month], ['year', year]].forEach(function(pair) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = pair[0];
                input.value = pair[1];
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        });
    });
});
</script>
@endpush

@push('css')
<style>
.badge-sm {
    padding: 0.35rem 0.5rem;
    font-size: 0.75rem;
}

.legend-dot {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 3px;
}

#metrix-table tbody tr:hover {
    background-color: #f5f8fa;
}

.gap-1 { gap: 0.25rem; }
.gap-2 { gap: 0.5rem; }
.gap-3 { gap: 0.75rem; }
</style>
@endpush

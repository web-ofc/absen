@extends('layouts.master')

@section('title', 'File A1 Saya')

@section('content')
<div class="container-xxl">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <h3 class="fw-bold m-0">A1 Files</h3>
                    </div>
                    <div class="card-toolbar">
                        <select id="yearFilter"
                                class="form-select form-select-solid fw-bold w-auto"
                                data-control="select2"
                                data-placeholder="Filter Tahun"
                                data-hide-search="true">
                            @forelse($years as $y)
                                <option value="{{ $y }}" {{ (int)$y === (int)$currentYear ? 'selected' : '' }}>
                                    {{ $y }}
                                </option>
                            @empty
                                <option value="{{ $currentYear }}" selected>{{ $currentYear }}</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                <div class="card-body pt-0">

                    <div class="table-responsive">
                        <table id="filesTable" class="table align-middle table-row-dashed fs-6 gy-5">
                            <thead>
                                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-120px">Aksi</th>
                                    <th class="min-w-100px text-center">Tahun</th>
                                    <th class="min-w-100px text-center">Tipe</th>
                                    <th class="min-w-150px text-center">Upload Date</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-600"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {

    $('#yearFilter').select2({ minimumResultsForSearch: Infinity });

    const table = $('#filesTable').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        ajax: {
            url: '{{ route('api.my-reimbursement-files.datatables') }}',
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: function(d) {
                const year = $('#yearFilter').val();
                d.year = year;


                return d;
            }
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function(data, type, row) {
                    return `
                        <a href="${row.actions.download_url}"
                           class="btn btn-light-success btn-sm"
                           target="_blank"
                           title="Download File">
                            <i class="ki-duotone ki-file-down fs-2">
                                <span class="path1"></span><span class="path2"></span>
                            </i>
                            Download
                        </a>
                    `;
                }
            },
            { data: 'year', className: 'text-center' },
            { data: 'extension_badge', orderable: false, className: 'text-center' },
            {
                data: 'created_at',
                className: 'text-center',
                render: function(data, type, row) {
                    return `<span title="${row.created_at_full}">${data}</span>`;
                }
            }
        ],
        order: [[4, 'desc']],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        language: {
            emptyTable: "Tidak ada file untuk tahun ini",
            zeroRecords: "Tidak ada file yang cocok",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ files",
            infoEmpty: "Menampilkan 0 - 0 dari 0 files",
            infoFiltered: "(filtered dari _MAX_ total files)",
            lengthMenu: "Tampilkan _MENU_ files",
            loadingRecords: "Loading...",
            processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
            search: "Cari:",
            paginate: { first: "First", last: "Last", next: "Next", previous: "Previous" }
        },
        drawCallback: function() {
            KTMenu.createInstances();
            $('[title]').tooltip();
        }
    });

    $('#yearFilter').on('change', function() {
        table.ajax.reload(null, true);
    });
});
</script>
@endpush

@extends('layouts.master')

@section('title', 'Pengajuan Work From Home')

@section('content')
<!--begin::Card-->
<div class="card card-flush">
    <!--begin::Card header-->
    <div class="card-header align-items-center py-5 gap-2 gap-md-5">
        <div class="card-title">
            <h3 class="fw-bold mb-0">Daftar Pengajuan Work From Home</h3>
        </div>
    </div>
    <!--end::Card header-->
    
    {{-- 🔥 TAMBAH INI - Hidden Inputs --}}
    @if(isset($karyawanId) && $karyawanId)
        <input type="hidden" id="hiddenKaryawanId" value="{{ $karyawanId }}">
    @endif

    @if(isset($startDate) && $startDate)
        <input type="hidden" id="hiddenStartDate" value="{{ $startDate }}">
    @endif

    @if(isset($endDate) && $endDate)
        <input type="hidden" id="hiddenEndDate" value="{{ $endDate }}">
    @endif

    @if(auth()->user()->karyawan_id)
        <input type="hidden" id="hiddenAtasanId" value="{{ auth()->user()->karyawan_id }}">
    @endif
    
    {{-- 🔥 TAMBAH INI - Filter Section --}}
    <div class="card-body border-top pt-6">
        <div class="row g-3 mb-5">
            {{-- Search --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Cari</label>
                <input type="text" id="searchInput" class="form-control form-control-solid" placeholder="Cari nama, alasan...">
            </div>

            {{-- Filter Karyawan --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Karyawan</label>
                <select id="filterKaryawan" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Karyawan">
                    <option value="">Semua Karyawan</option>
                    @foreach($karyawans as $k)
                        <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Atasan --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Atasan</label>
                <select id="filterAtasan" class="form-select form-select-solid" 
                        data-control="select2" 
                        data-placeholder="Semua Atasan"
                        {{ auth()->user()->karyawan_id ? 'disabled' : '' }}>
                    <option value="">Semua Atasan</option>
                    @foreach(\App\Models\Karyawan::whereHas('bawahan')->orderBy('nama_lengkap')->get() as $atasan)
                        <option value="{{ $atasan->id }}" 
                            {{ auth()->user()->karyawan_id == $atasan->id ? 'selected' : '' }}>
                            {{ $atasan->nama_lengkap }}
                            @if(auth()->user()->karyawan_id == $atasan->id)
                                (Saya)
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Dokumen --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Dokumen</label>
                <select id="filterDokumen" class="form-select form-select-solid">
                    <option value="">Semua</option>
                    <option value="1">Ada Dokumen</option>
                    <option value="0">Belum Upload</option>
                </select>
            </div>

            {{-- Filter Tanggal Mulai --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Dari Tanggal</label>
                <input type="text" id="filterStartDate" class="form-control form-control-solid" placeholder="Pilih tanggal">
            </div>

            {{-- Filter Tanggal Selesai --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Sampai Tanggal</label>
                <input type="text" id="filterEndDate" class="form-control form-control-solid" placeholder="Pilih tanggal">
            </div>

            {{-- Tombol Reset --}}
            <div class="col-md-3 d-flex align-items-end">
                <button type="button" id="btnResetFilter" class="btn btn-light-primary w-100">
                    <i class="ki-duotone ki-arrows-circle fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Reset Filter
                </button>
            </div>
        </div>
    </div>
    {{-- END Filter Section --}}
    
    <!--begin::Card body-->
    <div class="card-body pt-0">
        <!--begin::Table-->
        <table id="pengajuanTable" class="table align-middle table-row-dashed fs-6 gy-5">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th class="w-10px pe-2">No</th>
                    <th class="min-w-150px">Karyawan</th>
                    <th class="min-w-150px">Atasan</th>
                    <th class="min-w-100px">Tanggal WFH</th>
                    <th class="min-w-200px">Alasan</th>
                    <th class="min-w-100px">Bukti</th>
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

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    
    // 🔥 TAMBAH INI - Initialize Flatpickr
    const filterStartDatePicker = flatpickr("#filterStartDate", {
        dateFormat: "Y-m-d",
        locale: "id"
    });

    const filterEndDatePicker = flatpickr("#filterEndDate", {
        dateFormat: "Y-m-d",
        locale: "id"
    });
    
    // 🔥 TAMBAH INI - Initialize Select2
    $('#filterKaryawan').select2();
    $('#filterAtasan').select2();

    // Initialize DataTable
    let table = $('#pengajuanTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('reportwfhatasan.data') }}",
            data: function(d) {
                d.search_value = $('#searchInput').val();
                d.karyawan_id = $('#hiddenKaryawanId').val() || $('#filterKaryawan').val(); // 🔥 UPDATE
                d.atasan_id = $('#hiddenAtasanId').val() || $('#filterAtasan').val(); // 🔥 UPDATE
                d.start_date = $('#hiddenStartDate').val() || $('#filterStartDate').val(); // 🔥 UPDATE
                d.end_date = $('#hiddenEndDate').val() || $('#filterEndDate').val(); // 🔥 UPDATE
                d.has_upload = $('#filterDokumen').val(); // 🔥 BARU
            }
        },
        columns: [
            {
                data: 'DT_RowIndex', 
                name: 'DT_RowIndex', 
                orderable: false, 
                searchable: false,
                className: 'text-center'
            },
            { data: 'karyawan', name: 'karyawan.nama_lengkap' },
            { data: 'atasan', name: 'atasan.nama_lengkap' },
            { data: 'date_formatted', name: 'date' },
            { data: 'alasan', name: 'alasan' },
            { data: 'upload_link', name: 'upload', orderable: false, searchable: false },
        ],
        order: [[3, 'desc']],
        pageLength: 10,
        searching: false, // 🔥 DISABLE default search (pakai custom)
        language: {
            emptyTable: "Tidak ada data pengajuan WFH",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            lengthMenu: "Tampilkan _MENU_ data",
            loadingRecords: "Memuat...",
            processing: "Memproses...",
            search: "Cari:",
            zeroRecords: "Data tidak ditemukan",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });
    
    // 🔥 TAMBAH INI - Auto-fill filter dari URL
    @if(isset($karyawanId) && $karyawanId)
        $('#filterKaryawan').val('{{ $karyawanId }}').trigger('change');
    @endif

    @if(isset($startDate) && $startDate)
        filterStartDatePicker.setDate('{{ $startDate }}');
    @endif

    @if(isset($endDate) && $endDate)
        filterEndDatePicker.setDate('{{ $endDate }}');
    @endif
    
    // 🔥 TAMBAH INI - Search dengan debounce
    let searchTimeout;
    $('#searchInput').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.ajax.reload();
        }, 500);
    });

    // 🔥 TAMBAH INI - Filter change events
    $('#filterKaryawan, #filterAtasan, #filterDokumen').on('change', function() {
        table.ajax.reload();
    });

    $('#filterStartDate, #filterEndDate').on('change', function() {
        table.ajax.reload();
    });

    // 🔥 TAMBAH INI - Reset Filter
    $('#btnResetFilter').on('click', function() {
        $('#searchInput').val('');
        $('#filterKaryawan').val('').trigger('change');
        $('#filterDokumen').val('');
        
        // Jangan reset atasan kalo user punya karyawan_id
        @if(!auth()->user()->karyawan_id)
            $('#filterAtasan').val('').trigger('change');
        @endif
        
        filterStartDatePicker.clear();
        filterEndDatePicker.clear();
        table.ajax.reload();
    });

});
</script>
@endpush
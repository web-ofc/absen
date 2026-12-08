@extends('layouts.master')

@section('content')
<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    Pengajuan Sakit
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Pengajuan Sakit</li>
                </ul>
            </div>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="">
            <div class="card">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <h3 class="fw-bold mb-0">Daftar Pengajuan Sakit</h3>
                    </div>
                </div>

                {{-- Filter Section --}}
                <div class="card-body border-top pt-6">
                    <div class="row g-3 mb-5">
                        {{-- Search --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Cari</label>
                            <input type="text" id="searchInput" class="form-control form-control-solid" placeholder="Cari nama, catatan...">
                        </div>

                        {{-- Filter Karyawan (Admin Only) --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Karyawan</label>
                            <select id="filterKaryawan" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Karyawan">
                                <option value="">Semua Karyawan</option>
                                @foreach(\App\Models\Karyawan::orderBy('nama_lengkap')->get() as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Filter Status --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select id="filterStatus" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Status">
                                <option value="">Semua Status</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>

                        {{-- Filter Atasan (Admin Only) --}}
                       <div class="col-md-3">
                            <label class="form-label fw-semibold">Atasan</label>
                            <select id="filterAtasan" class="form-select form-select-solid" 
                                    data-control="select2" 
                                    data-placeholder="Semua Atasan"
                                    {{ auth()->user()->karyawan_id ? 'disabled' : '' }}> {{-- 🔥 Disabled jika user punya karyawan_id --}}
                                <option value="">Semua Atasan</option>
                                @foreach(\App\Models\Karyawan::whereHas('bawahan')->orderBy('nama_lengkap')->get() as $atasan)
                                    <option value="{{ $atasan->id }}" 
                                        {{ auth()->user()->karyawan_id == $atasan->id ? 'selected' : '' }}> {{-- 🔥 Auto-select jika match --}}
                                        {{ $atasan->nama_lengkap }}
                                    </option>
                                @endforeach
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

                        {{-- Filter Dokumen --}}
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Dokumen</label>
                            <select id="filterDokumen" class="form-select form-select-solid">
                                <option value="">Semua</option>
                                <option value="1">Ada Dokumen</option>
                                <option value="0">Belum Upload</option>
                            </select>
                        </div>

                        {{-- Di bawah <div class="card-header">, sebelum Filter Section --}}
                        @if(isset($karyawanId) && $karyawanId)
                            <input type="hidden" id="hiddenKaryawanId" value="{{ $karyawanId }}">
                        @endif

                        @if(isset($startDate) && $startDate)
                            <input type="hidden" id="hiddenStartDate" value="{{ $startDate }}">
                        @endif

                        @if(isset($endDate) && $endDate)
                            <input type="hidden" id="hiddenEndDate" value="{{ $endDate }}">
                        @endif

                        @if(isset($status) && $status)
                            <input type="hidden" id="hiddenStatus" value="{{ $status }}">
                        @endif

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

                <div class="card-body pt-0">
                    <table class="table align-middle table-row-dashed fs-6 gy-5" id="pengajuan_table">
                        <thead>
                            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                <th class="min-w-50px">No</th>
                                <th class="min-w-125px">Nama Pegawai</th>
                                <th class="min-w-150px">Periode</th>
                                <th class="min-w-75px">Durasi</th>
                                <th class="min-w-150px">Nama Atasan</th>
                                <th class="min-w-100px">Status</th>
                                <th class="min-w-100px">Dokumen</th>
                                <th class="min-w-200px">Dibuat Oleh</th>
                                <th class="min-w-200px">Update Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 fw-semibold">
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
    // Fungsi untuk menghitung dan menampilkan hari sakit
    function updatePreviewHariSakit() {
        const startDate = startDatePicker.selectedDates[0];
        const endDate = endDatePicker.selectedDates[0];
        
        if (!startDate || !endDate) {
            $('#previewHariSakit').hide();
            return;
        }
        
        if (endDate < startDate) {
            $('#previewHariSakit').hide();
            return;
        }
        
        // Array nama hari dalam bahasa Indonesia
        const namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                          'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        
        let daftarHariHTML = '<div class="d-flex flex-wrap gap-2">';
        let currentDate = new Date(startDate);
        let totalHari = 0;
        
        // Loop dari start_date sampai end_date
        while (currentDate <= endDate) {
            const dayName = namaHari[currentDate.getDay()];
            const dayNum = currentDate.getDate();
            const monthName = namaBulan[currentDate.getMonth()];
            const year = currentDate.getFullYear();
            
            // Cek apakah akhir pekan
            const isWeekend = currentDate.getDay() === 0 || currentDate.getDay() === 6;
            const badgeClass = isWeekend ? 'badge-light-warning' : 'badge-light-primary';
            
            daftarHariHTML += `
                <span class="badge ${badgeClass} fs-7 fw-semibold">
                    ${dayName}, ${dayNum} ${monthName} ${year}
                </span>
            `;
            
            totalHari++;
            
            // Pindah ke hari berikutnya
            currentDate.setDate(currentDate.getDate() + 1);
        }
        
        daftarHariHTML += '</div>';
        
        // Update tampilan
        $('#totalHari').text(totalHari);
        $('#daftarHari').html(daftarHariHTML);
        $('#previewHariSakit').slideDown();
    }

    // Initialize Flatpickr for modal dates
    const startDatePicker = flatpickr("#start_date", {
        dateFormat: "Y-m-d",
        locale: "id",
        onChange: function() {
            updatePreviewHariSakit();
        }
    });

    const endDatePicker = flatpickr("#end_date", {
        dateFormat: "Y-m-d",
        locale: "id",
        onChange: function() {
            updatePreviewHariSakit();
        }
    });

    // Initialize Flatpickr for filter dates
    const filterStartDatePicker = flatpickr("#filterStartDate", {
        dateFormat: "Y-m-d",
        locale: "id"
    });

    const filterEndDatePicker = flatpickr("#filterEndDate", {
        dateFormat: "Y-m-d",
        locale: "id"
    });

    // Initialize Select2 for filters
    $('#filterKaryawan').select2();
    $('#filterStatus').select2();
    $('#filterAtasan').select2();

    // Initialize DataTable
    let table = $('#pengajuan_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('reportsakitatasan.data') }}",
            type: 'GET',
            data: function(d) {
                d.search_value = $('#searchInput').val();
                d.karyawan_id = $('#hiddenKaryawanId').val() || $('#filterKaryawan').val(); // 🔥 UPDATE
                d.status = $('#hiddenStatus').val() || $('#filterStatus').val(); // 🔥 UPDATE
                d.atasan_id = $('#filterAtasan').val();
                 d.atasan_id = $('#hiddenAtasanId').val() || $('#filterAtasan').val();
                d.start_date = $('#hiddenStartDate').val() || $('#filterStartDate').val(); // 🔥 UPDATE
                d.end_date = $('#hiddenEndDate').val() || $('#filterEndDate').val(); // 🔥 UPDATE
                d.has_upload = $('#filterDokumen').val();
            }
        },
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'user_name', name: 'user_name', orderable: false, searchable: false},
            {data: 'periode', name: 'start_date'},
            {data: 'durasi', name: 'durasi', orderable: false, searchable: false},
            {data: 'approved_by_name', name: 'approved_by_name', orderable: false, searchable: false},
            {data: 'status', name: 'status'},
            {data: 'upload', name: 'upload', orderable: false, searchable: false},
            {data: 'created_by', name: 'created_by' },
            {data: 'updated_by', name: 'updated_by' },
        ],
        order: [[2, 'desc']],
        searching: false,
        language: {
            processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Loading...',
            emptyTable: "Tidak ada data pengajuan sakit",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ditemukan data yang sesuai",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    @if(isset($karyawanId) && $karyawanId)
        $('#filterKaryawan').val('{{ $karyawanId }}').trigger('change');
    @endif

    @if(isset($status) && $status)
        $('#filterStatus').val('{{ $status }}').trigger('change');
    @endif

    @if(isset($startDate) && $startDate)
        filterStartDatePicker.setDate('{{ $startDate }}');
    @endif

    @if(isset($endDate) && $endDate)
        filterEndDatePicker.setDate('{{ $endDate }}');
    @endif

    // Search dengan keyup (debounce 500ms)
    let searchTimeout;
    $('#searchInput').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.ajax.reload();
        }, 500);
    });

    // Filter change events
    $('#filterKaryawan, #filterStatus, #filterAtasan, #filterDokumen').on('change', function() {
        table.ajax.reload();
    });

    $('#filterStartDate, #filterEndDate').on('change', function() {
        table.ajax.reload();
    });

    // Reset Filter
    $('#btnResetFilter').on('click', function() {
        $('#searchInput').val('');
        $('#filterKaryawan').val('').trigger('change');
        $('#filterStatus').val('').trigger('change');
        $('#filterAtasan').val('').trigger('change');
        $('#filterDokumen').val('');
          // 🔥 JANGAN RESET ATASAN kalo user punya karyawan_id
        @if(!auth()->user()->karyawan_id)
            $('#filterAtasan').val('').trigger('change');
        @endif
        filterStartDatePicker.clear();
        filterEndDatePicker.clear();
        table.ajax.reload();
    });


    // Function untuk initialize Select2
    function initSelect2() {
        $('#karyawan_id').select2({
            dropdownParent: $('#modal_form'),
            placeholder: 'Pilih Pegawai',
            allowClear: true,
            width: '100%'
        });
    }

    function formatDate(dateString) {
        if (!dateString) return '-';
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return new Date(dateString).toLocaleDateString('id-ID', options);
    }

    function formatDateTime(dateTimeString) {
        if (!dateTimeString) return '-';
        const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };
        return new Date(dateTimeString).toLocaleDateString('id-ID', options);
    }


});
</script>
@endpush
@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <!--begin::Col - Total Alpha Card-->
<div class="col-md-3 mb-5">
    <div class="card bg-light-danger">
        <div class="card-body d-flex align-items-center justify-content-between py-4">
            <div>
                <h3 class="text-danger fw-bold mb-1">Total Karyawan Belum Checkin</h3>
                <p class="text-muted mb-0">Hari ini, {{ \Carbon\Carbon::now()->isoFormat('D MMMM YYYY') }}</p>
            </div>
            <div class="text-danger fw-bold" style="font-size: 3rem;" id="totalAlphaCount">
                <span class="spinner-border spinner-border-sm"></span>
            </div>
        </div>
    </div>
</div>
<!--end::Col-->
    <div class="row g-5 g-xl-10 mb-5 mb-xl-10">
        <!--begin::Col - Karyawan Alpha-->
        <div class="col-12">
            <div class="card mb-5 mb-xl-8">
                <div class="card-header border-0">
                    <h3 class="card-title align-items-start flex-column">
                       
                        <span class="text-muted mt-1 fw-semibold fs-7">
                            <i class="ki-outline ki-calendar fs-6 me-1"></i>
                            {{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM YYYY') }}
                        </span>
                    </h3>
                    <div class="card-toolbar">
                        <button type="button" class="btn btn-sm btn-light-danger" id="refreshButton">
                            <i class="ki-outline ki-arrows-circle fs-3"></i>
                            Refresh
                        </button>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <!--begin::Search-->
                    <div class="mb-5">
                        <div class="position-relative">
                            <span class="svg-icon svg-icon-3 svg-icon-gray-500 position-absolute top-50 translate-middle ms-6">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect opacity="0.5" x="17.0365" y="15.1223" width="8.15546" height="2" rx="1" transform="rotate(45 17.0365 15.1223)" fill="currentColor"/>
                                    <path d="M11 19C6.55556 19 3 15.4444 3 11C3 6.55556 6.55556 3 11 3C15.4444 3 19 6.55556 19 11C19 15.4444 15.4444 19 11 19ZM11 5C7.53333 5 5 7.53333 5 11C5 14.4667 7.53333 17 11 17C14.4667 17 17 14.4667 17 11C17 7.53333 14.4667 5 11 5Z" fill="currentColor"/>
                                </svg>
                            </span>
                            <input type="text" id="searchInputAlpha" class="form-control form-control-solid ps-10" placeholder="Cari nama karyawan..."/>
                        </div>
                    </div>
                    <!--end::Search-->
                    
                    <!--begin::DataTable-->
                    <div class="scroll-y me-n5 pe-5 h-400px h-xl-550px">
                        <table id="dailyLogsAlphaTable" class="table table-row-bordered gy-5" style="width:100%">
                            <thead class="d-none">
                                <tr>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <!--end::DataTable-->
                </div>
            </div>
        </div>
        <!--end::Col - Karyawan Alpha-->
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {

    // DataTable untuk Karyawan Alpha
   var tableAlpha = $('#dailyLogsAlphaTable').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        ajax: {
            url: '{{ route("karyawanalpha.data") }}',
            type: 'GET'
        },
       columns: [
        {
            data: null,
            orderable: false,
            searchable: false,
            render: function(data, type, row) {
                return `
                    <div class="d-flex flex-stack mb-4">
                        <div class="d-flex align-items-center me-2">
                            ${data.avatar}
                            <div>
                                ${data.nama_tanggal}
                                ${data.schedule_info || ''} 
                            </div>
                        </div>
                        ${data.status_badge}
                    </div>
                `;
            }
        }
    ],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
        lengthChange: true, // ✅ Ubah jadi true
        ordering: false,
        drawCallback: function(settings) {
            var api = this.api();
            $('#totalAlphaCount').text(api.page.info().recordsTotal);
        }
    });

    // Custom search dengan debounce
    var searchTimeout;
    $('#searchInputAlpha').on('keyup', function() {
        clearTimeout(searchTimeout);
        var searchValue = this.value;
        var $searchInput = $(this);
        
        // Show loading indicator
        $searchInput.addClass('pe-10');
        if ($searchInput.next('.search-loading').length === 0) {
            $searchInput.after('<span class="search-loading position-absolute top-50 end-0 translate-middle-y me-3"><span class="spinner-border spinner-border-sm text-danger" role="status"></span></span>');
        }
        
        searchTimeout = setTimeout(function() {
            tableAlpha.search(searchValue).draw();
            
            // Remove loading indicator
            setTimeout(function() {
                $('.search-loading').remove();
                $searchInput.removeClass('pe-10');
            }, 300);
        }, 500);
    });

    // Refresh button
    $('#refreshButton').on('click', function() {
        var $btn = $(this);
        var originalHtml = $btn.html();
        
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Loading...');
        
        tableAlpha.ajax.reload(function() {
            setTimeout(function() {
                $btn.prop('disabled', false).html(originalHtml);
            }, 500);
        }, false);
    });


});
</script>
@endpush

@endsection
@extends('layouts.master')
@section('butuh-kalender', '1')
@section('title', 'Pengajuan WFH Planner')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css" rel="stylesheet">
<style>
    .fc {
        border-radius: 8px;
        overflow: hidden;
    }
    .fc .fc-toolbar.fc-header-toolbar {
        margin-bottom: 1.5rem;
    }
    .fc .fc-button {
        padding: 0.5rem 1rem;
        text-transform: uppercase;
        font-weight: 600;
        font-size: 0.875rem;
    }
    .fc .fc-button-primary {
        background-color: #009ef7;
        border-color: #009ef7;
    }
    .fc .fc-button-primary:hover {
        background-color: #0095e8;
        border-color: #0095e8;
    }
    .fc-event {
        border-radius: 4px;
        padding: 2px 4px;
        font-size: 0.85rem;
    }
    .fc-daygrid-day-number {
        font-size: 0.9rem;
        font-weight: 500;
    }
    .fc-daygrid-more-link {
        background: #009ef7 !important;
        color: white !important;
        padding: 2px 6px !important;
        border-radius: 4px !important;
        font-weight: 600 !important;
        font-size: 0.75rem !important;
    }
    .fc-popover {
        border-radius: 8px !important;
        box-shadow: 0 0 20px rgba(0,0,0,0.15) !important;
    }
    .fc-popover-header {
        background: #009ef7 !important;
        color: white !important;
        font-weight: 600 !important;
    }

    /* Draggable Cards Styles */
    .draggable-cards-container {
        overflow-x: auto;
        overflow-y: hidden;
        white-space: nowrap;
        padding-bottom: 10px;
    }
    .draggable-cards-container::-webkit-scrollbar {
        height: 8px;
    }
    .draggable-cards-container::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 4px;
    }
    .draggable-cards-container::-webkit-scrollbar-thumb {
        background: #009ef7;
        border-radius: 4px;
    }
    .draggable-cards-container::-webkit-scrollbar-thumb:hover {
        background: #0095e8;
    }
    
    .draggable-card {
        display: inline-block;
        white-space: normal;
        vertical-align: top;
        cursor: move;
        transition: all 0.3s ease;
        width: 200px;
        margin-right: 15px;
    }
    .draggable-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 158, 247, 0.3) !important;
    }
    .draggable-card.fc-event-dragging {
        opacity: 0.6;
        transform: scale(0.95);
    }
    
    /* Highlight drop zones */
    .fc-day.fc-day-hover {
        background-color: rgba(0, 158, 247, 0.1) !important;
    }
    
    /* Animation for successful drop */
    @keyframes dropSuccess {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    
    .drop-success {
        animation: dropSuccess 0.3s ease;
    }

    /* Pulse animation for draggable hint */
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(0, 158, 247, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(0, 158, 247, 0); }
        100% { box-shadow: 0 0 0 0 rgba(0, 158, 247, 0); }
    }
    
    .draggable-card:first-child {
        animation: pulse 2s infinite;
    }
</style>
@endpush

@section('content')
{{-- Calendar Card --}}
<div class="card mb-5">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold mb-0">
                <i class="ki-duotone ki-calendar fs-2 me-2">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                Kalender WFH Planner
            </h3>
        </div>
        <div class="card-toolbar">
            <button class="btn btn-sm btn-light-primary" id="btnToggleCalendar">
                <i class="ki-duotone ki-eye fs-3"></i>
                Toggle Calendar
            </button>
        </div>
    </div>
    <div class="card-body pt-0" id="calendarContainer">
        <div id="calendar"></div>
        
        {{-- Draggable Cards Section --}}
        <div class="separator separator-dashed my-6"></div>
        
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h4 class="fw-bold mb-0">
                <i class="ki-duotone ki-user fs-2 me-2">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                Drag Karyawan ke Calendar
            </h4>
            <span class="badge badge-light-primary fs-7">
                <i class="ki-duotone ki-information-5 fs-6 me-1">
                    <span class="path1"></span>
                    <span class="path2"></span>
                    <span class="path3"></span>
                </i>
                Geser card ke tanggal di calendar
            </span>
        </div>

        <div class="draggable-cards-container d-flex flex-wrap justify-content-center gap-3" id="draggableCardsContainer">
            @foreach ($karyawans as $k)
                <div class="draggable-card" 
                    style="width: 120px;"
                    data-karyawan-id="{{ $k->id }}" 
                    data-karyawan-name="{{ $k->nama_lengkap }}">
                    <div class="card-body p-3 text-center">
                        <div class="symbol symbol-50px mb-3 mx-auto">
                            <div class="symbol-label fs-2 fw-bold text-white" 
                                style="background-color: {{ ['#009ef7', '#50cd89', '#f1416c', '#ffc700', '#7239ea', '#f6c000'][$k->id % 6] }};">
                                {{ strtoupper(substr($k->nama_lengkap, 0, 2)) }}
                            </div>
                        </div>
                        <h6 class="fw-bold text-gray-800 mb-0 fs-7">{{ $k->nama_lengkap }}</h6>
                        <div class="text-muted fs-8 mt-1">
                            <i class="ki-duotone ki-arrows-loop fs-7">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            Drag & Drop
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

    </div>
</div>

{{-- Table Card --}}
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold mb-0">Daftar Pengajuan Work From Home Planner</h3>
        </div>
        <div class="card-toolbar">
            <button class="btn btn-primary" id="btnAdd">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah Pengajuan
            </button>
        </div>
    </div>

    {{-- Filter Section --}}
    <div class="card-body border-bottom">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Filter Tanggal</label>
                <select id="filterType" class="form-select form-select-solid">
                    <option value="">Semua Data</option>
                    <option value="single">Tanggal Tertentu</option>
                    <option value="range">Rentang Tanggal</option>
                </select>
            </div>

            {{-- Single Date Filter --}}
            <div class="col-md-3" id="singleDateWrapper" style="display: none;">
                <label class="form-label fw-semibold">Pilih Tanggal</label>
                <input type="date" id="singleDate" class="form-control form-control-solid">
            </div>

            {{-- Range Date Filter --}}
            <div class="col-md-3" id="startDateWrapper" style="display: none;">
                <label class="form-label fw-semibold">Dari Tanggal</label>
                <input type="date" id="startDateFilter" class="form-control form-control-solid">
            </div>
            <div class="col-md-3" id="endDateWrapper" style="display: none;">
                <label class="form-label fw-semibold">Sampai Tanggal</label>
                <input type="date" id="endDateFilter" class="form-control form-control-solid">
            </div>

            <div class="col-md-auto">
                <button type="button" class="btn btn-light-primary" id="btnFilter">
                    <i class="ki-duotone ki-filter fs-3">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Filter
                </button>
                <button type="button" class="btn btn-light-danger" id="btnResetFilter">
                    <i class="ki-duotone ki-cross-circle fs-3">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Reset
                </button>
            </div>
        </div>
    </div>

    <div class="card-body pt-6">
        <table id="wfhPlannerTable" class="table align-middle table-row-dashed fs-6 gy-5">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th class="min-w-50px">No</th>
                    <th class="min-w-150px">Nama Karyawan</th>
                    <th class="min-w-200px">Periode WFH</th>
                    <th class="text-center min-w-100px">Jumlah Hari</th>
                    <th class="text-end min-w-100px">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

{{-- Modal Create / Edit --}}
<div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modalTitle">Tambah Pengajuan WFH Planner</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1"></i>
                </div>
            </div>

            <form id="formWFHPlanner">
                @csrf
                <input type="hidden" id="wfh_id">
                <input type="hidden" id="method" value="POST">

                <div class="modal-body py-10 px-lg-17">
                    <div class="row g-5">

                        {{-- Pilih Karyawan --}}
                        <div class="col-md-12">
                            <label class="required fs-6 fw-semibold mb-2">Karyawan</label>
                            <select name="karyawan_id" id="karyawan_id"
                                class="form-select form-select-solid"
                                data-control="select2"
                                data-dropdown-parent="#modalForm"
                                data-placeholder="Pilih Karyawan">
                                <option value="">Pilih Karyawan</option>
                                @foreach ($karyawans as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-karyawan_id"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="required fs-6 fw-semibold mb-2">Tanggal Mulai</label>
                            <input type="date" name="start_date" id="start_date" class="form-control form-control-solid">
                            <div class="invalid-feedback" id="error-start_date"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="required fs-6 fw-semibold mb-2">Tanggal Selesai</label>
                            <input type="date" name="end_date" id="end_date" class="form-control form-control-solid">
                            <div class="invalid-feedback" id="error-end_date"></div>
                        </div>

                        {{-- Info Jumlah Hari --}}
                        <div class="col-md-12">
                            <div class="alert alert-info d-flex align-items-center p-5">
                                <i class="ki-duotone ki-information-5 fs-2hx text-info me-4"></i>
                                <div class="d-flex flex-column">
                                    <h4 class="mb-1 text-dark">Jumlah Hari WFH</h4>
                                    <span id="infoJumlahHari">Pilih tanggal mulai dan selesai untuk menghitung jumlah hari</span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Simpan</span>
                        <span class="indicator-progress">Menyimpan...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
<script>
$(function () {
    let calendar;
    
    // Inisialisasi Select2
    $('#modalForm').on('shown.bs.modal', function () {
        $('#karyawan_id').select2();
    });

    // Toggle Calendar
    $('#btnToggleCalendar').on('click', function() {
        $('#calendarContainer').slideToggle();
    });

    // Handle Filter Type Change
    $('#filterType').on('change', function() {
        const filterType = $(this).val();
        
        // Hide all filter inputs
        $('#singleDateWrapper, #startDateWrapper, #endDateWrapper').hide();
        
        // Show relevant inputs
        if (filterType === 'single') {
            $('#singleDateWrapper').show();
        } else if (filterType === 'range') {
            $('#startDateWrapper, #endDateWrapper').show();
        }
        
        // Reset filter inputs
        $('#singleDate, #startDateFilter, #endDateFilter').val('');
    });

    // Hitung jumlah hari
    function calculateDays() {
        const startDate = $('#start_date').val();
        const endDate = $('#end_date').val();
        
        if (startDate && endDate) {
            const start = new Date(startDate);
            const end = new Date(endDate);
            const diffTime = end - start;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
            
            if (end >= start) {
                $('#infoJumlahHari').html(`<strong class="text-primary">${diffDays} hari</strong> kerja dari rumah`);
            } else {
                $('#infoJumlahHari').html('<span class="text-danger">Tanggal selesai harus setelah tanggal mulai</span>');
            }
        }
    }

    $('#start_date, #end_date').on('change', calculateDays);

    // Inisialisasi Calendar
    function initCalendar() {
        const calendarEl = document.getElementById('calendar');
        calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,dayGridWeek'
            },
            buttonText: {
                today: 'Hari Ini',
                month: 'Bulan',
                week: 'Minggu'
            },
            locale: 'id',
            height: 'auto',
            editable: true,
            droppable: true, // Enable dropping from external elements
            dayMaxEvents: 3,
            moreLinkText: function(num) {
                return '+ ' + num + ' lainnya';
            },
            events: "{{ route('plannerwfh.calendar') }}",
            
            // Handle drop from external draggable cards
            drop: function(info) {
                const karyawanId = $(info.draggedEl).data('karyawan-id');
                const karyawanName = $(info.draggedEl).data('karyawan-name');
                const dropDate = info.dateStr;
                
                // Show loading
                Swal.fire({
                    title: 'Menyimpan...',
                    html: `Membuat WFH untuk <strong>${karyawanName}</strong>`,
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Auto-save via AJAX
                $.ajax({
                    url: "{{ route('manage-plannerwfh.store') }}",
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        karyawan_id: karyawanId,
                        start_date: dropDate,
                        end_date: dropDate
                    },
                    success: function(res) {
                        if (res.success) {
                            calendar.refetchEvents();
                            table.ajax.reload();
                            
                            // Show success with animation
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                html: `<strong>${karyawanName}</strong> telah dijadwalkan WFH pada <strong>${new Date(dropDate).toLocaleDateString('id-ID')}</strong>`,
                                timer: 2000,
                                showConfirmButton: false
                            });
                            
                            // Add success animation to dropped date
                            $(info.jsEvent.target).closest('.fc-daygrid-day').addClass('drop-success');
                            setTimeout(() => {
                                $(info.jsEvent.target).closest('.fc-daygrid-day').removeClass('drop-success');
                            }, 300);
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = 'Terjadi kesalahan saat menyimpan data';
                        
                        if (xhr.status === 422) {
                            const errors = xhr.responseJSON.errors;
                            errorMsg = Object.values(errors).flat().join('<br>');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            html: errorMsg
                        });
                    }
                });
            },
            
            // Highlight drop zones on drag
            eventDragStart: function(info) {
                $('.fc-day').addClass('fc-day-hover');
            },
            eventDragStop: function(info) {
                $('.fc-day').removeClass('fc-day-hover');
            },
            
            eventClick: function(info) {
                const eventId = info.event.id;
                $.get(`/manage-plannerwfh/${eventId}/edit`, function(res) {
                    $('#modalTitle').text('Edit Pengajuan WFH Planner');
                    $('#wfh_id').val(res.id);
                    $('#method').val('PUT');
                    $('#karyawan_id').val(res.karyawan_id).trigger('change');
                    $('#start_date').val(res.start_date);
                    $('#end_date').val(res.end_date);
                    calculateDays();
                    $('#modalForm').modal('show');
                });
            },
            moreLinkClick: function(info) {
                showEmployeeListModal(info.date, info.allSegs);
                return 'popover';
            },
            dateClick: function(info) {
                $('#formWFHPlanner')[0].reset();
                $('#modalTitle').text('Tambah Pengajuan WFH Planner');
                $('#wfh_id').val('');
                $('#method').val('POST');
                $('#karyawan_id').val('').trigger('change');
                $('#start_date').val(info.dateStr);
                $('#end_date').val(info.dateStr);
                calculateDays();
                $('.is-invalid').removeClass('is-invalid');
                $('.invalid-feedback').text('');
                $('#modalForm').modal('show');
            }
        });
        calendar.render();
        
        // Initialize draggable cards
        initDraggableCards();
    }
    
    // Initialize Draggable Cards using FullCalendar Draggable
    function initDraggableCards() {
        const Draggable = FullCalendar.Draggable;
        const containerEl = document.getElementById('draggableCardsContainer');
        
        new Draggable(containerEl, {
            itemSelector: '.draggable-card',
            eventData: function(eventEl) {
                const karyawanId = $(eventEl).data('karyawan-id');
                const karyawanName = $(eventEl).data('karyawan-name');
                
                // Generate color based on karyawan_id
                const colors = ['#009ef7', '#50cd89', '#f1416c', '#ffc700', '#7239ea', '#f6c000'];
                const color = colors[karyawanId % colors.length];
                
                return {
                    title: karyawanName,
                    backgroundColor: color,
                    borderColor: color,
                    textColor: '#ffffff',
                    extendedProps: {
                        karyawan_id: karyawanId
                    }
                };
            }
        });
    }

    // Show Employee List Modal
    function showEmployeeListModal(date, segments) {
        const employees = segments.map(seg => ({
            id: seg.event.id,
            name: seg.event.title,
            startDate: seg.event.start,
            endDate: seg.event.end,
            color: seg.event.backgroundColor
        }));

        const formattedDate = new Date(date).toLocaleDateString('id-ID', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });

        let employeeListHtml = employees.map(emp => {
            const endDate = new Date(emp.endDate);
            endDate.setDate(endDate.getDate() - 1);
            
            return `
                <div class="d-flex align-items-center mb-3 p-3 rounded border border-gray-300 hover-elevate-up cursor-pointer employee-item" 
                     data-id="${emp.id}" 
                     style="transition: all 0.3s;">
                    <div class="symbol symbol-40px me-4">
                        <div class="symbol-label" style="background-color: ${emp.color};">
                            <span class="text-white fw-bold fs-6">${emp.name.substring(0, 2).toUpperCase()}</span>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <a href="#" class="text-gray-800 text-hover-primary fw-bold fs-6">${emp.name}</a>
                        <div class="text-muted fw-semibold fs-7">
                            <i class="ki-duotone ki-calendar fs-6 me-1">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            ${new Date(emp.startDate).toLocaleDateString('id-ID', {day: 'numeric', month: 'short'})} - 
                            ${endDate.toLocaleDateString('id-ID', {day: 'numeric', month: 'short', year: 'numeric'})}
                        </div>
                    </div>
                    <div>
                        <i class="ki-duotone ki-arrow-right fs-2 text-primary">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
            `;
        }).join('');

        Swal.fire({
            title: `<strong>WFH - ${formattedDate}</strong>`,
            html: `
                <div class="text-start">
                    <div class="mb-4">
                        <span class="badge badge-light-info fs-6">
                            <i class="ki-duotone ki-user fs-4 me-1">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            ${employees.length} Karyawan WFH
                        </span>
                    </div>
                    <div style="max-height: 400px; overflow-y: auto;">
                        ${employeeListHtml}
                    </div>
                </div>
            `,
            width: '600px',
            showCloseButton: true,
            showConfirmButton: false,
            customClass: {
                popup: 'rounded',
                htmlContainer: 'pb-0'
            },
            didRender: function() {
                $('.employee-item').on('click', function(e) {
                    e.preventDefault();
                    const employeeId = $(this).data('id');
                    Swal.close();
                    
                    $.get(`/manage-plannerwfh/${employeeId}/edit`, function(res) {
                        $('#modalTitle').text('Edit Pengajuan WFH Planner');
                        $('#wfh_id').val(res.id);
                        $('#method').val('PUT');
                        $('#karyawan_id').val(res.karyawan_id).trigger('change');
                        $('#start_date').val(res.start_date);
                        $('#end_date').val(res.end_date);
                        calculateDays();
                        $('#modalForm').modal('show');
                    });
                });
            }
        });
    }

    initCalendar();

    // DataTable
    let table = $('#wfhPlannerTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('plannerwfh.data') }}",
            data: function(d) {
                d.filter_type = $('#filterType').val();
                d.single_date = $('#singleDate').val();
                d.start_date_filter = $('#startDateFilter').val();
                d.end_date_filter = $('#endDateFilter').val();
            }
        },
        columns: [
            {data: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'nama_karyawan', name: 'nama_karyawan'},
            {data: 'periode', name: 'periode'},
            {data: 'jumlah_hari', name: 'jumlah_hari', className: 'text-center', orderable: false},
            {data: 'action', name: 'action', className: 'text-end', orderable: false, searchable: false},
        ]
    });

    // Apply Filter
    $('#btnFilter').on('click', function() {
        const filterType = $('#filterType').val();
        
        if (filterType === 'single' && !$('#singleDate').val()) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian',
                text: 'Silakan pilih tanggal terlebih dahulu!'
            });
            return;
        }
        
        if (filterType === 'range') {
            const startDate = $('#startDateFilter').val();
            const endDate = $('#endDateFilter').val();
            
            if (!startDate || !endDate) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: 'Silakan pilih tanggal mulai dan tanggal selesai!'
                });
                return;
            }
            
            if (new Date(endDate) < new Date(startDate)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: 'Tanggal selesai harus setelah tanggal mulai!'
                });
                return;
            }
        }
        
        table.ajax.reload();
    });

    // Reset Filter
    $('#btnResetFilter').on('click', function() {
        $('#filterType').val('').trigger('change');
        $('#singleDate, #startDateFilter, #endDateFilter').val('');
        table.ajax.reload();
    });

    // Open Modal Tambah
    $('#btnAdd').on('click', function() {
        $('#formWFHPlanner')[0].reset();
        $('#modalTitle').text('Tambah Pengajuan WFH Planner');
        $('#wfh_id').val('');
        $('#method').val('POST');
        $('#karyawan_id').val('').trigger('change');
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        $('#infoJumlahHari').text('Pilih tanggal mulai dan selesai untuk menghitung jumlah hari');
        $('#modalForm').modal('show');
    });

    // Submit Form
    $('#formWFHPlanner').on('submit', function(e) {
        e.preventDefault();
        let id = $('#wfh_id').val();
        let url = id ? `/manage-plannerwfh/${id}` : "{{ route('manage-plannerwfh.store') }}";
        let formData = new FormData(this);
        if (id) formData.append('_method', 'PUT');

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.success) {
                    $('#modalForm').modal('hide');
                    table.ajax.reload();
                    calendar.refetchEvents();
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message });
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    $.each(xhr.responseJSON.errors, function(key, value) {
                        $(`#${key}`).addClass('is-invalid');
                        $(`#error-${key}`).text(value[0]);
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Terjadi kesalahan server.' });
                }
            }
        });
    });

    // Edit
    $(document).on('click', '.editBtn', function() {
        let id = $(this).data('id');
        $.get(`/manage-plannerwfh/${id}/edit`, function(res) {
            $('#modalTitle').text('Edit Pengajuan WFH Planner');
            $('#wfh_id').val(res.id);
            $('#method').val('PUT');
            $('#karyawan_id').val(res.karyawan_id).trigger('change');
            $('#start_date').val(res.start_date);
            $('#end_date').val(res.end_date);
            calculateDays();
            $('#modalForm').modal('show');
        });
    });

    // Delete
    $(document).on('click', '.deleteBtn', function() {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Data?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/manage-plannerwfh/${id}`,
                    method: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        table.ajax.reload();
                        calendar.refetchEvents();
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message });
                    },
                    error: function() {
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Terjadi kesalahan saat menghapus data' });
                    }
                });
            }
        });
    });
});
</script>
@endpush
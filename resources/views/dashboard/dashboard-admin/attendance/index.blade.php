@extends('layouts.master')

@section('title', 'Attendance')

@push('styles')
<!-- DataTables Scroller CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/scroller/2.3.0/css/scroller.dataTables.min.css">
<style>
    div.dataTables_scrollHead table.dataTable {
        margin-bottom: 0 !important;
    }
    
    div.dataTables_scrollBody {
        border: none !important;
    }
    
    div.dataTables_scrollBody table {
        border-top: none !important;
    }
    
    div.DTS tbody th,
    div.DTS tbody td {
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
<!--begin::Toolbar-->
<div class="d-flex flex-wrap flex-stack mb-6">
    <!--begin::Title-->
    <h3 class="fw-bold my-2">
        Attendance List
        <span class="fs-6 text-gray-500 fw-semibold ms-1">Management</span>
    </h3>
    <!--end::Title-->
</div>
<!--end::Toolbar-->

<!--begin::Card-->
<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <!--begin::Card title-->
        <div class="card-title">
            <!--begin::Search-->
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                <input type="text" data-kt-attendance-table-filter="search" 
                    class="form-control form-control-solid w-250px ps-13" 
                    placeholder="Search attendance" />
            </div>
            <!--end::Search-->
        </div>
        <!--begin::Card title-->

        <!--begin::Card toolbar-->
        <div class="card-toolbar">
            <!--begin::Toolbar-->
            <div class="d-flex justify-content-end gap-2" data-kt-attendance-table-toolbar="base">
                <!--begin::Filter-->
                <button type="button" class="btn btn-light-primary me-3" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                    <i class="ki-duotone ki-filter fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Filter
                </button>
                <!--begin::Menu 1-->
                <div class="menu menu-sub menu-sub-dropdown w-300px w-md-325px" data-kt-menu="true">
                    <!--begin::Header-->
                    <div class="px-7 py-5">
                        <div class="fs-5 text-gray-900 fw-bold">Filter Options</div>
                    </div>
                    <!--end::Header-->

                    <!--begin::Separator-->
                    <div class="separator border-gray-200"></div>
                    <!--end::Separator-->

                    <!--begin::Content-->
                    <div class="px-7 py-5" data-kt-attendance-table-filter="form">
                        <!--begin::Input group-->
                        <div class="mb-5">
                            <label class="form-label fs-6 fw-semibold">Atasan:</label>
                            <select id="filterAtasan" class="form-select form-select-solid fw-bold" 
                                data-kt-select2="true" data-placeholder="Select option" 
                                data-allow-clear="true" data-hide-search="false"
                                {{ isset($selectedAtasanId) && $selectedAtasanId ? 'disabled' : '' }}>
                                <option value="">Semua Atasan</option>
                                @foreach($atasanList as $atasan)
                                    <option value="{{ $atasan->id }}" 
                                        {{ isset($selectedAtasanId) && $selectedAtasanId == $atasan->id ? 'selected' : '' }}>
                                        {{ $atasan->nama_lengkap }}
                                    </option>
                                @endforeach
                            </select>
                            
                            @if(isset($selectedAtasanId) && $selectedAtasanId)
                                <input type="hidden" id="hiddenAtasanId" value="{{ $selectedAtasanId }}">
                            @endif
                            <!-- Di dalam form filter, setelah atasan filter -->
                            @if(isset($selectedKaryawanId) && $selectedKaryawanId)
                                <input type="hidden" id="hiddenKaryawanId" value="{{ $selectedKaryawanId }}">
                            @endif

                            @if(isset($startDate) && $startDate)
                                <input type="hidden" id="hiddenStartDate" value="{{ $startDate }}">
                            @endif

                            @if(isset($endDate) && $endDate)
                                <input type="hidden" id="hiddenEndDate" value="{{ $endDate }}">
                            @endif

                            @if(isset($lateOnly) && $lateOnly)
                                <input type="hidden" id="hiddenLateOnly" value="{{ $lateOnly }}">
                            @endif

                            @if(isset($izinPulcep) && $izinPulcep)
                                <input type="hidden" id="hiddenIzinPulcep" value="{{ $izinPulcep }}">
                            @endif
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group-->
                        <div class="mb-5">
                            <label class="form-label fs-6 fw-semibold">Tanggal Mulai:</label>
                            <input type="date" id="filterStartDate" class="form-control form-control-solid">
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group-->
                        <div class="mb-5">
                            <label class="form-label fs-6 fw-semibold">Tanggal Selesai:</label>
                            <input type="date" id="filterEndDate" class="form-control form-control-solid">
                        </div>
                        <!--end::Input group-->

                        <!--begin::Input group-->
                        <div class="mb-5">
                            <label class="form-label fs-6 fw-semibold">Status:</label>
                            <select id="filterStatus" class="form-select form-select-solid fw-bold" 
                                data-kt-select2="true" data-placeholder="Select option" 
                                data-allow-clear="true" data-hide-search="true">
                                <option value="">Semua Status</option>
                                <option value="completed">Completed</option>
                                <option value="checkin_only">Belum Checkout</option>
                            </select>
                        </div>
                        <!--end::Input group-->

                        <!--begin::Actions-->
                        <div class="d-flex justify-content-end">
                            <button type="reset" class="btn btn-light btn-active-light-primary fw-semibold me-2 px-6" 
                                data-kt-menu-dismiss="true" data-kt-attendance-table-filter="reset">Reset</button>
                            <button type="submit" class="btn btn-primary fw-semibold px-6" 
                                data-kt-menu-dismiss="true" data-kt-attendance-table-filter="filter">Apply</button>
                        </div>
                        <!--end::Actions-->
                    </div>
                    <!--end::Content-->
                </div>
                <!--end::Menu 1-->
                <!--end::Filter-->

                <!--begin::Export-->
                <button type="button" class="btn btn-light-primary me-3" id="btnExportExcel">
                    <i class="ki-duotone ki-exit-up fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Export Excel
                </button>
                <!--end::Export-->
                @if (auth()->check() && auth()->user()->role !== 'user')
                    <a href="{{ route('manage-attendanceadmin.create') }}" class="btn btn-primary">
                        <i class="ki-duotone ki-plus fs-2"></i>
                        Tambah Absensi
                    </a>
                @endif
                <!--end::Add attendance-->
            </div>
            <!--end::Toolbar-->
        </div>
        <!--end::Card toolbar-->
    </div>
    <!--end::Card header-->

    <!--begin::Card body-->
    <div class="card-body py-4">
        <!--begin::Show Entries-->
        <div class="d-flex align-items-center mb-5">
            <label class="fs-6 fw-semibold me-2">Show</label>
            <select id="entriesSelect" class="form-select form-select-solid form-select-sm w-auto">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="all">All (Virtual Scroll)</option>
            </select>
            <span class="fs-6 fw-semibold ms-2">entries</span>
        </div>
        <!--end::Show Entries-->

        <!--begin::Table-->
        <div class="table-responsive">
            <table id="attendanceTable" class="table align-middle table-row-dashed fs-6 gy-5" style="width:100%">
                <thead>
                    <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                        <th class="min-w-50px">No</th>
                        <th class="min-w-125px">User</th>
                        <th class="min-w-125px">Jadwal Kerja</th>         <!-- ✅ TAMBAH -->
                        <th class="min-w-125px">Status Kehadiran</th> 
                         <th class="min-w-200px">Note Late</th> <!-- ✅ TAMBAH INI -->
                        <th class="min-w-100px">Tanggal</th>
                        <th class="min-w-100px">Check In</th>
                        <th class="min-w-100px">Check Out</th>
                        <th class="min-w-100px">Durasi</th>
                        <th class="min-w-100px">Status</th>
                        <th class="min-w-100px">Photo In</th>
                        <th class="min-w-100px">Photo Out</th>
                        <th class="min-w-100px">Status IPC</th> <!-- 🔥 TAMBAH INI -->
                        <th class="min-w-100px">Update Terakhir</th>
                        <th class="text-end min-w-100px">Aksi</th>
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

<!--begin::Modal Photo-->
<div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-body text-center p-0">
                <img id="modalPhoto" src="" class="img-fluid" alt="Photo">
            </div>
        </div>
    </div>
</div>
<!--end::Modal Photo-->

<!--begin::Modal Edit Attendance-->
<div class="modal fade" id="editAttendanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Edit Absensi</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="editAttendanceForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body mx-5 mx-xl-15 my-7">
                    <input type="hidden" id="edit_attendance_id" name="id">
                    
                    <!--begin::Input group-->
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">User</label>
                        <input type="text" id="edit_user_name" class="form-control form-control-solid" disabled>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Row-->
                    <div class="row g-9 mb-7">
                        <!--begin::Col-->
                        <div class="col-md-6 fv-row">
                            <label class="required fs-6 fw-semibold mb-2">Check-In</label>
                            <input type="datetime-local" id="edit_time_in" name="time_in" 
                                class="form-control form-control-solid">
                            <div class="fv-plugins-message-container invalid-feedback" id="time_in_feedback"></div>
                        </div>
                        <!--end::Col-->
                        
                        <!--begin::Col-->
                        <div class="col-md-6 fv-row">
                            <label class="fs-6 fw-semibold mb-2">Check-Out</label>
                            <input type="datetime-local" id="edit_time_out" name="time_out" 
                                class="form-control form-control-solid">
                            <div class="fv-plugins-message-container invalid-feedback" id="time_out_feedback"></div>
                        </div>
                        <!--end::Col-->
                    </div>
                    <!--end::Row-->

                    <!--begin::Row-->
                    <div class="row g-9 mb-7">
                        <!--begin::Col-->
                        <div class="col-md-6 fv-row">
                            <label class="fs-6 fw-semibold mb-2">Foto Check-In</label>
                            <div class="text-center mb-3">
                                <div class="image-input image-input-outline" data-kt-image-input="true">
                                    <img id="edit_photo_in_preview" src="" 
                                        class="img-fluid img-thumbnail" 
                                        style="max-height: 200px; cursor: pointer;" alt="Preview">
                                </div>
                            </div>
                            <input type="file" id="edit_photo_in" name="photo_in" 
                                class="form-control form-control-solid" accept="image/jpeg,image/png,image/jpg">
                            <div class="form-text">Format: JPG, JPEG, PNG. Maksimal 2MB</div>
                            <div class="fv-plugins-message-container invalid-feedback" id="photo_in_feedback"></div>
                        </div>
                        <!--end::Col-->
                        
                        <!--begin::Col-->
                        <div class="col-md-6 fv-row">
                            <label class="fs-6 fw-semibold mb-2">Foto Check-Out</label>
                            <div class="text-center mb-3">
                                <div class="image-input image-input-outline" data-kt-image-input="true">
                                    <img id="edit_photo_out_preview" src="" 
                                        class="img-fluid img-thumbnail" 
                                        style="max-height: 200px; cursor: pointer;" alt="Preview">
                                </div>
                            </div>
                            <input type="file" id="edit_photo_out" name="photo_out" 
                                class="form-control form-control-solid" accept="image/jpeg,image/png,image/jpg">
                            <div class="form-text">Format: JPG, JPEG, PNG. Maksimal 2MB</div>
                            <div class="fv-plugins-message-container invalid-feedback" id="photo_out_feedback"></div>
                        </div>
                        <!--end::Col-->

                        <!--begin::Input group - Status Izin Pulcep-->
                        <div class="fv-row mb-7">
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" id="edit_status_izin_pulcep" name="status_izin_pulcep" value="1"/>
                                <label class="form-check-label fw-semibold" for="edit_status_izin_pulcep">
                                    Status Izin Pulang Cepat (IPC)
                                </label>
                            </div>
                            <div class="form-text">Centang jika karyawan mendapat izin pulang lebih cepat</div>
                        </div>
                        <!--end::Input group-->
                    </div>
                    <!--end::Row-->
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="submitEditBtn" class="btn btn-primary">
                        <span class="indicator-label">Simpan Perubahan</span>
                        <span class="indicator-progress">
                            Please wait... <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--end::Modal Edit Attendance-->
@endsection

@push('scripts')
<!-- DataTables Scroller JS -->
<script src="https://cdn.datatables.net/scroller/2.3.0/js/dataTables.scroller.min.js"></script>

<script>
    let table;
    let isScrollMode = false;

    function showPhoto(url) {
        document.getElementById('modalPhoto').src = url;
    }

    function editAttendance(id) {
        $.ajax({
            url: "{{ url('manage-attendanceadmin') }}/" + id + "/edit",
            type: "GET",
            dataType: "json",
            success: function(response) {
                if (response.success) {
                    const data = response.data;
                    $('#edit_attendance_id').val(data.id);
                    $('#edit_user_name').val(data.user_name);
                    $('#edit_time_in').val(data.time_in);
                    $('#edit_time_out').val(data.time_out);
                    
                    // 🔥 TAMBAH - Set checkbox status_izin_pulcep
                    $('#edit_status_izin_pulcep').prop('checked', data.status_izin_pulcep == 1);
                    
                    $('#edit_photo_in_preview').attr('src', data.photo_in_url || 'https://via.placeholder.com/150?text=No+Photo');
                    $('#edit_photo_out_preview').attr('src', data.photo_out_url || 'https://via.placeholder.com/150?text=No+Photo');

                    $('#editAttendanceModal').modal('show');
                } else {
                    Swal.fire('Gagal!', 'Tidak dapat memuat data absensi.', 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Error!', 'Terjadi kesalahan saat memuat data.', 'error');
            }
        });
    }
    function deleteAttendance(id) {
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal',
            buttonsStyling: false,
            customClass: {
                confirmButton: "btn btn-danger",
                cancelButton: "btn btn-active-light"
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('manage-attendanceadmin') }}/" + id,
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                text: response.message,
                                icon: 'success',
                                buttonsStyling: false,
                                confirmButtonText: "Ok",
                                customClass: {
                                    confirmButton: "btn btn-primary"
                                }
                            });
                            table.ajax.reload();
                        } else {
                            Swal.fire('Gagal!', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error!', 'Terjadi kesalahan saat menghapus data.', 'error');
                    }
                });
            }
        });
    }

    function initializeTable(useScroller) {
        if (table) {
            table.destroy();
            $('#attendanceTable').empty();
        }

        let config = {
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('attendanceadmin.data') }}",
                data: function(d) {
                    d.atasan_id = $('#hiddenAtasanId').val() || $('#filterAtasan').val();
                     d.karyawan_id = $('#hiddenKaryawanId').val(); // 🔥 TAMBAH INI
                    d.start_date = $('#hiddenStartDate').val() || $('#filterStartDate').val(); // 🔥 UPDATE
                    d.end_date = $('#hiddenEndDate').val() || $('#filterEndDate').val(); // 🔥 UPDATE
                    d.status = $('#filterStatus').val();
                    d.late_only = $('#hiddenLateOnly').val(); // 🔥 TAMBAH INI
                     d.izin_pulcep = $('#hiddenIzinPulcep').val(); // 🔥 TAMBAH INI
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'user_name', name: 'user.name' },
                { data: 'schedule_info', name: 'schedule_info', orderable: false, searchable: false }, // ✅ TAMBAH
                { data: 'late_status', name: 'late_status', orderable: false, searchable: false },     // ✅ TAMBAH
                 { data: 'note_late', name: 'note_late', orderable: false, searchable: false }, // ✅ TAMBAH INI
                { data: 'date', name: 'time_in' },
                { data: 'time_in_formatted', name: 'time_in' },
                { data: 'time_out_formatted', name: 'time_out' },
                { data: 'duration', name: 'duration', orderable: false, searchable: false },
                { data: 'status', name: 'status', orderable: false, searchable: false },
                { data: 'photo_in', name: 'photo_in', orderable: false, searchable: false },
                { data: 'photo_out', name: 'photo_out', orderable: false, searchable: false },
                  { data: 'status_izin_pulcep', name: 'status_izin_pulcep', orderable: false, searchable: false }, // 🔥 TAMBAH
                { data: 'updated_by', name: 'updated_by', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' }
            ],
            order: [[6, 'desc']],
            language: {
                emptyTable: "Tidak ada data yang tersedia",
                processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Loading...',
                paginate: {
                    previous: '<i class="previous"></i>',
                    next: '<i class="next"></i>'
                }
            }
        };

        if (useScroller) {
            // Mode Virtual Scrolling untuk "All"
            config.scrollY = '500px';
            config.scrollCollapse = true;
            config.scroller = {
                loadingIndicator: true,
                displayBuffer: 10
            };
            config.deferRender = true;
            config.paging = true;
            config.pageLength = 50; // Load 50 records at a time
            config.lengthChange = false;
            config.dom = 'rtip';
            config.info = false;
            
            isScrollMode = true;
        } else {
            // Mode Pagination biasa
            config.paging = true;
            config.pageLength = parseInt($('#entriesSelect').val()) || 10;
            config.lengthChange = false;
            config.dom = 'rtip';
            
            isScrollMode = false;
        }

        table = $('#attendanceTable').DataTable(config);

        // Search event
        $('[data-kt-attendance-table-filter="search"]').off('keyup').on('keyup', function(e) {
            table.search(e.target.value).draw();
        });

        // Filter event
        $('[data-kt-attendance-table-filter="filter"]').off('click').on('click', function() {
            table.ajax.reload();
        });

        // Reset filter event
        $('[data-kt-attendance-table-filter="reset"]').off('click').on('click', function() {
            $('#filterAtasan').val('').trigger('change');
            $('#filterStartDate').val('');
            $('#filterEndDate').val('');
            $('#filterStatus').val('').trigger('change');
            table.ajax.reload();
        });
    }

    $(function() {
        @if(isset($selectedAtasanId) && $selectedAtasanId)
            $('#filterAtasan').val('{{ $selectedAtasanId }}');
        @endif
         
        // 🔥 TAMBAH INI untuk auto-fill tanggal
        @if(isset($startDate) && $startDate)
            $('#filterStartDate').val('{{ $startDate }}');
        @endif
        
        @if(isset($endDate) && $endDate)
            $('#filterEndDate').val('{{ $endDate }}');
        @endif
        // Initialize table dengan mode pagination
        initializeTable(false);

        // Handle entries select change
        $('#entriesSelect').on('change', function() {
            const value = $(this).val();
            
            if (value === 'all') {
                // Switch ke mode virtual scrolling
                Swal.fire({
                    title: 'Mengaktifkan Virtual Scrolling',
                    text: 'Loading data...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                setTimeout(() => {
                    initializeTable(true);
                    Swal.close();
                    Swal.fire({
                        icon: 'success',
                        title: 'Virtual Scrolling Aktif!',
                        text: 'Scroll ke bawah untuk memuat data berikutnya',
                        timer: 2000,
                        showConfirmButton: false,
                        buttonsStyling: false
                    });
                }, 500);
            } else {
                // Switch ke mode pagination biasa
                if (isScrollMode) {
                    initializeTable(false);
                }
                table.page.len(parseInt(value)).draw();
            }
        });

        $('#btnExportExcel').on('click', function() {
            const startDate = $('#filterStartDate').val();
            const endDate = $('#filterEndDate').val();

            if (!startDate || !endDate) {
                Swal.fire({
                    text: "Silakan pilih tanggal mulai dan tanggal selesai terlebih dahulu untuk export data!",
                    icon: "warning",
                    buttonsStyling: false,
                    confirmButtonText: "Ok, saya mengerti!",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
                return;
            }

            if (new Date(startDate) > new Date(endDate)) {
                Swal.fire({
                    text: "Tanggal mulai tidak boleh lebih besar dari tanggal selesai!",
                    icon: "error",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
                return;
            }

            // Show loading
            Swal.fire({
                title: 'Memproses Export',
                text: 'Mohon tunggu, sedang mengunduh data...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Create form untuk download
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "{{ route('attendanceadmin.export') }}";
            
            // Add CSRF token
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = "{{ csrf_token() }}";
            form.appendChild(csrfInput);
            
            // Add atasan_id
            const atasanInput = document.createElement('input');
            atasanInput.type = 'hidden';
            atasanInput.name = 'atasan_id';
            atasanInput.value = $('#hiddenAtasanId').val() || $('#filterAtasan').val();
            form.appendChild(atasanInput);
            
            // Add start_date
            const startDateInput = document.createElement('input');
            startDateInput.type = 'hidden';
            startDateInput.name = 'start_date';
            startDateInput.value = startDate;
            form.appendChild(startDateInput);
            
            // Add end_date
            const endDateInput = document.createElement('input');
            endDateInput.type = 'hidden';
            endDateInput.name = 'end_date';
            endDateInput.value = endDate;
            form.appendChild(endDateInput);
            
            // Add status
            const statusInput = document.createElement('input');
            statusInput.type = 'hidden';
            statusInput.name = 'status';
            statusInput.value = $('#filterStatus').val();
            form.appendChild(statusInput);
            
            // Submit form
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
            
            // Close loading setelah 2 detik (waktu download dimulai)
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
        });

        // Photo input change handler
        $('#edit_photo_in, #edit_photo_out').on('change', function(e) {
            const file = e.target.files[0];
            const targetPreview = $(this).attr('id') === 'edit_photo_in' ? 
                                  '#edit_photo_in_preview' : '#edit_photo_out_preview';
            
            if (file) {
                if (file.size > 2048000) {
                    Swal.fire({
                        text: 'Ukuran foto maksimal 2MB',
                        icon: 'error',
                        buttonsStyling: false,
                        confirmButtonText: "Ok",
                        customClass: {
                            confirmButton: "btn btn-primary"
                        }
                    });
                    $(this).val('');
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(event) {
                    $(targetPreview).attr('src', event.target.result);
                }
                reader.readAsDataURL(file);
            }
        });

        // Photo preview click handler
        $('#edit_photo_in_preview, #edit_photo_out_preview').on('click', function() {
            const src = $(this).attr('src');
            if (src && src !== '' && !src.includes('placeholder')) {
                $('#modalPhoto').attr('src', src);
                $('#photoModal').modal('show');
            }
        });

        // Form submit handler
        $('#editAttendanceForm').on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const id = $('#edit_attendance_id').val();
            const submitBtn = $('#submitEditBtn');
            
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            
            submitBtn.attr('data-kt-indicator', 'on');
            submitBtn.prop('disabled', true);

            const formData = new FormData(this);
            formData.append('_method', 'PUT');

            $.ajax({
                url: "{{ url('manage-attendanceadmin') }}/" + id,
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            text: response.message,
                            icon: 'success',
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                        $('#editAttendanceModal').modal('hide');
                        table.ajax.reload();
                    } else {
                        Swal.fire({
                            text: response.message,
                            icon: 'error',
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        const errors = xhr.responseJSON.errors;
                        let errorMessages = '';
                        $.each(errors, function(key, value) {
                            $(`#edit_${key}`).addClass('is-invalid');
                            $(`#${key}_feedback`).text(value[0]);
                            errorMessages += value[0] + '<br>';
                        });
                        Swal.fire({
                            html: errorMessages,
                            icon: 'error',
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                    } else {
                        Swal.fire({
                            text: 'Terjadi kesalahan pada server.',
                            icon: 'error',
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                    }
                },
                complete: function() {
                    submitBtn.removeAttr('data-kt-indicator');
                    submitBtn.prop('disabled', false);
                }
            });
        });

        // Modal reset on hide
        $('#editAttendanceModal').on('hidden.bs.modal', function() {
            $('#editAttendanceForm')[0].reset();
            $('#edit_status_izin_pulcep').prop('checked', false); // 🔥 TAMBAH
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            $('#edit_photo_in_preview').attr('src', 'https://via.placeholder.com/150?text=No+Photo');
            $('#edit_photo_out_preview').attr('src', 'https://via.placeholder.com/150?text=No+Photo');
        });

        // Success message from session
        @if (session('success'))
            Swal.fire({
                text: '{{ session('success') }}',
                icon: 'success',
                buttonsStyling: false,
                confirmButtonText: "Ok",
                customClass: {
                    confirmButton: "btn btn-primary"
                }
            });
        @endif
    });

    // Versi dengan indikator "Menyimpan..."
    $(document).on('blur', '.note-late-input', function() {
        const input = $(this);
        const attendanceId = input.data('attendance-id');
        const noteValue = input.val().trim();
        const originalValue = input.attr('data-original-value') || '';
        
        // Cek apakah ada perubahan
        if (noteValue === originalValue) {
            return;
        }
        
        // Disable input dan ubah placeholder
        const originalPlaceholder = input.attr('placeholder');
        input.prop('disabled', true)
            .attr('placeholder', 'Menyimpan...')
            .addClass('opacity-50');
        
        $.ajax({
            url: "{{ url('manage-attendanceadmin') }}/" + attendanceId + "/note-late",
            type: 'PUT',
            data: {
                _token: "{{ csrf_token() }}",
                note_late: noteValue
            },
            success: function(response) {
                if (response.success) {
                    input.attr('data-original-value', noteValue);
                    
                    // Flash green border sebagai indikator sukses
                    input.addClass('border-success');
                    setTimeout(() => {
                        input.removeClass('border-success');
                    }, 1000);
                    
                    // Toast notification
                    Swal.fire({
                        text: 'Catatan tersimpan',
                        icon: 'success',
                        toast: true,
                        position: 'top-end',
                        timer: 2000,
                        showConfirmButton: false,
                        timerProgressBar: true
                    });
                } else {
                    input.val(originalValue);
                    input.addClass('border-danger');
                    setTimeout(() => {
                        input.removeClass('border-danger');
                    }, 1000);
                }
            },
            error: function(xhr) {
                input.val(originalValue);
                input.addClass('border-danger');
                setTimeout(() => {
                    input.removeClass('border-danger');
                }, 1000);
            },
            complete: function() {
                input.prop('disabled', false)
                    .attr('placeholder', originalPlaceholder)
                    .removeClass('opacity-50');
            }
        });
    });

    // Set original value saat table load/draw
    $(document).on('draw.dt', '#attendanceTable', function() {
        $('.note-late-input').each(function() {
            $(this).attr('data-original-value', $(this).val());
        });
    });
</script>
@endpush
@extends('layouts.master')

@section('title', 'Manage Task List')

@section('content')
<!--begin::Toolbar-->
<div class="toolbar" id="kt_toolbar">
    <div class="container-fluid d-flex flex-stack">
        <div class="page-title d-flex align-items-center flex-wrap me-3 mb-5 mb-lg-0">
            <h1 class="d-flex align-items-center text-dark fw-bolder fs-3 my-1">Manage Task List
                <span class="h-20px border-gray-200 border-start ms-3 mx-2"></span>
            </h1>
        </div>
    </div>
</div>
<!--end::Toolbar-->

<!--begin::Post-->
<div class="post " id="kt_post">
    <div class="">
         {{-- Card untuk Pending Approval (Khusus Atasan) --}}
        {{-- Card untuk Pending Approval (Khusus Atasan) --}}
        @if(!$isAdmin && $hasBawahan)
        <div class="card mb-5">
            <div class="card-header border-0 pt-6">
                <div class="card-title">
                    <h3 class="fw-bolder text-warning">
                        <i class="bi bi-clock-history"></i> Task List
                    </h3>
                </div>
                {{-- TAMBAHKAN TOOLBAR INI --}}
                <div class="card-toolbar">
                    <button type="button" class="btn btn-light-success" id="btn_export_pending_approval">
                        <i class="bi bi-file-earmark-excel"></i>
                        Export Task
                    </button>
                </div>
            </div>
            
            {{-- Statistics Cards --}}
            <div class="card-body pt-0 pb-3">
                <div class="row g-3 mb-5">
                    {{-- Pending Card --}}
                    <div class="col-md-6">
                        <div class="card card-flush status-filter-card active" data-status="pending" style="cursor: pointer; border: 2px solid #FFC700;">
                            <div class="card-body p-5">
                                <div class="d-flex align-items-center">
                                    <div class="symbol symbol-50px me-5">
                                        <span class="symbol-label bg-light-warning">
                                            <i class="bi bi-clock-history fs-2x text-warning"></i>
                                        </span>
                                    </div>
                                    <div class="flex-grow-1">
                                        <span class="text-gray-400 fw-bold d-block fs-7">Pending Approval</span>
                                        <span class="text-gray-800 fw-bolder d-block fs-2x">{{ $pendingCount }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Approved Card --}}
                    <div class="col-md-6">
                        <div class="card card-flush status-filter-card" data-status="approved" style="cursor: pointer; border: 2px solid transparent;">
                            <div class="card-body p-5">
                                <div class="d-flex align-items-center">
                                    <div class="symbol symbol-50px me-5">
                                        <span class="symbol-label bg-light-success">
                                            <i class="bi bi-check-circle fs-2x text-success"></i>
                                        </span>
                                    </div>
                                    <div class="flex-grow-1">
                                        <span class="text-gray-400 fw-bold d-block fs-7">Approved</span>
                                        <span class="text-gray-800 fw-bolder d-block fs-2x">{{ $approvedCount }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                {{-- Table --}}
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_pending_approval_table">
                    <thead>
                        <tr class="text-start text-gray-400 fw-bolder fs-7 text-uppercase gs-0">
                            <th class="min-w-50px">No</th>
                            <th class="min-w-150px">Karyawan</th>
                            <th class="min-w-150px">CC Karyawan</th>
                            <th class="min-w-125px">Tanggal Pengajuan</th>
                            <th class="min-w-200px">Company</th>
                            <th class="min-w-200px">Task Pending</th>
                            <th class="min-w-100px">Status</th>
                            <th class="min-w-100px">Approved At</th>
                            <th class="text-end min-w-100px">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="fw-bold text-gray-600">
                    </tbody>
                </table>
            </div>
        </div>
        @endif
        <!--begin::Card-->
        <div class="card">
            <!--begin::Card header-->
            <div class="card-header border-0 pt-6">
                <div class="card-title">
                    <div class="d-flex align-items-center position-relative my-1">
                        <span class="svg-icon svg-icon-1 position-absolute ms-6">
                            <i class="bi bi-search fs-3"></i>
                        </span>
                        <input type="text" id="kt_datatable_search" class="form-control form-control-solid w-250px ps-15" placeholder="Search task...">
                    </div>
                </div>
                <div class="card-toolbar">
                    <div class="d-flex justify-content-end gap-2" data-kt-customer-table-toolbar="base">
                        {{-- TAMBAHKAN BUTTON EXPORT INI --}}
                        <button type="button" class="btn btn-light-success" id="btn_export_my_tasks">
                            <i class="bi bi-file-earmark-excel"></i>
                            Export My Tasks
                        </button>
                        
                        <button type="button" class="btn btn-primary" id="btn_add_task">
                            <span class="svg-icon svg-icon-2">
                                <i class="bi bi-plus-lg"></i>
                            </span>
                            Add Task
                        </button>
                    </div>
                </div>
            </div>
            <!--end::Card header-->

            <!--begin::Card body-->
            <div class="card-body pt-0">
                <!--begin::Table-->
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_tasklist_table">
                    <thead>
                        <tr class="text-start text-gray-400 fw-bolder fs-7 text-uppercase gs-0">
                            <th class="min-w-50px">No</th>
                            <th class="min-w-150px">Karyawan</th>
                            <th class="min-w-150px">Atasan</th>
                            <th class="min-w-150px">CC Karyawan</th>
                            <th class="min-w-125px">Tanggal Pengajuan</th>
                            <th class="min-w-200px">Company</th>
                            <th class="min-w-200px">Task Pending</th>
                            <th class="min-w-100px">Status</th>
                            <th class="min-w-100px">Approved At</th>
                            <th class="">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="fw-bold text-gray-600">
                    </tbody>
                </table>
                <!--end::Table-->
            </div>
            <!--end::Card body-->
        </div>
        <!--end::Card-->

       
    </div>
</div>
<!--end::Post-->

<!--begin::Modal - Add/Edit Task-->
<div class="modal fade" id="kt_modal_task" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <form id="kt_modal_task_form">
                @csrf
                <input type="hidden" id="task_id" name="task_id">
                <input type="hidden" id="form_method" name="_method" value="POST">
                
                <!--begin::Modal header-->
                <div class="modal-header" id="kt_modal_task_header">
                    <h2 class="fw-bolder" id="modal_title">Add Task</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <span class="svg-icon svg-icon-1">
                            <i class="bi bi-x-lg"></i>
                        </span>
                    </div>
                </div>
                <!--end::Modal header-->

                <!--begin::Modal body-->
                <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                    @if($isAdmin)
                    <!--begin::Input group - Karyawan (Admin Only)-->
                    <div class="fv-row mb-7">
                        <label class="required fw-bold fs-6 mb-2">Karyawan</label>
                        <select name="karyawan_id" id="karyawan_id" class="form-select form-select-solid" data-control="select2" data-placeholder="Pilih Karyawan" data-dropdown-parent="#kt_modal_task">
                            <option value="">Pilih Karyawan</option>
                            @foreach($karyawans as $karyawan)
                                <option value="{{ $karyawan->id }}">{{ $karyawan->nama_lengkap }} ({{ $karyawan->nik }})</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" id="error_karyawan_id"></div>
                    </div>
                    <!--end::Input group-->
                    @else
                    <input type="hidden" name="karyawan_id" id="karyawan_id" value="{{ auth()->user()->karyawan_id }}">
                    @endif

                    <!--begin::Input group - Tanggal Pengajuan-->
                    <div class="fv-row mb-7">
                        <label class="required fw-bold fs-6 mb-2">Tanggal Pengajuan</label>
                        <input type="date" name="date_pengajuan" id="date_pengajuan" class="form-control form-control-solid" placeholder="Pilih Tanggal">
                        <div class="invalid-feedback" id="error_date_pengajuan"></div>
                    </div>
                    <!--end::Input group-->

                    <div class="fv-row mb-7">
                        <label class="fw-bold fs-6 mb-2">Company</label>
                        <select name="company" id="company" class="form-select form-select-solid" data-control="select2" data-placeholder="Pilih Company" data-dropdown-parent="#kt_modal_task" data-allow-clear="true">
                            <option value="">Pilih Company (Optional)</option>
                            @foreach($companies as $comp)
                                <option value="{{ $comp }}">{{ $comp }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" id="error_company"></div>
                    </div>

                    <!--begin::Input group - Task Pending-->
                    <div class="fv-row mb-7">
                        <label class="required fw-bold fs-6 mb-2">Task Pending</label>
                        <textarea name="task_list_pending" id="task_list_pending" rows="4" class="form-control form-control-solid" placeholder="Masukkan detail task"></textarea>
                        <div class="invalid-feedback" id="error_task_list_pending"></div>
                    </div>
                    <!--end::Input group-->

                    <!--begin::Input group - CC Karyawan-->
                    <div class="fv-row mb-7">
                        <label class="fw-bold fs-6 mb-2">CC Karyawan</label>
                        <select name="cc_karyawan_id" id="cc_karyawan_id" class="form-select form-select-solid" data-control="select2" data-placeholder="Pilih CC Karyawan" data-dropdown-parent="#kt_modal_task" data-allow-clear="true">
                            <option value="">Pilih CC Karyawan (Optional)</option>
                            @foreach($karyawans as $karyawan)
                                <option value="{{ $karyawan->id }}">{{ $karyawan->nama_lengkap }} ({{ $karyawan->nik }})</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" id="error_cc_karyawan_id"></div>
                    </div>
                    <!--end::Input group-->

                    @if($isAdmin)
                    <!--begin::Input group - Status (Admin Only)-->
                    <div class="fv-row mb-7">
                        <label class="required fw-bold fs-6 mb-2">Status</label>
                        <select name="status" id="status" class="form-select form-select-solid">
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                        </select>
                        <div class="invalid-feedback" id="error_status"></div>
                    </div>
                    <!--end::Input group-->
                    @endif
                </div>
                <!--end::Modal body-->

                <!--begin::Modal footer-->
                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="kt_modal_task_submit" class="btn btn-primary">
                        <span class="indicator-label">Submit</span>
                        <span class="indicator-progress">Please wait...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
                <!--end::Modal footer-->
            </form>
        </div>
    </div>
</div>
<!--end::Modal-->


{{-- Modal Export My Tasks --}}
<div class="modal fade" id="kt_modal_export_my_tasks" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-500px">
        <div class="modal-content">
            <form id="kt_form_export_my_tasks" method="POST" action="{{ route('tasklist.export.my-tasks') }}">
                @csrf
                
                <div class="modal-header">
                    <h2 class="fw-bolder">Export My Tasks</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i>
                    </div>
                </div>

                <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                    <div class="notice d-flex bg-light-primary rounded border-primary border border-dashed mb-7 p-6">
                        <i class="bi bi-info-circle fs-2tx text-primary me-4"></i>
                        <div class="d-flex flex-stack flex-grow-1">
                            <div class="fw-bold">
                                <div class="fs-6 text-gray-700">Pilih range tanggal <strong>Approved At</strong> untuk export data task list Anda ke Excel</div>
                            </div>
                        </div>
                    </div>

                    <div class="fv-row mb-7">
                        <label class="required fw-bold fs-6 mb-2">Start Date (Approved At)</label>
                        <input type="date" name="start_date" id="export_my_tasks_start_date" class="form-control form-control-solid" required>
                        <div class="invalid-feedback" id="error_my_tasks_start_date"></div>
                    </div>

                    <div class="fv-row mb-7">
                        <label class="required fw-bold fs-6 mb-2">End Date (Approved At)</label>
                        <input type="date" name="end_date" id="export_my_tasks_end_date" class="form-control form-control-solid" required>
                        <div class="invalid-feedback" id="error_my_tasks_end_date"></div>
                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="kt_btn_export_my_tasks_submit" class="btn btn-success">
                        <span class="indicator-label">
                            <i class="bi bi-download"></i> Export to Excel
                        </span>
                        <span class="indicator-progress">Please wait...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Export Pending Approval --}}
<div class="modal fade" id="kt_modal_export_pending_approval" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-500px">
        <div class="modal-content">
            <form id="kt_form_export_pending_approval" method="POST" action="{{ route('tasklist.export.pending-approval') }}">
                @csrf
                
                <div class="modal-header">
                    <h2 class="fw-bolder">Export Pending Approval</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i>
                    </div>
                </div>

                <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                    <div class="notice d-flex bg-light-warning rounded border-warning border border-dashed mb-7 p-6">
                        <i class="bi bi-info-circle fs-2tx text-warning me-4"></i>
                        <div class="d-flex flex-stack flex-grow-1">
                            <div class="fw-bold">
                                <div class="fs-6 text-gray-700">Pilih range tanggal <strong>Approved At</strong> untuk export data pending approval ke Excel</div>
                            </div>
                        </div>
                    </div>

                    <div class="fv-row mb-7">
                        <label class="required fw-bold fs-6 mb-2">Start Date (Approved At)</label>
                        <input type="date" name="start_date" id="export_pending_start_date" class="form-control form-control-solid" required>
                        <div class="invalid-feedback" id="error_pending_start_date"></div>
                    </div>

                    <div class="fv-row mb-7">
                        <label class="required fw-bold fs-6 mb-2">End Date (Approved At)</label>
                        <input type="date" name="end_date" id="export_pending_end_date" class="form-control form-control-solid" required>
                        <div class="invalid-feedback" id="error_pending_end_date"></div>
                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="kt_btn_export_pending_submit" class="btn btn-success">
                        <span class="indicator-label">
                            <i class="bi bi-download"></i> Export to Excel
                        </span>
                        <span class="indicator-progress">Please wait...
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
<script>
"use strict";

// DataTable variables
var table;
var pendingApprovalTable;
var isAdmin = {{ $isAdmin ? 'true' : 'false' }};
var hasBawahan = {{ isset($hasBawahan) && $hasBawahan ? 'true' : 'false' }};
var currentStatus = 'pending'; // Default filter

// Initialize
KTUtil.onDOMContentLoaded(function () {
    initDatatable();
    
    // Init pending approval table jika bukan admin dan punya bawahan
    if (!isAdmin && hasBawahan) {
        initPendingApprovalTable();
        handleStatusFilter();
        handleExportPendingApproval();
        handleExportPendingSubmit();
    }
    
    handleSearchDatatable();
    handleAddTask();
    handleFormSubmit();
    handleApproveTask();
    handleForwardTask();
    handleDeleteTask();
    handleExportMyTasks();
    handleExportMyTasksSubmit();
});

// Init datatable
var initDatatable = function () {
    table = $('#kt_tasklist_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('tasklist.data') }}",
            type: 'GET'
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'karyawan_name', name: 'karyawan.nama_lengkap' },
            { data: 'atasan_name', name: 'atasan.nama_lengkap' },
            { data: 'cc_karyawan_name', name: 'ccKaryawan.nama_lengkap' },
            { data: 'date_pengajuan', name: 'date_pengajuan' },
            { data: 'company', name: 'company' },
            { data: 'task_list_pending', name: 'task_list_pending' },
            { data: 'status_badge', name: 'status', orderable: false },
            { data: 'approved_at', name: 'approved_at' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' }
        ],
        order: [],
        columnDefs: [
            { targets: 0, width: '50px' },
            { targets: -1, width: '100px' }
        ]
    });
};

// Init pending approval table
var initPendingApprovalTable = function () {
    pendingApprovalTable = $('#kt_pending_approval_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('tasklistpendingapproval.data') }}",
            type: 'GET',
            data: function(d) {
                d.status = currentStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'karyawan_name', name: 'karyawan.nama_lengkap' },
            { data: 'cc_karyawan_name', name: 'ccKaryawan.nama_lengkap' },
            { data: 'date_pengajuan', name: 'date_pengajuan' },
            { data: 'company', name: 'company' },
            { data: 'task_list_pending', name: 'task_list_pending' },
            { data: 'status_badge', name: 'status', orderable: false },
            { data: 'approved_at', name: 'approved_at' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' }
        ],
        order: [[3, 'desc']],
        columnDefs: [
            { targets: 0, width: '50px' },
            { targets: -1, width: '100px' }
        ]
    });
};

// Handle Status Filter
var handleStatusFilter = function() {
    $('.status-filter-card').on('click', function() {
        const status = $(this).data('status');
        currentStatus = status;
        
        $('.status-filter-card').removeClass('active').css('border-color', 'transparent');
        $(this).addClass('active');
        
        if (status === 'pending') {
            $(this).css('border-color', '#FFC700');
        } else if (status === 'approved') {
            $(this).css('border-color', '#50CD89');
        }
        
        pendingApprovalTable.ajax.reload();
    });
};

// Search Datatable
var handleSearchDatatable = function () {
    const filterSearch = document.querySelector('#kt_datatable_search');
    filterSearch.addEventListener('keyup', function (e) {
        table.search(e.target.value).draw();
    });
};

// Handle Add Task Button
var handleAddTask = function () {
    const addButton = document.querySelector('#btn_add_task');
    addButton.addEventListener('click', function () {
        resetForm();
        document.querySelector('#modal_title').textContent = 'Add Task';
        document.querySelector('#form_method').value = 'POST';
        document.querySelector('#task_id').value = '';
        document.querySelector('#date_pengajuan').value = new Date().toISOString().split('T')[0];
        
        var modal = new bootstrap.Modal(document.querySelector('#kt_modal_task'));
        modal.show();
    });
};

// Handle Edit Task
$(document).on('click', 'a[href*="/manage-tasklist/"][href$="/edit"]', function(e) {
    e.preventDefault();
    const url = $(this).attr('href');
    
    Swal.fire({
        text: 'Loading...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: url,
        type: 'GET',
        success: function(response) {
            Swal.close();
            
            if (response.success) {
                document.querySelector('#modal_title').textContent = 'Edit Task';
                document.querySelector('#form_method').value = 'PUT';
                document.querySelector('#task_id').value = response.data.id;
                
                if (isAdmin) {
                    $('#karyawan_id').val(response.data.karyawan_id).trigger('change');
                    $('#status').val(response.data.status);
                }
                
                document.querySelector('#date_pengajuan').value = response.data.date_pengajuan;
                document.querySelector('#task_list_pending').value = response.data.task_list_pending;
                $('#cc_karyawan_id').val(response.data.cc_karyawan_id).trigger('change');
                $('#company').val(response.data.company).trigger('change');
                
                var modal = new bootstrap.Modal(document.querySelector('#kt_modal_task'));
                modal.show();
            } else {
                Swal.fire({
                    text: response.message || "Failed to load task data!",
                    icon: "error",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
            }
        },
        error: function(xhr) {
            Swal.close();
            Swal.fire({
                text: xhr.responseJSON?.message || "Failed to load task data!",
                icon: "error",
                buttonsStyling: false,
                confirmButtonText: "Ok",
                customClass: {
                    confirmButton: "btn btn-primary"
                }
            });
        }
    });
});

// Handle Form Submit
var handleFormSubmit = function () {
    const form = document.querySelector('#kt_modal_task_form');
    const submitButton = document.querySelector('#kt_modal_task_submit');
    
    $(form).on('submit', function(e) {
        e.preventDefault();
        
        submitButton.setAttribute('data-kt-indicator', 'on');
        submitButton.disabled = true;
        
        clearErrors();
        
        const taskId = document.querySelector('#task_id').value;
        const method = document.querySelector('#form_method').value;
        let url = "{{ route('manage-tasklist.store') }}";
        
        if (method === 'PUT') {
            url = "{{ route('manage-tasklist.index') }}/" + taskId;
        }
        
        const formData = new FormData(form);
        
        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                submitButton.removeAttribute('data-kt-indicator');
                submitButton.disabled = false;
                
                var modal = bootstrap.Modal.getInstance(document.querySelector('#kt_modal_task'));
                modal.hide();
                
                Swal.fire({
                    text: response.message || (method === 'PUT' ? "Task updated successfully!" : "Task created successfully!"),
                    icon: "success",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
                
                table.ajax.reload();
            },
            error: function(xhr) {
                submitButton.removeAttribute('data-kt-indicator');
                submitButton.disabled = false;
                
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    displayErrors(errors);
                } else {
                    Swal.fire({
                        text: xhr.responseJSON?.message || "An error occurred!",
                        icon: "error",
                        buttonsStyling: false,
                        confirmButtonText: "Ok",
                        customClass: {
                            confirmButton: "btn btn-primary"
                        }
                    });
                }
            }
        });
    });
};
// Handle Approve Task
var handleApproveTask = function () {
    $(document).on('click', '.approve-btn', function(e) {
        e.preventDefault();
        const taskId = $(this).data('id');
        
        Swal.fire({
            text: "Are you sure you want to approve this task?",
            icon: "warning",
            showCancelButton: true,
            buttonsStyling: false,
            confirmButtonText: "Yes, approve it!",
            cancelButtonText: "No, cancel",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-active-light"
            }
        }).then(function (result) {
            if (result.value) {
                $.ajax({
                    url: "{{ route('tasklist.approve', ':id') }}".replace(':id', taskId),
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        Swal.fire({
                            text: response.message,
                            icon: "success",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                        
                        table.ajax.reload(null, false);
                        if (typeof pendingApprovalTable !== 'undefined') {
                            pendingApprovalTable.ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            text: xhr.responseJSON?.message || "Failed to approve task!",
                            icon: "error",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                    }
                });
            }
        });
    });
};

// Handle Forward Task
var handleForwardTask = function () {
    $(document).on('click', '.forward-btn', function(e) {
        e.preventDefault();
        const taskId = $(this).data('id');
        
        Swal.fire({
            title: "Forward Task",
            text: "Task ini akan dikirim ke atasan Anda. Lanjutkan?",
            icon: "question",
            showCancelButton: true,
            buttonsStyling: false,
            confirmButtonText: "Yes, forward it!",
            cancelButtonText: "No, cancel",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-active-light"
            }
        }).then(function (result) {
            if (result.value) {
                $.ajax({
                    url: "{{ route('tasklist.forward', ':id') }}".replace(':id', taskId),
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        Swal.fire({
                            text: response.message,
                            icon: "success",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                        
                        table.ajax.reload();
                        if (typeof pendingApprovalTable !== 'undefined') {
                            pendingApprovalTable.ajax.reload();
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            text: xhr.responseJSON?.message || "Failed to forward task!",
                            icon: "error",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                    }
                });
            }
        });
    });
};

// Handle Delete Task
var handleDeleteTask = function () {
    $(document).on('click', '.delete-btn', function(e) {
        e.preventDefault();
        const taskId = $(this).data('id');
        
        Swal.fire({
            text: "Are you sure you want to delete this task?",
            icon: "warning",
            showCancelButton: true,
            buttonsStyling: false,
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "No, cancel",
            customClass: {
                confirmButton: "btn btn-danger",
                cancelButton: "btn btn-active-light"
            }
        }).then(function (result) {
            if (result.value) {
                $.ajax({
                    url: "{{ route('manage-tasklist.destroy', ':id') }}".replace(':id', taskId),
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        Swal.fire({
                            text: response.message || "Task deleted successfully!",
                            icon: "success",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                        table.ajax.reload();
                    },
                    error: function(xhr) {
                        Swal.fire({
                            text: xhr.responseJSON?.message || "Failed to delete task!",
                            icon: "error",
                            buttonsStyling: false,
                            confirmButtonText: "Ok",
                            customClass: {
                                confirmButton: "btn btn-primary"
                            }
                        });
                    }
                });
            }
        });
    });
};

// Handle Export My Tasks Button
var handleExportMyTasks = function() {
    const exportButton = document.querySelector('#btn_export_my_tasks');
    if (exportButton) {
        exportButton.addEventListener('click', function() {
            const endDate = new Date();
            const startDate = new Date();
            startDate.setDate(startDate.getDate() - 30);
            
            document.querySelector('#export_my_tasks_start_date').value = startDate.toISOString().split('T')[0];
            document.querySelector('#export_my_tasks_end_date').value = endDate.toISOString().split('T')[0];
            
            var modal = new bootstrap.Modal(document.querySelector('#kt_modal_export_my_tasks'));
            modal.show();
        });
    }
};

// Handle Export Pending Approval Button
var handleExportPendingApproval = function() {
    const exportButton = document.querySelector('#btn_export_pending_approval');
    if (exportButton) {
        exportButton.addEventListener('click', function() {
            const endDate = new Date();
            const startDate = new Date();
            startDate.setDate(startDate.getDate() - 30);
            
            document.querySelector('#export_pending_start_date').value = startDate.toISOString().split('T')[0];
            document.querySelector('#export_pending_end_date').value = endDate.toISOString().split('T')[0];
            
            var modal = new bootstrap.Modal(document.querySelector('#kt_modal_export_pending_approval'));
            modal.show();
        });
    }
};

// Handle Export My Tasks Form Submit
var handleExportMyTasksSubmit = function() {
    const form = document.querySelector('#kt_form_export_my_tasks');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitButton = document.querySelector('#kt_btn_export_my_tasks_submit');
            const startDate = document.querySelector('#export_my_tasks_start_date').value;
            const endDate = document.querySelector('#export_my_tasks_end_date').value;
            
            if (!startDate || !endDate) {
                Swal.fire({
                    text: "Please select both start and end date!",
                    icon: "warning",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
                return;
            }
            
            if (new Date(startDate) > new Date(endDate)) {
                Swal.fire({
                    text: "End date must be greater than or equal to start date!",
                    icon: "warning",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
                return;
            }
            
            submitButton.setAttribute('data-kt-indicator', 'on');
            submitButton.disabled = true;
            
            form.submit();
            
            setTimeout(function() {
                submitButton.removeAttribute('data-kt-indicator');
                submitButton.disabled = false;
                
                var modal = bootstrap.Modal.getInstance(document.querySelector('#kt_modal_export_my_tasks'));
                modal.hide();
                
                Swal.fire({
                    text: "Export process started! File will be downloaded shortly.",
                    icon: "success",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
            }, 1000);
        });
    }
};

// Handle Export Pending Approval Form Submit
var handleExportPendingSubmit = function() {
    const form = document.querySelector('#kt_form_export_pending_approval');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitButton = document.querySelector('#kt_btn_export_pending_submit');
            const startDate = document.querySelector('#export_pending_start_date').value;
            const endDate = document.querySelector('#export_pending_end_date').value;
            
            if (!startDate || !endDate) {
                Swal.fire({
                    text: "Please select both start and end date!",
                    icon: "warning",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
                return;
            }
            
            if (new Date(startDate) > new Date(endDate)) {
                Swal.fire({
                    text: "End date must be greater than or equal to start date!",
                    icon: "warning",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
                return;
            }
            
            submitButton.setAttribute('data-kt-indicator', 'on');
            submitButton.disabled = true;
            
            form.submit();
            
            setTimeout(function() {
                submitButton.removeAttribute('data-kt-indicator');
                submitButton.disabled = false;
                
                var modal = bootstrap.Modal.getInstance(document.querySelector('#kt_modal_export_pending_approval'));
                modal.hide();
                
                Swal.fire({
                    text: "Export process started! File will be downloaded shortly.",
                    icon: "success",
                    buttonsStyling: false,
                    confirmButtonText: "Ok",
                    customClass: {
                        confirmButton: "btn btn-primary"
                    }
                });
            }, 1000);
        });
    }
};

// Reset Form
function resetForm() {
    document.querySelector('#kt_modal_task_form').reset();
    $('#karyawan_id').val('').trigger('change');
    $('#cc_karyawan_id').val('').trigger('change');
    $('#company').val('').trigger('change');
    clearErrors();
}

// Display Errors
function displayErrors(errors) {
    for (const [key, value] of Object.entries(errors)) {
        const input = document.querySelector(`[name="${key}"]`);
        const errorDiv = document.querySelector(`#error_${key}`);
        
        if (input && errorDiv) {
            input.classList.add('is-invalid');
            errorDiv.textContent = value[0];
            errorDiv.style.display = 'block';
        }
    }
}

// Clear Errors
function clearErrors() {
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => {
        el.textContent = '';
        el.style.display = 'none';
    });
}
</script>
@endpush
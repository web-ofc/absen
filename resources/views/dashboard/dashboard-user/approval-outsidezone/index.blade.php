@extends('layouts.master')

@section('title', 'Approval Outside Zone')

@section('content')
<!--begin::Toolbar-->
<div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
    <div id="kt_app_toolbar_container" class=" d-flex flex-stack">
        <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
            <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                Approval Outside Zone
            </h1>
            <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                <li class="breadcrumb-item text-muted">
                    <a href="{{ route('dashboard.user') }}" class="text-muted text-hover-primary">Home</a>
                </li>
                <li class="breadcrumb-item">
                    <span class="bullet bg-gray-500 w-5px h-2px"></span>
                </li>
                <li class="breadcrumb-item text-muted">Approval Outside Zone</li>
            </ul>
        </div>
    </div>
</div>
<!--end::Toolbar-->

<!--begin::Content-->
<div id="kt_app_content" class="app-content flex-column-fluid">
    <div id="kt_app_content_container" class="">
        <!--begin::Card-->
        <div class="card">
            <!--begin::Card header-->
            <div class="card-header border-0 pt-6">
                <div class="card-title">
                    <div class="d-flex align-items-center position-relative my-1">
                        <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        <input type="text" id="search-input" class="form-control form-control-solid w-250px ps-13" placeholder="Search employee...">
                    </div>
                </div>
                
                <div class="card-toolbar">
                    <div class="d-flex justify-content-end gap-2" data-kt-customer-table-toolbar="base">
                        <!--begin::Filter-->
                        <button type="button" class="btn btn-light-primary" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                            <i class="ki-duotone ki-filter fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            Filter
                        </button>
                        
                        <!--begin::Menu-->
                        <div class="menu menu-sub menu-sub-dropdown w-300px w-md-325px" data-kt-menu="true">
                            <div class="px-7 py-5">
                                <div class="fs-5 text-gray-900 fw-bold">Filter Options</div>
                            </div>
                            
                            <div class="separator border-gray-200"></div>
                            
                            <div class="px-7 py-5" data-kt-customer-table-filter="form">
                                <!--begin::Input group-->
                                <div class="mb-5">
                                    <label class="form-label fs-6 fw-semibold">Status:</label>
                                    <select class="form-select form-select-solid fw-bold" id="filter-status">
                                        <option value="">All</option>
                                        <option value="pending">Pending</option>
                                        <option value="approved">Approved</option>
                                        <option value="reject">Rejected</option>
                                    </select>
                                </div>
                                <!--end::Input group-->
                                
                                <!--begin::Input group-->
                                <div class="mb-5">
                                    <label class="form-label fs-6 fw-semibold">Start Date:</label>
                                    <input type="date" class="form-control form-control-solid" id="filter-start-date">
                                </div>
                                <!--end::Input group-->
                                
                                <!--begin::Input group-->
                                <div class="mb-5">
                                    <label class="form-label fs-6 fw-semibold">End Date:</label>
                                    <input type="date" class="form-control form-control-solid" id="filter-end-date">
                                </div>
                                <!--end::Input group-->
                                
                                <!--begin::Actions-->
                                <div class="d-flex justify-content-end">
                                    <button type="reset" class="btn btn-light btn-active-light-primary fw-semibold me-2 px-6" id="filter-reset">Reset</button>
                                    <button type="submit" class="btn btn-primary fw-semibold px-6" id="filter-apply">Apply</button>
                                </div>
                                <!--end::Actions-->
                            </div>
                        </div>
                        <!--end::Menu-->
                        <!--end::Filter-->
                    </div>
                </div>
            </div>
            <!--end::Card header-->
            
            <!--begin::Card body-->
            <div class="card-body pt-0">
                <!--begin::Table-->
                <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_outsidezones">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-10px pe-2">
                                <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                                    <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#kt_table_outsidezones .form-check-input" value="1">
                                </div>
                            </th>
                            <th class="min-w-200px">Employee</th>
                            <th class="min-w-150px">Period</th>
                            <th class="min-w-80px">Duration</th>
                            <th class="min-w-200px">Reason</th>
                            <th class="min-w-100px">Status</th>
                            <th class="min-w-150px">Approved By</th>
                            <th class="min-w-150px">Approved At</th>
                            <th class="text-end min-w-100px">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600 fw-semibold"></tbody>
                </table>
                <!--end::Table-->
            </div>
            <!--end::Card body-->
        </div>
        <!--end::Card-->
    </div>
</div>
<!--end::Content-->

<!--begin::Modal Detail-->
<div class="modal fade" id="modal-detail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Outside Zone Detail</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            
            <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                <div id="detail-content"></div>
            </div>
        </div>
    </div>
</div>
<!--end::Modal Detail-->

<!--begin::Modal Approve-->
<div class="modal fade" id="modal-approve" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <form id="form-approve">
                @csrf
                <input type="hidden" id="approve-id" name="id">
                
                <div class="modal-header">
                    <h2 class="fw-bold">Approve/Reject Outside Zone</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
                
                <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                    <div class="mb-5">
                        <label class="required form-label">Action</label>
                        <select class="form-select form-select-solid" name="status" id="approve-status" required>
                            <option value="">Select action...</option>
                            <option value="approved">Approve</option>
                            <option value="reject">Reject</option>
                        </select>
                    </div>
                    
                    <div class="mb-5">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control form-control-solid" name="notes" rows="4" placeholder="Add notes (optional)"></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Submit</span>
                        <span class="indicator-progress">Please wait...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--end::Modal Approve-->
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize DataTable
    let table = $('#kt_table_outsidezones').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('approvaloutsidezones.data') }}",
            data: function(d) {
                d.status = $('#filter-status').val();
                d.start_date = $('#filter-start-date').val();
                d.end_date = $('#filter-end-date').val();
                d.search_value = $('#search-input').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'nama_karyawan', name: 'karyawan.nama_lengkap' },
            { data: 'periode', name: 'start_date' },
            { data: 'durasi', name: 'durasi', orderable: false },
            { data: 'alasan', name: 'alasan' },
            { data: 'status', name: 'status' },
            { data: 'approved_by_name', name: 'atasan.nama_lengkap' },
            { data: 'approved_at', name: 'approved_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' }
        ],
        order: [[2, 'desc']],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        language: {
            emptyTable: "No subordinate outside zone requests available"
        }
    });
    
    // Search
    $('#search-input').on('keyup', function() {
        table.ajax.reload();
    });
    
    // Filter Apply
    $('#filter-apply').on('click', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });
    
    // Filter Reset
    $('#filter-reset').on('click', function() {
        $('#filter-status').val('');
        $('#filter-start-date').val('');
        $('#filter-end-date').val('');
        table.ajax.reload();
    });
    
    // Show Detail
    $(document).on('click', '.btn-show', function() {
        let id = $(this).data('id');
        
        $.ajax({
            url: `/manage-outsidezones/${id}`,
            type: 'GET',
            success: function(response) {
                let data = response.data;
                let html = `
                    <div class="d-flex flex-column gap-5">
                        <div class="row">
                            <div class="col-6">
                                <label class="fw-bold text-muted">Employee</label>
                                <div class="fw-bold fs-6">${data.karyawan.nama_lengkap}</div>
                            </div>
                            <div class="col-6">
                                <label class="fw-bold text-muted">NIK</label>
                                <div class="fw-bold fs-6">${data.karyawan.nik}</div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-6">
                                <label class="fw-bold text-muted">Start Date</label>
                                <div class="fw-bold fs-6">${moment(data.start_date).format('DD MMM YYYY')}</div>
                            </div>
                            <div class="col-6">
                                <label class="fw-bold text-muted">End Date</label>
                                <div class="fw-bold fs-6">${moment(data.end_date).format('DD MMM YYYY')}</div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="fw-bold text-muted">Reason</label>
                            <div class="fw-bold fs-6">${data.alasan || '-'}</div>
                        </div>
                        
                        <div>
                            <label class="fw-bold text-muted">Status</label>
                            <div class="fw-bold fs-6">
                                ${data.status === 'pending' ? '<span class="badge badge-warning">Pending</span>' : ''}
                                ${data.status === 'approved' ? '<span class="badge badge-success">Approved</span>' : ''}
                                ${data.status === 'reject' ? '<span class="badge badge-danger">Rejected</span>' : ''}
                            </div>
                        </div>
                        
                        ${data.approved_by ? `
                            <div class="row">
                                <div class="col-6">
                                    <label class="fw-bold text-muted">Approved By</label>
                                    <div class="fw-bold fs-6">${data.atasan.nama_lengkap}</div>
                                </div>
                                <div class="col-6">
                                    <label class="fw-bold text-muted">Approved At</label>
                                    <div class="fw-bold fs-6">${moment(data.approved_at).format('DD MMM YYYY HH:mm')}</div>
                                </div>
                            </div>
                        ` : ''}
                        
                        <div class="row">
                            <div class="col-6">
                                <label class="fw-bold text-muted">Created At</label>
                                <div class="fw-bold fs-6">${moment(data.created_at).format('DD MMM YYYY HH:mm')}</div>
                            </div>
                            <div class="col-6">
                                <label class="fw-bold text-muted">Updated At</label>
                                <div class="fw-bold fs-6">${moment(data.updated_at).format('DD MMM YYYY HH:mm')}</div>
                            </div>
                        </div>
                    </div>
                `;
                
                $('#detail-content').html(html);
                $('#modal-detail').modal('show');
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load data'
                });
            }
        });
    });
    
    // Show Approve Modal
    $(document).on('click', '.btn-approve', function() {
        let id = $(this).data('id');
        $('#approve-id').val(id);
        $('#form-approve')[0].reset();
        $('#modal-approve').modal('show');
    });
    
    // Submit Approve
    $('#form-approve').on('submit', function(e) {
        e.preventDefault();
        
        let id = $('#approve-id').val();
        let formData = new FormData(this);
        let submitBtn = $(this).find('[type="submit"]');
        
        submitBtn.attr('data-kt-indicator', 'on').prop('disabled', true);
        
        $.ajax({
            url: `/manage-outsidezones/${id}/approve`,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#modal-approve').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                });
                table.ajax.reload();
            },
            error: function(xhr) {
                let message = xhr.responseJSON?.message || 'An error occurred';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });
            },
            complete: function() {
                submitBtn.removeAttr('data-kt-indicator').prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
@extends('layouts.master')
@section('butuh-kalender', '1')

@section('styles')
<link href="{{ asset('assets/plugins/custom/fullcalendar/fullcalendar.bundle.css') }}" rel="stylesheet" type="text/css" />
@endsection

@section('content')
<div class="app-main flex-column flex-row-fluid" id="kt_app_main">
    <div class="d-flex flex-column flex-column-fluid">
        <!--begin::Toolbar-->
        <!--end::Toolbar-->

        <!--begin::Content-->
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-xxl">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title fw-bold">Calendar</h2>
                        <div class="card-toolbar">
                            <button class="btn btn-flex btn-primary" data-kt-calendar="add">
                                <i class="ki-duotone ki-plus fs-2"></i>Add Holiday
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="kt_calendar_app"></div>
                    </div>
                </div>

                <!--begin::Modal - Add/Edit Holiday-->
                <div class="modal fade" id="kt_modal_add_event" tabindex="-1" aria-hidden="true" data-bs-focus="false">
                    <div class="modal-dialog modal-dialog-centered mw-650px">
                        <div class="modal-content">
                            <form class="form" action="#" id="kt_modal_add_event_form">
                                <div class="modal-header">
                                    <h2 class="fw-bold" data-kt-calendar="title">Add Holiday</h2>
                                    <div class="btn btn-icon btn-sm btn-active-icon-primary" id="kt_modal_add_event_close">
                                        <i class="ki-duotone ki-cross fs-1">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                    </div>
                                </div>

                                <div class="modal-body py-10 px-lg-17">
                                    <div class="fv-row mb-9">
                                        <label class="fs-6 fw-semibold required mb-2">Holiday Name</label>
                                        <input type="text" class="form-control form-control-solid" placeholder="Contoh: Hari Kemerdekaan" name="calendar_event_name" />
                                    </div>

                                    <div class="fv-row mb-9">
                                        <label class="fs-6 fw-semibold required mb-2">Holiday Date</label>
                                        <input class="form-control form-control-solid" name="calendar_event_start_date" placeholder="Pick a date" id="kt_calendar_datepicker_start_date" />
                                    </div>

                                    <div class="fv-row mb-9">
                                        <label class="form-check form-check-custom form-check-solid">
                                            <input class="form-check-input" type="checkbox" value="1" id="kt_calendar_event_active" checked />
                                            <span class="form-check-label fw-semibold" for="kt_calendar_event_active">Active</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="modal-footer flex-center">
                                    <button type="reset" id="kt_modal_add_event_cancel" class="btn btn-light me-3">Cancel</button>
                                    <button type="button" id="kt_modal_add_event_submit" class="btn btn-primary">
                                        <span class="indicator-label">Submit</span>
                                        <span class="indicator-progress">Please wait... 
                                        <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <!--end::Modal - Add/Edit Holiday-->

                <!--begin::Modal - View Holiday-->
                <div class="modal fade" id="kt_modal_view_event" tabindex="-1" data-bs-focus="false" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered mw-650px">
                        <div class="modal-content">
                            <div class="modal-header border-0 justify-content-end">
                                <div class="btn btn-icon btn-sm btn-color-gray-500 btn-active-icon-primary me-2" data-bs-toggle="tooltip" data-bs-dismiss="click" title="Edit Holiday" id="kt_modal_view_event_edit">
                                    <i class="ki-duotone ki-pencil fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                                <div class="btn btn-icon btn-sm btn-color-gray-500 btn-active-icon-danger me-2" data-bs-toggle="tooltip" data-bs-dismiss="click" title="Delete Holiday" id="kt_modal_view_event_delete">
                                    <i class="ki-duotone ki-trash fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                        <span class="path4"></span>
                                        <span class="path5"></span>
                                    </i>
                                </div>
                                <div class="btn btn-icon btn-sm btn-color-gray-500 btn-active-icon-primary" data-bs-toggle="tooltip" title="Hide Event" data-bs-dismiss="modal">
                                    <i class="ki-duotone ki-cross fs-2x">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                            </div>

                            <div class="modal-body pt-0 pb-20 px-lg-17">
                                <div class="d-flex">
                                    <i class="ki-duotone ki-calendar-8 fs-1 text-muted me-5">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                        <span class="path4"></span>
                                        <span class="path5"></span>
                                        <span class="path6"></span>
                                    </i>
                                    <div class="mb-9">
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="fs-3 fw-bold me-3" data-kt-calendar="event_name"></span>
                                            <span class="badge badge-light-success" data-kt-calendar="all_day">All Day</span>
                                        </div>
                                        <div class="fs-6" data-kt-calendar="event_description"></div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center mb-2">
                                    <span class="bullet bullet-dot h-10px w-10px bg-danger ms-2 me-7"></span>
                                    <div class="fs-6">
                                        <span class="fw-bold">Date: </span>
                                        <span data-kt-calendar="event_start_date"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Modal - View Holiday-->

            </div>
        </div>
        <!--end::Content-->
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/custom/fullcalendar/fullcalendar.bundle.js') }}"></script>
<script>
"use strict";

var KTAppCalendar = function() {
    var calendar;
    var modal;
    var viewModal;
    var modalEl;
    var viewModalEl;
    var form;
    var submitButton;
    var cancelButton;
    var closeButton;
    var validator;
    var startFlatpickr;
    
    var data = {
        id: '',
        eventName: '',
        eventDescription: '',
        startDate: '',
        allDay: false
    };

    var initModal = function() {
        modalEl = document.getElementById('kt_modal_add_event');
        modal = new bootstrap.Modal(modalEl);
        
        viewModalEl = document.getElementById('kt_modal_view_event');
        viewModal = new bootstrap.Modal(viewModalEl);
    }

    var initValidator = function() {
        form = document.getElementById('kt_modal_add_event_form');
        submitButton = document.getElementById('kt_modal_add_event_submit');
        cancelButton = document.getElementById('kt_modal_add_event_cancel');
        closeButton = document.getElementById('kt_modal_add_event_close');

        validator = FormValidation.formValidation(
            form,
            {
                fields: {
                    'calendar_event_name': {
                        validators: {
                            notEmpty: {
                                message: 'Nama hari libur harus diisi'
                            }
                        }
                    },
                    'calendar_event_start_date': {
                        validators: {
                            notEmpty: {
                                message: 'Tanggal harus diisi'
                            }
                        }
                    },
                },
                plugins: {
                    trigger: new FormValidation.plugins.Trigger(),
                    bootstrap: new FormValidation.plugins.Bootstrap5({
                        rowSelector: '.fv-row',
                        eleInvalidClass: '',
                        eleValidClass: ''
                    })
                }
            }
        );
    }

    var initDatepickers = function() {
        startFlatpickr = flatpickr(document.getElementById('kt_calendar_datepicker_start_date'), {
            enableTime: false,
            dateFormat: "Y-m-d",
        });
    }

    var handleNewEvent = function() {
        form.reset();
        validator.resetForm();
        data.id = '';
        
        modalEl.querySelector('[data-kt-calendar="title"]').innerText = "Add Holiday";
        modal.show();
    }

    var handleEditEvent = function() {
        modalEl.querySelector('[data-kt-calendar="title"]').innerText = "Edit Holiday";
        
        form.querySelector('[name="calendar_event_name"]').value = data.eventName;
        startFlatpickr.setDate(data.startDate, true, "Y-m-d");
        
        viewModal.hide();
        modal.show();
    }

    var handleAddButton = function() {
        const addButtons = document.querySelectorAll('[data-kt-calendar="add"]');
        addButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                handleNewEvent();
            });
        });
    }

    var handleEditButton = function() {
        const editButton = document.getElementById('kt_modal_view_event_edit');
        editButton.addEventListener('click', function(e) {
            e.preventDefault();
            handleEditEvent();
        });
    }

    var handleDeleteButton = function() {
        const deleteButton = document.getElementById('kt_modal_view_event_delete');
        deleteButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            Swal.fire({
                text: "Apakah Anda yakin ingin menghapus hari libur ini?",
                icon: "warning",
                showCancelButton: true,
                buttonsStyling: false,
                confirmButtonText: "Ya, hapus!",
                cancelButtonText: "Batal",
                customClass: {
                    confirmButton: "btn btn-primary",
                    cancelButton: "btn btn-active-light"
                }
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        url: '/manage-puclicholiday/' + data.id,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                viewModal.hide();
                                
                                var eventToDelete = calendar.getEventById(data.id);
                                if (eventToDelete) {
                                    eventToDelete.remove();
                                }

                                Swal.fire({
                                    text: response.message,
                                    icon: "success",
                                    buttonsStyling: false,
                                    confirmButtonText: "Ok!",
                                    customClass: {
                                        confirmButton: "btn btn-primary"
                                    }
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                text: "Gagal menghapus data!",
                                icon: "error",
                                buttonsStyling: false,
                                confirmButtonText: "Ok!",
                                customClass: {
                                    confirmButton: "btn btn-primary"
                                }
                            });
                        }
                    });
                }
            });
        });
    }

    var handleCancelButton = function() {
        cancelButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            Swal.fire({
                text: "Apakah Anda yakin ingin membatalkan?",
                icon: "warning",
                showCancelButton: true,
                buttonsStyling: false,
                confirmButtonText: "Ya, batalkan!",
                cancelButtonText: "Tidak",
                customClass: {
                    confirmButton: "btn btn-primary",
                    cancelButton: "btn btn-active-light"
                }
            }).then(function(result) {
                if (result.value) {
                    form.reset();
                    modal.hide();
                }
            });
        });
    }

    var handleCloseButton = function() {
        closeButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            Swal.fire({
                text: "Apakah Anda yakin ingin membatalkan?",
                icon: "warning",
                showCancelButton: true,
                buttonsStyling: false,
                confirmButtonText: "Ya, batalkan!",
                cancelButtonText: "Tidak",
                customClass: {
                    confirmButton: "btn btn-primary",
                    cancelButton: "btn btn-active-light"
                }
            }).then(function(result) {
                if (result.value) {
                    form.reset();
                    modal.hide();
                }
            });
        });
    }

    var handleFormSubmit = function() {
        submitButton.addEventListener('click', function(e) {
            e.preventDefault();

            if (validator) {
                validator.validate().then(function(status) {
                    if (status == 'Valid') {
                        submitButton.setAttribute('data-kt-indicator', 'on');
                        submitButton.disabled = true;

                        const formData = {
                            holiday_name: form.querySelector('[name="calendar_event_name"]').value,
                            date: form.querySelector('[name="calendar_event_start_date"]').value,
                            is_active: form.querySelector('#kt_calendar_event_active').checked ? 1 : 0,
                            _token: '{{ csrf_token() }}'
                        };

                        const isEdit = data.id !== '';
                        const url = isEdit ? '/manage-puclicholiday/' + data.id : '/manage-puclicholiday';
                        const method = isEdit ? 'PUT' : 'POST';

                        $.ajax({
                            url: url,
                            type: method,
                            data: formData,
                            success: function(response) {
                                submitButton.removeAttribute('data-kt-indicator');
                                submitButton.disabled = false;

                                if (response.success) {
                                    form.reset();
                                    modal.hide();

                                    Swal.fire({
                                        text: response.message,
                                        icon: "success",
                                        buttonsStyling: false,
                                        confirmButtonText: "Ok!",
                                        customClass: {
                                            confirmButton: "btn btn-primary"
                                        }
                                    }).then(function() {
                                        calendar.refetchEvents();
                                    });
                                }
                            },
                            error: function(xhr) {
                                submitButton.removeAttribute('data-kt-indicator');
                                submitButton.disabled = false;

                                let errorMessage = 'Terjadi kesalahan!';
                                if (xhr.responseJSON && xhr.responseJSON.errors) {
                                    errorMessage = Object.values(xhr.responseJSON.errors).join('<br>');
                                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                                    errorMessage = xhr.responseJSON.message;
                                }

                                Swal.fire({
                                    html: errorMessage,
                                    icon: "error",
                                    buttonsStyling: false,
                                    confirmButtonText: "Ok!",
                                    customClass: {
                                        confirmButton: "btn btn-primary"
                                    }
                                });
                            }
                        });
                    }
                });
            }
        });
    }

    var populateViewModal = function() {
        viewModalEl.querySelector('[data-kt-calendar="event_name"]').innerText = data.eventName;
        viewModalEl.querySelector('[data-kt-calendar="event_description"]').innerText = data.eventDescription;
        viewModalEl.querySelector('[data-kt-calendar="event_start_date"]').innerText = moment(data.startDate).format('DD MMMM YYYY');
    }

    var initCalendar = function() {
        var calendarEl = document.getElementById('kt_calendar_app');
        
        calendar = new FullCalendar.Calendar(calendarEl, {
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            initialDate: new Date(),
            navLinks: true,
            selectable: true,
            selectMirror: true,
            
            select: function(arg) {
                handleNewEvent();
                startFlatpickr.setDate(arg.startStr, true, "Y-m-d");
            },

            eventClick: function(arg) {
                data.id = arg.event.id;
                data.eventName = arg.event.title;
                data.eventDescription = arg.event.extendedProps.description || '';
                data.startDate = arg.event.startStr;

                populateViewModal();
                viewModal.show();
            },

            editable: true,
            dayMaxEvents: true,
            
            events: function(fetchInfo, successCallback, failureCallback) {
                $.ajax({
                    url: '{{ route('puclicholiday.data') }}',
                    type: 'GET',
                    success: function(response) {
                        console.log('Events loaded:', response);
                        successCallback(response);
                    },
                    error: function(xhr) {
                        console.error('Error loading events:', xhr);
                        failureCallback();
                    }
                });
            }
        });

        calendar.render();
    }

    return {
        init: function() {
            initModal();
            initDatepickers();
            initValidator();
            initCalendar();
            handleAddButton();
            handleEditButton();
            handleDeleteButton();
            handleCancelButton();
            handleCloseButton();
            handleFormSubmit();
        }
    };
}();

KTUtil.onDOMContentLoaded(function() {
    KTAppCalendar.init();
});
</script>
@endpush
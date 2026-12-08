@extends('layouts.master')

@section('content')
<!--begin::Row Cards-->
<div class="row g-5 g-xl-10 mb-5 mb-xl-10">
    <!--begin::Col - Belum Selesai-->
    <div class="col-md-6 col-lg-6 col-xl-6 col-xxl-6">
        <div class="card h-100 mb-xl-10 cursor-pointer card-filter" data-done="0">
            <div class="card-header pt-5">
                <div class="card-title d-flex flex-column">
                    <span class="fs-2hx fw-bold text-warning me-2 lh-1 ls-n2" id="count_belum_done">{{ $totalBelumDone }}</span>
                    <span class="text-gray-500 pt-1 fw-semibold fs-6">Belum Selesai</span>
                </div>
            </div>
            <div class="card-body d-flex align-items-end pt-0">
                <div class="d-flex align-items-center flex-column mt-3 w-100">
                    <div class="d-flex justify-content-between fw-bold fs-6 text-gray-600 w-100 mt-auto mb-2">
                        <span>Status</span>
                        <span>Pending</span>
                    </div>
                    <div class="h-8px mx-3 w-100 bg-light-warning rounded">
                        <div class="bg-warning rounded h-8px" role="progressbar" style="width: 100%;" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--end::Col-->

    <!--begin::Col - Selesai-->
    <div class="col-md-6 col-lg-6 col-xl-6 col-xxl-6">
        <div class="card h-100 mb-xl-10 cursor-pointer card-filter" data-done="1">
            <div class="card-header pt-5">
                <div class="card-title d-flex flex-column">
                    <span class="fs-2hx fw-bold text-success me-2 lh-1 ls-n2" id="count_done">{{ $totalDone }}</span>
                    <span class="text-gray-500 pt-1 fw-semibold fs-6">Selesai</span>
                </div>
            </div>
            <div class="card-body d-flex align-items-end pt-0">
                <div class="d-flex align-items-center flex-column mt-3 w-100">
                    <div class="d-flex justify-content-between fw-bold fs-6 text-gray-600 w-100 mt-auto mb-2">
                        <span>Status</span>
                        <span>Completed</span>
                    </div>
                    <div class="h-8px mx-3 w-100 bg-light-success rounded">
                        <div class="bg-success rounded h-8px" role="progressbar" style="width: 100%;" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--end::Col-->
</div>
<!--end::Row-->

<!--begin::Row Kategori Cards-->
<div class="row g-5 g-xl-10 mb-5 mb-xl-10">
    <!--begin::Cuti Setengah Hari-->
    <div class="col-md-6">
        <div class="card h-md-100">
            <div class="card-body d-flex flex-column p-0">
                <div class="flex-grow-1 card-p pb-0">
                    <div class="d-flex flex-stack flex-wrap">
                        <div class="me-2">
                            <a href="#" class="text-gray-800 text-hover-primary fw-bold fs-3">Cuti Setengah Hari</a>
                            <div class="text-muted fs-7 fw-semibold mt-1">Total checkout cuti setengah hari</div>
                        </div>
                        <div class="fw-bold fs-3 text-warning">{{ $cutiSetengahHariDone + $cutiSetengahHariPending }}</div>
                    </div>
                </div>
                <div class="mixed-widget-7-chart card-rounded-bottom" style="height: 100px; min-height: 100px;">
                    <div class="d-flex flex-wrap p-5 pt-0">
                        <div class="me-7 mb-4">
                            <div class="d-flex align-items-center mb-2">
                                <span class="bullet bullet-dot bg-success me-2 h-10px w-10px"></span>
                                <span class="fw-semibold text-gray-600 fs-6">Selesai</span>
                            </div>
                            <div class="fs-2 fw-bold text-gray-800">{{ $cutiSetengahHariDone }}</div>
                        </div>
                        <div>
                            <div class="d-flex align-items-center mb-2">
                                <span class="bullet bullet-dot bg-warning me-2 h-10px w-10px"></span>
                                <span class="fw-semibold text-gray-600 fs-6">Pending</span>
                            </div>
                            <div class="fs-2 fw-bold text-gray-800">{{ $cutiSetengahHariPending }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--end::Cuti Setengah Hari-->

    <!--begin::Izin Pulang Cepat-->
    <div class="col-md-6">
        <div class="card h-md-100">
            <div class="card-body d-flex flex-column p-0">
                <div class="flex-grow-1 card-p pb-0">
                    <div class="d-flex flex-stack flex-wrap">
                        <div class="me-2">
                            <a href="#" class="text-gray-800 text-hover-primary fw-bold fs-3">Izin Pulang Cepat</a>
                            <div class="text-muted fs-7 fw-semibold mt-1">Total checkout izin pulang cepat</div>
                        </div>
                        <div class="fw-bold fs-3 text-info">{{ $izinPulangCepatDone + $izinPulangCepatPending }}</div>
                    </div>
                </div>
                <div class="mixed-widget-7-chart card-rounded-bottom" style="height: 100px; min-height: 100px;">
                    <div class="d-flex flex-wrap p-5 pt-0">
                        <div class="me-7 mb-4">
                            <div class="d-flex align-items-center mb-2">
                                <span class="bullet bullet-dot bg-success me-2 h-10px w-10px"></span>
                                <span class="fw-semibold text-gray-600 fs-6">Selesai</span>
                            </div>
                            <div class="fs-2 fw-bold text-gray-800">{{ $izinPulangCepatDone }}</div>
                        </div>
                        <div>
                            <div class="d-flex align-items-center mb-2">
                                <span class="bullet bullet-dot bg-warning me-2 h-10px w-10px"></span>
                                <span class="fw-semibold text-gray-600 fs-6">Pending</span>
                            </div>
                            <div class="fs-2 fw-bold text-gray-800">{{ $izinPulangCepatPending }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--end::Izin Pulang Cepat-->
</div>
<!--end::Row Kategori-->

<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold m-0">Data Absensi Cuti Setengah Hari</h3>
        </div>
        <div class="card-toolbar">
            <div class="d-flex gap-2 align-items-center">
                <!--begin::Filter Kategori-->
                <select id="filter_kategori" class="form-select form-select-sm w-200px">
                    <option value="all">Semua Kategori</option>
                    <option value="cuti setengah hari">Cuti Setengah Hari</option>
                    <option value="izin pulang cepat">Izin Pulang Cepat</option>
                </select>
                <!--end::Filter Kategori-->
                
                <span class="badge badge-light-primary fs-7" id="filter_status_text">Filter: Belum Selesai</span>
            </div>
        </div>
    </div>
    <!--end::Card header-->
    
    <!--begin::Card body-->
    <div class="card-body pt-0">
        <!--begin::Table-->
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_absensi">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th class="w-10px pe-2">#</th>
                    <th class="min-w-125px">Nama</th>
                    <th class="min-w-100px">Kategori</th>
                    <th class="min-w-125px">Waktu</th>
                    <th class="min-w-80px">Status</th>
                    <th class="min-w-100px">Foto</th>
                    <th class="min-w-100px">Lokasi</th>
                    <th class="min-w-125px">Info Update</th>
                    <th class="text-end min-w-100px">Aksi</th>
                </tr>
            </thead>
            <tbody class="fw-semibold text-gray-600">
            </tbody>
        </table>
        <!--end::Table-->
    </div>
    <!--end::Card body-->
</div>

<!--begin::Modal Edit-->
<div class="modal fade" id="kt_modal_edit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <form id="kt_form_edit" class="form">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h2 class="fw-bold">Edit Absensi Cuti Setengah Hari</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="ki-outline ki-cross fs-1"></i>
                    </div>
                </div>

                <div class="modal-body py-10 px-lg-17">
                    <input type="hidden" id="edit_id" name="id">
                    
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Waktu</label>
                        <input type="datetime-local" class="form-control" id="edit_time" name="time" required />
                    </div>

                    <div class="fv-row mb-7">
                        <label class="fs-6 fw-semibold mb-2">Latitude</label>
                        <input type="number" step="any" class="form-control" id="edit_lat" name="check_lat" />
                    </div>

                    <div class="fv-row mb-7">
                        <label class="fs-6 fw-semibold mb-2">Longitude</label>
                        <input type="number" step="any" class="form-control" id="edit_lng" name="check_lng" />
                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Simpan</span>
                        <span class="indicator-progress">Please wait...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--end::Modal Edit-->

@push('scripts')
<script>
$(document).ready(function() {
    let currentDoneFilter = 0; // Default filter belum selesai
    let currentKategoriFilter = 'all'; // Default semua kategori

    // Initialize DataTable
    const table = $('#kt_table_absensi').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("absensicutisetengahhari.index") }}',
            data: function(d) {
                d.done = currentDoneFilter;
                d.kategori = currentKategoriFilter;
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'user_name', name: 'user.name' },
            { data: 'kategori_badge', name: 'kategori_absen' },
            { data: 'formatted_time', name: 'time' },
            { data: 'status_badge', name: 'done', orderable: false, searchable: false },
            { data: 'photo_preview', name: 'photo', orderable: false, searchable: false },
            { data: 'location', name: 'check_lat', orderable: false, searchable: false },
            { data: 'updated_info', name: 'updated_by_id', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' }
        ],
        order: [[3, 'desc']],
        pageLength: 25,
        language: {
            emptyTable: "Tidak ada data",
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

    // Handle Filter Kategori Change
    $('#filter_kategori').on('change', function() {
        currentKategoriFilter = $(this).val();
        table.ajax.reload();
    });

    // Handle Toggle Done Status
    $('#kt_table_absensi').on('change', '.toggle-done', function() {
        const $toggle = $(this);
        const id = $toggle.data('id');
        const done = $toggle.is(':checked') ? 1 : 0;
        
        // Disable toggle while processing
        $toggle.prop('disabled', true);
        
        $.ajax({
            url: `/absensicutisetengahhari/${id}/toggle-done`,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                done: done
            },
            success: function(response) {
                if (response.success) {
                    // Update card counts
                    $('#count_done').text(response.data.totalDone);
                    $('#count_belum_done').text(response.data.totalBelumDone);
                    
                    // Show success toast
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true
                    });
                    
                    // Reload table after short delay to see the change
                    setTimeout(() => {
                        table.ajax.reload(null, false); // false = stay on same page
                    }, 500);
                } else {
                    // Revert toggle on error
                    $toggle.prop('checked', !done);
                    Swal.fire('Error!', response.message, 'error');
                }
            },
            error: function(xhr) {
                // Revert toggle on error
                $toggle.prop('checked', !done);
                Swal.fire('Error!', xhr.responseJSON?.message || 'Gagal update status', 'error');
            },
            complete: function() {
                $toggle.prop('disabled', false);
            }
        });
    });

    // Handle Card Filter Click
    $('.card-filter').on('click', function() {
        const doneStatus = $(this).data('done');
        currentDoneFilter = doneStatus;
        
        // Update active state
        $('.card-filter').removeClass('border border-primary');
        $(this).addClass('border border-primary');
        
        // Update filter text
        if (doneStatus == 1) {
            $('#filter_status_text').text('Filter: Selesai').removeClass('badge-light-primary').addClass('badge-light-success');
        } else {
            $('#filter_status_text').text('Filter: Belum Selesai').removeClass('badge-light-success').addClass('badge-light-primary');
        }
        
        // Reload table
        table.ajax.reload();
    });

    // Set default active card
    $('.card-filter[data-done="0"]').addClass('border border-primary');

    // Handle Edit Button
    $('#kt_table_absensi').on('click', '.btn-edit', function() {
        const id = $(this).data('id');
        
        $.ajax({
            url: `/absensicutisetengahhari/${id}`,
            type: 'GET',
            success: function(response) {
                $('#edit_id').val(response.id);
                $('#edit_time').val(response.time ? moment(response.time).format('YYYY-MM-DDTHH:mm') : '');
                $('#edit_lat').val(response.check_lat);
                $('#edit_lng').val(response.check_lng);
                $('#kt_modal_edit').modal('show');
            },
            error: function() {
                Swal.fire('Error!', 'Gagal mengambil data', 'error');
            }
        });
    });

    // Handle Form Submit
    $('#kt_form_edit').on('submit', function(e) {
        e.preventDefault();
        const id = $('#edit_id').val();
        const submitButton = $(this).find('button[type="submit"]');
        
        submitButton.attr('data-kt-indicator', 'on').prop('disabled', true);

        $.ajax({
            url: `/absensicutisetengahhari/${id}`,
            type: 'PUT',
            data: $(this).serialize(),
            success: function(response) {
                $('#kt_modal_edit').modal('hide');
                table.ajax.reload();
                
                // Reload page untuk update counter
                location.reload();
            },
            error: function(xhr) {
                Swal.fire('Error!', xhr.responseJSON?.message || 'Gagal update data', 'error');
            },
            complete: function() {
                submitButton.removeAttr('data-kt-indicator').prop('disabled', false);
            }
        });
    });

    // Handle Delete Button
    $('#kt_table_absensi').on('click', '.btn-delete', function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/absensicutisetengahhari/${id}`,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        // Reload page untuk update counter
                        location.reload();
                    },
                    error: function(xhr) {
                        Swal.fire('Error!', xhr.responseJSON?.message || 'Gagal hapus data', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
@endsection
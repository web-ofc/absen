@extends('layouts.master')

@section('title', 'Schedule Override')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2>Schedule Override</h2>
            <span class="text-muted fw-semibold fs-7 ms-3">Kelola jadwal khusus (Ramadhan, Libur, dll)</span>
        </div>
        <div class="card-toolbar">
            <button type="button" class="btn btn-primary" id="btn-add">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah Override
            </button>
        </div>
    </div>

    <div class="card-body pt-0">
        {{-- Panduan admin: aturan jadwal bulan puasa (Ramadhan) --}}
        <div class="notice d-flex bg-light-primary rounded border-primary border border-dashed p-5 mb-7">
            <i class="ki-duotone ki-information-5 fs-2tx text-primary me-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
            <div class="fw-semibold">
                <h4 class="text-gray-900 fw-bold mb-2">Aturan jadwal bulan puasa (Ramadhan)</h4>
                <ol class="fs-6 text-gray-700 mb-0 ps-5">
                    <li class="mb-1"><strong>Schedule Override</strong> hanya untuk memajukan/mengubah <strong>jam masuk</strong> jadwal kerja (khusus jadwal HO). Jam masuk ini yang dipakai untuk menentukan telat atau tidak. Override <u>tidak</u> mengubah lama kerja.</li>
                    <li class="mb-1"><strong>Lama kerja</strong> (syarat boleh check-out) tetap ikut <strong>Jam Kerja Per Hari</strong> masing-masing karyawan di <a href="{{ url('manage-user') }}">Manage User</a>: check-out = jam check-in + jam kerja per hari. Contoh: jam kerja 8,5 jam, check-in 08:10 → boleh check-out 16:40.</li>
                    <li class="mb-1">Saat <strong>awal puasa</strong>: ubah Jam Kerja Per Hari karyawan <strong>flexible &amp; HO</strong> sesuai kebijakan (misal 9 → 8,5 jam). Divisi yang tidak berubah biarkan tetap (misal 9 jam).</li>
                    <li><strong>Setelah puasa selesai</strong>: kembalikan Jam Kerja Per Hari karyawan tadi ke semula (misal 9 jam). Override otomatis berhenti di tanggal selesainya.</li>
                </ol>
            </div>
        </div>

        <table class="table align-middle table-row-dashed fs-6 gy-5" id="override_table">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th width="50">No</th>
                    <th>Jadwal Kerja</th>
                    <th>Note</th>
                    <th>Periode</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Status</th>
                    <th width="120" class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-600 fw-semibold"></tbody>
        </table>
    </div>
</div>

{{-- Modal Form --}}
<div class="modal fade" id="modal_form" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modal_title">Tambah Override</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="form_override">
                @csrf
                <input type="hidden" id="override_id">
                <div class="modal-body py-10 px-lg-17">
                    <div class="scroll-y me-n7 pe-7">

                        {{-- Work Schedule --}}
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Jadwal Kerja</label>
                            <select class="form-select" name="work_schedule_id" id="work_schedule_id" data-control="select2" data-placeholder="Pilih Jadwal Kerja" data-dropdown-parent="#modal_form">
                                <option value="">Pilih Jadwal Kerja</option>
                                @foreach($workSchedules as $schedule)
                                    <option value="{{ $schedule->id }}">
                                        {{ $schedule->name }}
                                        ({{ \Carbon\Carbon::parse($schedule->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($schedule->end_time)->format('H:i') }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-work_schedule_id"></div>
                        </div>

                        {{-- Reason --}}
                        <div class="fv-row mb-7">
                            <label class="fs-6 fw-semibold mb-2">Alasan / Keterangan</label>
                            <input type="text" class="form-control" placeholder="Contoh: Ramadhan 2026" name="reason" id="reason" />
                            <div class="invalid-feedback" id="error-reason"></div>
                            <div class="form-text">Opsional — tampil sebagai label di tabel absensi</div>
                        </div>

                        {{-- Tanggal --}}
                        <div class="row mb-7">
                            <div class="col-md-6">
                                <label class="required fs-6 fw-semibold mb-2">Tanggal Mulai</label>
                                <input type="date" class="form-control" name="start_date" id="start_date" />
                                <div class="invalid-feedback" id="error-start_date"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="required fs-6 fw-semibold mb-2">Tanggal Selesai</label>
                                <input type="date" class="form-control" name="end_date" id="end_date" />
                                <div class="invalid-feedback" id="error-end_date"></div>
                            </div>
                        </div>

                        {{-- Jam Override --}}
                        <div class="row mb-7">
                            <div class="col-md-6">
                                <label class="required fs-6 fw-semibold mb-2">Jam Masuk Pengganti</label>
                                <input type="time" class="form-control" name="override_start_time" id="override_start_time" step="1" />
                                <div class="invalid-feedback" id="error-override_start_time"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-6 fw-semibold mb-2">Jam Pulang Pengganti</label>
                                <input type="time" class="form-control" name="override_end_time" id="override_end_time" step="1" />
                                <div class="invalid-feedback" id="error-override_end_time"></div>
                                <div class="form-text">Kosongkan jika jam pulang tidak berubah</div>
                            </div>
                        </div>

                        {{-- Info Box --}}
                        <div class="alert alert-warning d-flex align-items-center p-5" id="override_info" style="display: none !important;">
                            <i class="ki-duotone ki-information-5 fs-2hx text-warning me-4">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                            <div class="d-flex flex-column">
                                <h4 class="mb-1 text-dark">Preview Override</h4>
                                <span id="override_detail"></span>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btn-submit">
                        <span class="indicator-label">Simpan</span>
                        <span class="indicator-progress" style="display: none;">
                            Mohon tunggu...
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
$(document).ready(function() {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    let table;
    let isEdit = false;
    let editId = null;

    // Initialize Select2
    $('#work_schedule_id').select2({ dropdownParent: $('#modal_form') });

    // Initialize DataTable
    table = $('#override_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('scheduleoverrides.data') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'work_schedule_name', name: 'workSchedule.name' },
            { data: 'reason', name: 'reason', defaultContent: '-' },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function(data) {
                    return data.start_date_formatted + ' &mdash; ' + data.end_date_formatted;
                }
            },
            { data: 'override_start_time_formatted', name: 'override_start_time' },
            { data: 'override_end_time_formatted', name: 'override_end_time' },
            { data: 'is_active_badge', name: 'is_active', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' }
        ],
        order: [[3, 'desc']],
        language: {
            processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Memuat...',
            emptyTable: 'Tidak ada data override',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
            infoFiltered: '(disaring dari _MAX_ total data)',
            lengthMenu: 'Tampilkan _MENU_ data',
            search: 'Cari:',
            zeroRecords: 'Data tidak ditemukan',
            paginate: { first: 'Pertama', last: 'Terakhir', next: 'Selanjutnya', previous: 'Sebelumnya' }
        }
    });

    // Preview info box
    function updatePreview() {
        let schedule = $('#work_schedule_id option:selected').text();
        let reason = $('#reason').val();
        let startDate = $('#start_date').val();
        let endDate = $('#end_date').val();
        let startTime = $('#override_start_time').val();
        let endTime = $('#override_end_time').val();

        if ($('#work_schedule_id').val() && startDate && endDate && startTime) {
            $('#override_detail').html(
                '<strong>Jadwal:</strong> ' + schedule + '<br>' +
                '<strong>Periode:</strong> ' + startDate + ' s/d ' + endDate + '<br>' +
                '<strong>Jam Masuk Baru:</strong> ' + startTime + (endTime ? '<br><strong>Jam Pulang Baru:</strong> ' + endTime : '') +
                (reason ? '<br><strong>Alasan:</strong> ' + reason : '')
            );
            $('#override_info').show();
        } else {
            $('#override_info').hide();
        }
    }

    $('#work_schedule_id, #reason, #start_date, #end_date, #override_start_time, #override_end_time').on('change keyup', updatePreview);

    function resetForm() {
        $('#form_override')[0].reset();
        $('#work_schedule_id').val(null).trigger('change');
        $('#override_info').hide();
        $('.form-control, .form-select').removeClass('is-invalid');
        $('.invalid-feedback').text('');
    }

    // Tambah
    $('#btn-add').click(function() {
        isEdit = false;
        editId = null;
        $('#modal_title').text('Tambah Override');
        resetForm();
        $('#modal_form').modal('show');
    });

    // Edit
    $(document).on('click', '.btn-edit', function() {
        let id = $(this).data('id');
        isEdit = true;
        editId = id;

        $.ajax({
            url: "{{ url('manage-scheduleoverrides') }}/" + id + "/edit",
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    let d = response.data;
                    $('#modal_title').text('Edit Override');
                    $('#override_id').val(d.id);
                    $('#work_schedule_id').val(d.work_schedule_id).trigger('change');
                    $('#reason').val(d.reason);
                    $('#start_date').val(d.start_date);
                    $('#end_date').val(d.end_date);
                    $('#override_start_time').val(d.override_start_time);
                    $('#override_end_time').val(d.override_end_time ?? '');
                    $('.form-control, .form-select').removeClass('is-invalid');
                    $('.invalid-feedback').text('');
                    updatePreview();
                    $('#modal_form').modal('show');
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal mengambil data' });
            }
        });
    });

    // Submit
    $('#form_override').submit(function(e) {
        e.preventDefault();

        let url = isEdit
            ? "{{ url('manage-scheduleoverrides') }}/" + editId
            : "{{ route('manage-scheduleoverrides.store') }}";

        let formData = {
            work_schedule_id:    $('#work_schedule_id').val(),
            reason:              $('#reason').val(),
            start_date:          $('#start_date').val(),
            end_date:            $('#end_date').val(),
            override_start_time: $('#override_start_time').val(),
            override_end_time:   $('#override_end_time').val(),
            _token:              $('meta[name="csrf-token"]').attr('content'),
        };
        if (isEdit) formData['_method'] = 'PUT';

        let btnSubmit = $('#btn-submit');
        btnSubmit.prop('disabled', true);
        btnSubmit.find('.indicator-label').hide();
        btnSubmit.find('.indicator-progress').show();

        $('.form-control, .form-select').removeClass('is-invalid');
        $('.invalid-feedback').text('');

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $('#modal_form').modal('hide');
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message, showConfirmButton: false, timer: 1500 });
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $.each(errors, function(key, value) {
                        $('#' + key).addClass('is-invalid');
                        $('#error-' + key).text(value[0]);
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON.message || 'Terjadi kesalahan' });
                }
            },
            complete: function() {
                btnSubmit.prop('disabled', false);
                btnSubmit.find('.indicator-label').show();
                btnSubmit.find('.indicator-progress').hide();
            }
        });
    });

    // Delete
    $(document).on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Override?',
            text: 'Data akan dihapus secara permanen!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('manage-scheduleoverrides') }}/" + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: $('meta[name="csrf-token"]').attr('content') },
                    success: function(response) {
                        if (response.success) {
                            table.ajax.reload();
                            Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message, showConfirmButton: false, timer: 1500 });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON.message || 'Terjadi kesalahan' });
                    }
                });
            }
        });
    });
});
</script>
@endpush
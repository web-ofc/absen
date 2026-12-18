@extends('layouts.master')

@section('content')
<div class="card p-5">
    <div class="row justify-content-center align-items-center">
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Tambah Jadwal Kerja Baru</h2>
                <a href="{{ route('manage-workschedules.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
            
            <form id="workScheduleForm" method="POST" action="{{ route('manage-workschedules.store') }}">
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label">Nama Jadwal</label>
                    <input type="text" name="name" id="name" class="form-control" required>
                    <div class="invalid-feedback"></div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="start_time" class="form-label">Jam Mulai</label>
                        <input type="time" name="start_time" id="start_time" class="form-control" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="end_time" class="form-label">Jam Selesai</label>
                        <input type="time" name="end_time" id="end_time" class="form-control" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="is_shift" id="is_shift" class="form-check-input" value="1">
                    <label for="is_shift" class="form-check-label">Ini adalah Shift?</label>
                </div>
                
                @php $selectedDays = old('work_days', [1, 2, 3, 4, 5]); @endphp
                <div class="mb-3">
                    <label class="form-label">Hari Kerja</label>
                    <div class="d-flex flex-wrap">
                        <label class="form-check form-check-inline me-4 mb-2">
                            <input type="checkbox" name="work_days[]" value="1" class="form-check-input work-day" {{ in_array(1, $selectedDays) ? 'checked' : '' }}>
                            <span class="form-check-label">Senin</span>
                        </label>
                        <label class="form-check form-check-inline me-4 mb-2">
                            <input type="checkbox" name="work_days[]" value="2" class="form-check-input work-day" {{ in_array(2, $selectedDays) ? 'checked' : '' }}>
                            <span class="form-check-label">Selasa</span>
                        </label>
                        <label class="form-check form-check-inline me-4 mb-2">
                            <input type="checkbox" name="work_days[]" value="3" class="form-check-input work-day" {{ in_array(3, $selectedDays) ? 'checked' : '' }}>
                            <span class="form-check-label">Rabu</span>
                        </label>
                        <label class="form-check form-check-inline me-4 mb-2">
                            <input type="checkbox" name="work_days[]" value="4" class="form-check-input work-day" {{ in_array(4, $selectedDays) ? 'checked' : '' }}>
                            <span class="form-check-label">Kamis</span>
                        </label>
                        <label class="form-check form-check-inline me-4 mb-2">
                            <input type="checkbox" name="work_days[]" value="5" class="form-check-input work-day" {{ in_array(5, $selectedDays) ? 'checked' : '' }}>
                            <span class="form-check-label">Jumat</span>
                        </label>
                        <label class="form-check form-check-inline me-4 mb-2">
                            <input type="checkbox" name="work_days[]" value="6" class="form-check-input work-day" {{ in_array(6, $selectedDays) ? 'checked' : '' }}>
                            <span class="form-check-label">Sabtu</span>
                        </label>
                        <label class="form-check form-check-inline me-4 mb-2">
                            <input type="checkbox" name="work_days[]" value="7" class="form-check-input work-day" {{ in_array(7, $selectedDays) ? 'checked' : '' }}>
                            <span class="form-check-label">Minggu</span>
                        </label>
                    </div>
                    <small class="text-muted">Hari yang tidak dicentang dianggap libur: tidak ikut terhitung saat karyawan mengajukan cuti, izin, atau sakit.</small>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="cross_midnight" id="cross_midnight" class="form-check-input" value="1">
                    <label for="cross_midnight" class="form-check-label">Shift Lintas Hari?</label>
                </div>
                
                <div id="nextDayField" class="mb-3" style="display: none;">
                    <label for="end_time_next_day" class="form-label">Durasi Lintas Hari (Hari)</label>
                    <input type="number" name="end_time_next_day" id="end_time_next_day" class="form-control" value="1" min="0" required>
                    <small class="text-muted">Contoh: 1 (untuk keesokan harinya)</small>
                    <div class="invalid-feedback"></div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Deskripsi</label>
                    <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1" checked>
                    <label for="is_active" class="form-check-label">Aktif</label>
                </div>

                <button type="submit" id="submitButton" class="btn btn-primary">
                    <span id="buttonText">Simpan</span>
                    <span id="spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')

<script>
$(document).ready(function() {
    // Tampilkan/sembunyikan input end_time_next_day berdasarkan checkbox cross_midnight
    $('#cross_midnight').on('change', function() {
        const nextDayField = $('#nextDayField');
        const nextDayInput = $('#end_time_next_day');
        if ($(this).is(':checked')) {
            nextDayField.slideDown();
            nextDayInput.prop('required', true);
        } else {
            nextDayField.slideUp();
            nextDayInput.prop('required', false);
        }
    });

    $('#workScheduleForm').on('submit', function(e) {
        e.preventDefault();

        const form = $(this);
        const submitButton = $('#submitButton');
        const buttonText = $('#buttonText');
        const spinner = $('#spinner');

        submitButton.prop('disabled', true);
        buttonText.text('Menyimpan...');
        spinner.removeClass('d-none');

        Swal.fire({
            title: 'Mohon Tunggu...',
            text: 'Sedang menyimpan data jadwal kerja...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Hapus feedback validasi sebelumnya
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');

        $.ajax({
            url: form.attr('action'),
            method: form.attr('method'),
            data: form.serialize(),
            dataType: 'json',
            success: function(response) {
                Swal.close();
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: response.message || 'Jadwal kerja berhasil ditambahkan.',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.href = "{{ route('manage-workschedules.index') }}";
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: response.message || 'Terjadi kesalahan saat menyimpan data.',
                    });
                }
            },
            error: function(xhr) {
                Swal.close();
                let errorMessages = 'Terjadi kesalahan. Silakan coba lagi.';
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.message;
                    errorMessages = '';
                    $.each(errors, function(key, value) {
                        const input = $(`#${key}`);
                        input.addClass('is-invalid');
                        input.next('.invalid-feedback').text(value);
                        errorMessages += value + '<br>';
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal!',
                        html: errorMessages,
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: 'Terjadi kesalahan pada server. Silakan coba lagi.',
                    });
                }
            },
            complete: function() {
                submitButton.prop('disabled', false);
                buttonText.text('Simpan');
                spinner.addClass('d-none');
            }
        });
    });
});
</script>
@endpush
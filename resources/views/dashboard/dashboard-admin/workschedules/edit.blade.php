@extends('layouts.master')

@section('content')
<div class="card p-5">
    <div class="row justify-content-center align-items-center">
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Edit Jadwal Kerja: {{ $workSchedule->name }}</h2>
                <a href="{{ route('manage-workschedules.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

            <form id="workScheduleForm" method="POST" action="{{ route('manage-workschedules.update', $workSchedule->id) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label">Nama Jadwal</label>
                    <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $workSchedule->name) }}" required>
                    <div class="invalid-feedback"></div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="start_time" class="form-label">Jam Mulai</label>
                        <input type="time" name="start_time" id="start_time" class="form-control" 
                               value="{{ old('start_time', date('H:i', strtotime($workSchedule->start_time))) }}" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="end_time" class="form-label">Jam Selesai</label>
                        <input type="time" name="end_time" id="end_time" class="form-control" 
                               value="{{ old('end_time', date('H:i', strtotime($workSchedule->end_time))) }}" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="is_shift" id="is_shift" class="form-check-input" value="1" 
                           {{ old('is_shift', $workSchedule->is_shift) ? 'checked' : '' }}>
                    <label for="is_shift" class="form-check-label">Ini adalah Shift?</label>
                </div>

                @php $selectedDays = old('work_days', $workSchedule->workDayList()); @endphp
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
                    <input type="checkbox" name="cross_midnight" id="cross_midnight" class="form-check-input" value="1" 
                           {{ old('cross_midnight', $workSchedule->cross_midnight) ? 'checked' : '' }}>
                    <label for="cross_midnight" class="form-check-label">Shift Lintas Hari?</label>
                </div>

                <div id="nextDayField" class="mb-3" style="display: {{ old('cross_midnight', $workSchedule->cross_midnight) ? 'block' : 'none' }};">
                    <label for="end_time_next_day" class="form-label">Durasi Lintas Hari (Hari)</label>
                    <input type="number" name="end_time_next_day" id="end_time_next_day" class="form-control" 
                           value="{{ old('end_time_next_day', $workSchedule->end_time_next_day) }}" min="0">
                    <small class="text-muted">Contoh: 1 (untuk keesokan harinya)</small>
                    <div class="invalid-feedback"></div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Deskripsi</label>
                    <textarea name="description" id="description" class="form-control" rows="3">{{ old('description', $workSchedule->description) }}</textarea>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1" 
                           {{ old('is_active', $workSchedule->is_active) ? 'checked' : '' }}>
                    <label for="is_active" class="form-check-label">Aktif</label>
                </div>

                <button type="submit" id="submitButton" class="btn btn-primary">
                    <span id="buttonText">Simpan Perubahan</span>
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
            // Set default value jika kosong
            if (!nextDayInput.val()) {
                nextDayInput.val('1');
            }
        } else {
            nextDayField.slideUp();
            nextDayInput.prop('required', false);
            nextDayInput.val(''); // Clear value when hidden
        }
    });

    $('#workScheduleForm').on('submit', function(e) {
        e.preventDefault();

        const form = $(this);
        const submitButton = $('#submitButton');
        const buttonText = $('#buttonText');
        const spinner = $('#spinner');
        
        // Disable button to prevent double submission
        submitButton.prop('disabled', true);
        buttonText.text('Menyimpan...');
        spinner.removeClass('d-none');

        Swal.fire({
            title: 'Mohon Tunggu...',
            text: 'Sedang memperbarui data jadwal kerja...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Hapus feedback validasi sebelumnya
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');

        // Prepare form data dengan serialize biasa untuk handling yang lebih baik
        let formData = form.serialize();
        
        // Tambahkan nilai checkbox yang tidak tercentang
        if (!$('#is_shift').is(':checked')) {
            formData += '&is_shift=0';
        }
        if (!$('#cross_midnight').is(':checked')) {
            formData += '&cross_midnight=0';
            // Jangan kirim end_time_next_day jika cross_midnight tidak dicentang
        }
        if (!$('#is_active').is(':checked')) {
            formData += '&is_active=0';
        }

        console.log('Form data being sent:', formData); // Debug log

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: formData,
            dataType: 'json',
            headers: {
                'X-HTTP-Method-Override': 'PUT'
            },
            success: function(response) {
                Swal.close();
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: response.message || 'Jadwal kerja berhasil diperbarui.',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.href = "{{ route('manage-workschedules.index') }}";
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: response.message || 'Terjadi kesalahan saat memperbarui data.',
                    });
                }
            },
            error: function(xhr) {
                Swal.close();
                console.log('Error response:', xhr.responseJSON); // Debug log
                console.log('Status:', xhr.status); // Debug status
                
                if (xhr.status === 422) {
                    // Handle validation errors
                    const errors = xhr.responseJSON.errors || {};
                    let errorMessages = '';
                    
                    $.each(errors, function(key, value) {
                        const input = $(`#${key}`);
                        if (input.length > 0) {
                            input.addClass('is-invalid');
                            const feedback = input.siblings('.invalid-feedback');
                            if (feedback.length > 0) {
                                feedback.text(Array.isArray(value) ? value[0] : value);
                            }
                        }
                        errorMessages += (Array.isArray(value) ? value[0] : value) + '<br>';
                    });
                    
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal!',
                        html: errorMessages || xhr.responseJSON.message || 'Terjadi kesalahan validasi.',
                    });
                } else {
                    const errorMessage = xhr.responseJSON?.message || 'Terjadi kesalahan pada server. Silakan coba lagi.';
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: errorMessage,
                    });
                }
            },
            complete: function() {
                // Re-enable button
                submitButton.prop('disabled', false);
                buttonText.text('Simpan Perubahan');
                spinner.addClass('d-none');
            }
        });
    });
});
</script>
@endpush
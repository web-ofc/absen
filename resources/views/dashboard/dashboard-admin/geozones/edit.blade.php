@extends('layouts.master')

@section('content')
<div class="card p-5">
    <div class="row justify-content-center align-items-center">
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Edit Geozone: {{ $geozone->name }}</h2>
                <a href="{{ route('manage-geozones.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

            <form id="geozoneForm" method="POST" action="{{ route('manage-geozones.update', $geozone->id) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label">Nama Lokasi</label>
                    <input type="text" name="name" id="name" class="form-control" value="{{ $geozone->name }}" required>
                    <div class="invalid-feedback"></div>
                </div>

                <div class="mb-3">
                    <label for="latitude" class="form-label">Latitude</label>
                    <input type="text" name="latitude" id="latitude" class="form-control" value="{{ $geozone->latitude }}" required>
                    <small class="text-muted">Contoh: -6.2088</small>
                    <div class="invalid-feedback"></div>
                </div>

                <div class="mb-3">
                    <label for="longitude" class="form-label">Longitude</label>
                    <input type="text" name="longitude" id="longitude" class="form-control" value="{{ $geozone->longitude }}" required>
                    <small class="text-muted">Contoh: 106.8456</small>
                    <div class="invalid-feedback"></div>
                </div>

                <div class="mb-3">
                    <label for="radius" class="form-label">Radius (meter)</label>
                    <input type="number" name="radius" id="radius" class="form-control" value="{{ $geozone->radius }}" min="1" required>
                    <div class="invalid-feedback"></div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1" {{ $geozone->is_active ? 'checked' : '' }}>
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
    $('#geozoneForm').on('submit', function(e) {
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
            text: 'Sedang memperbarui data geozone...',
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
                        text: response.message || 'Geozone berhasil diperbarui.',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.href = "{{ route('manage-geozones.index') }}";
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
                let errorMessages = 'Terjadi kesalahan. Silakan coba lagi.';
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.message;
                    errorMessages = '';
                    $.each(errors, function(key, value) {
                        const input = $(`#${key}`);
                        input.addClass('is-invalid');
                        input.next('.invalid-feedback').text(value[0]);
                        errorMessages += value[0] + '<br>';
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
                buttonText.text('Simpan Perubahan');
                spinner.addClass('d-none');
            }
        });
    });
});
</script>
@endpush
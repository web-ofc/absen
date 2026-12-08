@extends('layouts.master')

@section('content')

<div class="card p-5">
    <div class="row justify-content-center align-items-center">
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                {{-- Diubah: Judul dan Route Kembali --}}
                <h2>Edit Jabatan: {{ $jabatan->nama_jabatan }}</h2>
                <a href="{{ route('manage-jabatan.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                </a>
            </div>

            {{-- Form tanpa enctype karena tidak ada file upload --}}
            <form id="jabatanForm" method="POST" action="{{ route('manage-jabatan.update', $jabatan->id) }}">
                @csrf
                @method('PUT') {{-- Wajib menggunakan method PUT untuk update --}}


                {{-- Kolom kode_jabatan --}}
                <div class="mb-3">
                    <label for="kode_jabatan" class="form-label">Kode Jabatan</label>
                    {{-- Pastikan nama input sesuai dengan nama kolom di DB/Controller, yaitu 'kode_jabatan' --}}
                    <input type="text" name="kode_jabatan" id="kode_jabatan" class="form-control" 
                           value="{{ old('kode_jabatan', $jabatan->kode_jabatan) }}" maxlength="20" required>
                    <div class="invalid-feedback"></div>
                </div>

                {{-- Kolom nama_jabatan --}}
                <div class="mb-3">
                    <label for="nama_jabatan" class="form-label">Nama Jabatan</label>
                    {{-- Pastikan nama input sesuai dengan nama kolom di DB/Controller, yaitu 'nama_jabatan' --}}
                    <input type="text" name="nama_jabatan" id="nama_jabatan" class="form-control" 
                           value="{{ old('nama_jabatan', $jabatan->nama_jabatan) }}" maxlength="150" required>
                    <div class="invalid-feedback"></div>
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
    // Inisialisasi Select2 untuk Metronic

    $('#jabatanForm').on('submit', function(e) {
        e.preventDefault();

        const form = $(this);
        const submitButton = $('#submitButton');
        const buttonText = $('#buttonText');
        const spinner = $('#spinner');

        // Tampilkan loading button
        submitButton.prop('disabled', true);
        buttonText.text('Menyimpan...');
        spinner.removeClass('d-none');

        // Tampilkan SweetAlert loading
        Swal.fire({
            title: 'Mohon Tunggu...',
            text: 'Sedang memperbarui data jabatan...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Hapus feedback validasi sebelumnya
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');

        // Gunakan .serialize() karena tidak ada file upload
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
                        text: response.message || 'Jabatan berhasil diperbarui.',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.href = "{{ route('manage-jabatan.index') }}";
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
                    // Laravel Validation Error
                    const errors = xhr.responseJSON.errors;
                    errorMessages = '';
                    $.each(errors, function(key, value) {
                        const input = $(`#${key}`);
                        
                        // Menambahkan kelas invalid pada input yang bermasalah
                        input.addClass('is-invalid');
                        // Menampilkan pesan error di bawah input
                        input.next('.invalid-feedback').text(value[0]);
                        
                        // Penanganan khusus untuk Select2
                        if (input.hasClass('select2-hidden-accessible')) {
                            input.next('.select2-container').find('.select2-selection').addClass('is-invalid');
                        }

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
                        text: 'Terjadi kesalahan pada server (Status: ' + xhr.status + '). Silakan coba lagi.',
                    });
                }
            },
            complete: function() {
                // Sembunyikan loading button
                submitButton.prop('disabled', false);
                buttonText.text('Simpan Perubahan');
                spinner.addClass('d-none');
            }
        });
    });
});
</script>
@endpush
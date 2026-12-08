@extends('layouts.master')

@section('content')
<div class="card p-5">
    <div class="row justify-content-center align-items-center">
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Edit Perusahaan: {{ $company->company_name }}</h2>
                <a href="{{ route('manage-companies.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

            {{-- Tambahkan 'enctype="multipart/form-data"' untuk mendukung upload file --}}
            <form id="companyForm" method="POST" action="{{ route('manage-companies.update', $company->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT') {{-- Wajib menggunakan method PUT untuk update --}}

                {{-- Kolom code --}}
                <div class="mb-3">
                    <label for="code" class="form-label">Kode Perusahaan</label>
                    <input type="text" name="code" id="code" class="form-control" value="{{ $company->code }}" maxlength="20" required>
                    <div class="invalid-feedback"></div>
                </div>

                {{-- Kolom company_name --}}
                <div class="mb-3">
                    <label for="company_name" class="form-label">Nama Perusahaan</label>
                    <input type="text" name="company_name" id="company_name" class="form-control" value="{{ $company->company_name }}" maxlength="150" required>
                    <div class="invalid-feedback"></div>
                </div>

                {{-- Kolom logo --}}
                <div class="mb-3">
                    <label for="logo" class="form-label">Logo Perusahaan (Opsional)</label>
                    <input class="form-control" type="file" id="logo" name="logo" accept="image/*">
                    <small class="text-muted">Biarkan kosong jika tidak ingin mengubah logo. Maksimal 2MB.</small>
                    <div class="invalid-feedback"></div>
                </div>

                {{-- Preview Logo yang ada --}}
                @if ($company->logo)
                    <div class="mb-3">
                        <label class="form-label">Logo Saat Ini</label>
                        {{-- Pastikan asset() atau Storage::url() Anda mengarah ke lokasi file yang benar --}}
                        <img src="{{ asset('storage/' . $company->logo) }}" alt="Logo Perusahaan" class="img-thumbnail" style="max-width: 150px; display: block;">
                    </div>
                @endif

                {{-- Preview TTD yang ada --}}
                @if ($company->ttd)
                    <div class="mb-3">
                        <label class="form-label">TTD Saat Ini</label>
                        <img src="{{ asset('storage/' . $company->ttd) }}" alt="TTD Perusahaan" class="img-thumbnail" style="max-width: 150px; display: block;">
                    </div>
                @endif

                {{-- Kolom ttd --}}
                <div class="mb-3">
                    <label for="ttd" class="form-label">TTD Perusahaan (Opsional)</label>
                    <input class="form-control" type="file" id="ttd" name="ttd" accept="image/*">
                    <small class="text-muted">Biarkan kosong jika tidak ingin mengubah ttd. Maksimal 2MB.</small>
                    <div class="invalid-feedback"></div>
                </div>

                {{-- Kolom nama_ttd_id dengan Select2 --}}
                <div class="mb-3">
                    <label for="nama_ttd_id" class="form-label required">Nama Penandatangan</label>
                    <select name="nama_ttd_id" id="nama_ttd_id" 
                            class="form-select form-select-solid @error('nama_ttd_id') is-invalid @enderror" 
                            data-control="select2" 
                            data-placeholder="Pilih Karyawan" required>
                        <option value="">-- Pilih Karyawan --</option>
                        @foreach($karyawans as $karyawan)
                            <option value="{{ $karyawan->id }}" 
                                {{ (old('nama_ttd_id', $company->nama_ttd_id ?? '') == $karyawan->id) ? 'selected' : '' }}>
                                {{ $karyawan->nama_lengkap }} ({{ $karyawan->nik }})
                            </option>
                        @endforeach
                    </select>
                    @error('nama_ttd_id')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Input hidden untuk jabatan --}}
                <input type="hidden" name="jabatan_ttd" id="jabatan_ttd" value="{{ old('jabatan_ttd', $company->jabatan_ttd ?? '') }}">

                <div class="mb-3">
                    <label class="form-label">Jabatan (Otomatis)</label>
                    <input type="text" id="jabatan_display" 
                        class="form-control @error('jabatan_ttd') is-invalid @enderror" 
                        value="{{ old('jabatan_ttd', $company->jabatan_ttd ?? '') }}" 
                        readonly placeholder="Pilih karyawan terlebih dahulu">
                    @error('jabatan_ttd')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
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
    // ✅ Inisialisasi Select2 untuk Nama TTD
    $('#nama_ttd_id').select2({
        placeholder: "Pilih Karyawan",
        allowClear: true,
        width: '100%'
    });

     $('#nama_ttd_id').on('select2:select', function (e) {
        const karyawanId = e.params.data.id;
        
        if (karyawanId) {
            // Ajax untuk ambil jabatan terakhir dari view
            $.ajax({
                url: `/get-karyawan-jabatan/${karyawanId}`, // Route ini perlu dibuat
                method: 'GET',
                success: function(response) {
                    $('#jabatan_ttd').val(response.jabatan);
                    $('#jabatan_display').val(response.jabatan);
                },
                error: function() {
                    $('#jabatan_ttd').val('');
                    $('#jabatan_display').val('Jabatan tidak ditemukan');
                }
            });
        }
    });

    $('#companyForm').on('submit', function(e) {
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
            text: 'Sedang memperbarui data perusahaan...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Hapus feedback validasi sebelumnya
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        // ✅ Hapus error select2
        $('.select2-container').removeClass('is-invalid');

        $.ajax({
            url: form.attr('action'),
            method: form.attr('method'),
            data: new FormData(this),
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                Swal.close();
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: response.message || 'Perusahaan berhasil diperbarui.',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.href = "{{ route('manage-companies.index') }}";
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
                    const errors = xhr.responseJSON.errors;
                    errorMessages = '';
                    $.each(errors, function(key, value) {
                        const input = $(`#${key}`);
                        
                        // ✅ Handle untuk Select2
                        if (key === 'nama_ttd_id') {
                            input.addClass('is-invalid');
                            input.next('.select2-container').addClass('is-invalid');
                            input.nextAll('.invalid-feedback').first().text(value[0]);
                        }
                        // Penanganan khusus untuk input file 'logo' dan 'ttd'
                        else if (key === 'logo' || key === 'ttd') {
                            input.addClass('is-invalid');
                            input.nextAll('.invalid-feedback').first().text(value[0]);
                        } else {
                            input.addClass('is-invalid');
                            input.next('.invalid-feedback').text(value[0]);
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
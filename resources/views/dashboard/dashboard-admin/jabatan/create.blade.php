@extends('layouts.master')

@section('content')

<div class="card p-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        {{-- Diubah: Judul dan Route Kembali --}}
        <h2>Tambah Data Jabatan Baru</h2>
        <a href="{{ route('manage-jabatan.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
        </a>
    </div>

    {{-- Form di sini akan menggunakan AJAX untuk submit --}}
    {{-- Diubah: ID Form dan Route Action --}}
    <form id="jabatan-form" method="POST" action="{{ route('manage-jabatan.store') }}">
        @csrf

        <div class="row">

            {{-- Kode Jabatan --}}
            <div class="col-md-6 mb-3">
                <label for="kode_jabatan" class="form-label">Kode Jabatan <span class="text-danger">*</span></label>
                <input type="text" name="kode_jabatan" id="kode_jabatan" class="form-control" placeholder="Contoh: MNG-IT" required>
                <div class="invalid-feedback"></div>
            </div>
        </div>
        
        <div class="row">
            {{-- Nama Jabatan --}}
            <div class="col-12 mb-3">
                <label for="nama_jabatan" class="form-label">Nama Jabatan <span class="text-danger">*</span></label>
                <input type="text" name="nama_jabatan" id="nama_jabatan" class="form-control" placeholder="Contoh: Manajer IT" required>
                <div class="invalid-feedback"></div>
            </div>
        </div>
        
        <button type="submit" class="btn btn-primary mt-3">
            <i class="fas fa-save"></i> Simpan Jabatan
        </button>
    </form>
</div>
@endsection

@push('scripts')
{{-- Asumsi Anda sudah memuat SweetAlert dan jQuery --}}
<script>
    $(document).ready(function() {
        // Inisialisasi Select2 untuk dropdown (jika digunakan)

        // Event listener untuk form submit via AJAX
        $('#jabatan-form').on('submit', function(e) {
            e.preventDefault();

            // Clear previous errors
            $('.invalid-feedback').text('');
            $('.form-control').removeClass('is-invalid');
            $('.form-select').removeClass('is-invalid');
            
            Swal.fire({
                title: 'Sedang menyimpan...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading()
                }
            });

            $.ajax({
                url: $(this).attr('action'),
                method: $(this).attr('method'),
                data: $(this).serialize(), 
                dataType: 'json',
                success: function(response) {
                    Swal.close();
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            // Redirect ke halaman index setelah sukses
                            window.location.href = "{{ route('manage-jabatan.index') }}"; 
                        });
                    } else {
                        // Ini menangkap response error 500 dari Controller (yang Anda definisikan di try-catch)
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: response.message,
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function(xhr) {
                    Swal.close();
                    if (xhr.status === 422) {
                        // Error Validasi Laravel (status 422)
                        const errors = xhr.responseJSON.errors;
                        
                        // Tampilkan error di bawah field yang bermasalah
                        $.each(errors, function(key, value) {
                            const inputElement = $(`#${key}`);
                            
                            // Perbaikan 1: Gunakan .addClass('is-invalid') pada elemen input
                            // Jika elemen Select2, kita perlu memberi class pada elemen SELECT aslinya
                            inputElement.addClass('is-invalid');

                            // Perbaikan 2: Tampilkan pesan error
                            // Gunakan .next('.invalid-feedback') untuk menampilkan pesan
                            inputElement.next('.invalid-feedback').text(value[0]);

                            // Jika menggunakan Select2, Anda mungkin perlu membersihkan Select2 wrapper-nya juga
                            // Misalnya, jika Select2 membuat elemen di dekatnya
                            if (inputElement.hasClass('select2')) {
                                // Menambahkan kelas error ke Select2 container untuk styling
                                inputElement.next('.select2-container').find('.select2-selection').addClass('is-invalid-select2');
                            }
                        });
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Validasi!',
                            text: 'Mohon periksa kembali input Anda.',
                            confirmButtonText: 'OK'
                        });

                    } else {
                        // Error server lainnya (misalnya 500 internal server error)
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Terjadi kesalahan pada server. Silakan coba lagi. (Status: ' + xhr.status + ')',
                            confirmButtonText: 'OK'
                        });
                    }
                }
            });
        });
    });
    // Jika Anda menggunakan Select2, tambahkan sedikit CSS untuk styling error pada Select2
    // Ini bersifat opsional dan tergantung pada styling framework Anda (Bootstrap/lainnya)
    /*
    // Contoh styling dasar (Anda mungkin perlu menyesuaikan ini di file CSS Anda)
    // Jika Anda ingin menempatkannya langsung di sini:
    $('head').append('<style>.is-invalid-select2 { border-color: #dc3545 !important; }</style>');
    */
</script>
@endpush
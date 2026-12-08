@extends('layouts.master')

@section('title', 'Tambah Karyawan')

@section('content')
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
            <!--begin::Page title-->
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">Tambah Karyawan</h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Dashboard</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('manage-karyawan.index') }}" class="text-muted text-hover-primary">Karyawan</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Tambah</li>
                </ul>
            </div>
            <!--end::Page title-->
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-fluid">
            <form action="{{ route('manage-karyawan.store') }}" method="POST" enctype="multipart/form-data" id="kt_form_karyawan">
                @csrf
                
                <!--begin::Card - Data Pribadi-->
                <div class="card mb-5">
                    <div class="card-header">
                        <div class="card-title">
                            <h3>Data Pribadi</h3>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-6">
                           

                            <!--begin::Join Date-->
                            <div class="col-lg-3 mb-4">
                                <label class="form-label required">Join Date</label>
                                <input type="date" name="join_date" class="form-control @error('join_date') is-invalid @enderror" value="{{ old('join_date') }}">
                                @error('join_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Join Date-->

                            <!--begin::Start Date Cuti-->
                            <div class="col-lg-3 mb-4">
                                <label class="form-label">Start Date Cuti</label>
                                <input type="date" name="start_date_cuti" class="form-control @error('start_date_cuti') is-invalid @enderror" value="{{ old('start_date_cuti') }}">
                                <div class="form-text text-muted fs-8">Diisi khusus PKWT/PKWTT sebagai patokan cuti</div>
                                @error('start_date_cuti')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Start Date Cuti-->

                            <!--begin::Nama Lengkap-->
                            <div class="col-lg-3 mb-4">
                                <label class="form-label required">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" class="form-control @error('nama_lengkap') is-invalid @enderror" placeholder="Masukkan nama lengkap" value="{{ old('nama_lengkap') }}" required>
                                @error('nama_lengkap')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Nama Lengkap-->

                            <!--begin::Jenis Kelamin-->
                            <div class="col-lg-3 mb-4">
                                <label class="form-label required">Jenis Kelamin</label>
                                <select name="jenis_kelamin" class="form-select @error('jenis_kelamin') is-invalid @enderror" data-control="select2" required>
                                    <option value="">Pilih jenis kelamin</option>
                                    <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki</option>
                                    <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan</option>
                                </select>
                                @error('jenis_kelamin')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Jenis Kelamin-->
                        </div>

                        <div class="row mb-6">
                            <!--begin::Atasan-->
                            <div class="col-lg-4 mb-4">
                                <label class="form-label">Atasan</label>
                                <select name="atasan_id" class="form-select @error('atasan_id') is-invalid @enderror" data-control="select2">
                                    <option value="">-- Pilih Atasan --</option>
                                    @foreach ($atasans as $atasan)
                                        <option value="{{ $atasan->id }}" {{ old('atasan_id') == $atasan->id ? 'selected' : '' }}>
                                            {{ $atasan->nama_lengkap }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('atasan_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Atasan-->

                            <!--begin::Tempat Lahir-->
                            <div class="col-lg-4 mb-4">
                                <label class="form-label">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" class="form-control @error('tempat_lahir') is-invalid @enderror" placeholder="Contoh: Jakarta" value="{{ old('tempat_lahir') }}">
                                @error('tempat_lahir')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Tempat Lahir-->

                            <!--begin::Tanggal Lahir-->
                            <div class="col-lg-4 mb-4">
                                <label class="form-label">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" class="form-control @error('tanggal_lahir') is-invalid @enderror" value="{{ old('tanggal_lahir') }}">
                                @error('tanggal_lahir')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Tanggal Lahir-->
                        </div>

                        <div class="row mb-6">
                            <!--begin::No KTP-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label required">No KTP</label>
                                <input type="text" name="no_ktp" class="form-control @error('no_ktp') is-invalid @enderror" placeholder="Masukkan nomor KTP (16 digit)" value="{{ old('no_ktp') }}" maxlength="16" required>
                                @error('no_ktp')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::No KTP-->

                            <!--begin::Email Pribadi-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">Email Pribadi</label>
                                <input type="email" name="email_pribadi" class="form-control @error('email_pribadi') is-invalid @enderror" placeholder="email@example.com" value="{{ old('email_pribadi') }}">
                                @error('email_pribadi')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Email Pribadi-->
                        </div>

                        <div class="row mb-6">
                            <!--begin::Telepon Pribadi-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">Telepon Pribadi</label>
                                <input type="text" name="telp_pribadi" class="form-control @error('telp_pribadi') is-invalid @enderror" placeholder="08xxxxxxxxxx" value="{{ old('telp_pribadi') }}">
                                @error('telp_pribadi')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Telepon Pribadi-->

                            <!--begin::Status Pernikahan-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label required">Status Pernikahan</label>
                                <select name="status_pernikahan" class="form-select @error('status_pernikahan') is-invalid @enderror" data-control="select2" data-placeholder="Pilih status pernikahan" required>
                                    <option value="">Pilih status pernikahan</option>
                                    <option value="belum menikah" {{ old('status_pernikahan') == 'belum menikah' ? 'selected' : '' }}>Belum Menikah</option>
                                    <option value="menikah" {{ old('status_pernikahan') == 'menikah' ? 'selected' : '' }}>Menikah</option>
                                    <option value="janda/duda" {{ old('status_pernikahan') == 'janda/duda' ? 'selected' : '' }}>Janda/Duda</option>
                                </select>
                                @error('status_pernikahan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Status Pernikahan-->
                        </div>

                        <div class="row mb-6">
                            <!--begin::Alamat-->
                            <div class="col-lg-12 mb-4">
                                <label class="form-label">Alamat</label>
                                <textarea name="alamat" class="form-control @error('alamat') is-invalid @enderror" rows="3" placeholder="Masukkan alamat lengkap">{{ old('alamat') }}</textarea>
                                @error('alamat')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Alamat-->
                        </div>

                        <div class="row mb-6">
                            <!--begin::Alamat Tinggal Orang Tua-->
                            <div class="col-lg-12 mb-4">
                                <label class="form-label">Alamat Tinggal Orang Tua</label>
                                <textarea name="alamat_tinggal_ortu" class="form-control @error('alamat_tinggal_ortu') is-invalid @enderror" rows="3" placeholder="Masukkan alamat tinggal orang tua">{{ old('alamat_tinggal_ortu') }}</textarea>
                                @error('alamat_tinggal_ortu')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Alamat Tinggal Orang Tua-->
                        </div>

                        <div class="row mb-6">
                            <!--begin::Agama-->
                            <div class="col-lg-4 mb-4">
                                <label class="form-label">Agama</label>
                                <select name="agama" class="form-select @error('agama') is-invalid @enderror" data-control="select2" data-placeholder="Pilih agama">
                                    <option value="">Pilih agama</option>
                                    <option value="Islam" {{ old('agama') == 'Islam' ? 'selected' : '' }}>Islam</option>
                                    <option value="Kristen" {{ old('agama') == 'Kristen' ? 'selected' : '' }}>Kristen</option>
                                    <option value="Katolik" {{ old('agama') == 'Katolik' ? 'selected' : '' }}>Katolik</option>
                                    <option value="Hindu" {{ old('agama') == 'Hindu' ? 'selected' : '' }}>Hindu</option>
                                    <option value="Buddha" {{ old('agama') == 'Buddha' ? 'selected' : '' }}>Buddha</option>
                                    <option value="Konghucu" {{ old('agama') == 'Konghucu' ? 'selected' : '' }}>Konghucu</option>
                                    <option value="Lainnya" {{ old('agama') == 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                                </select>
                                @error('agama')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Agama-->

                            <!--begin::Golongan Darah-->
                           <div class="col-lg-4 mb-4">
                                <label class="form-label">Golongan Darah</label>
                                <select name="gol_darah" class="form-select @error('gol_darah') is-invalid @enderror" data-control="select2" data-placeholder="Pilih golongan darah">
                                    <option value="">Pilih golongan darah</option>
                                    @foreach(['A','B','AB','O','A+','A-','B+','B-','AB+','AB-','O+','O-'] as $gol)
                                        <option value="{{ $gol }}" {{ old('gol_darah', $karyawan->gol_darah ?? '') == $gol ? 'selected' : '' }}>
                                            {{ $gol }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('gol_darah')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!--end::Golongan Darah-->

                            <!--begin::Kewarganegaraan-->
                            <div class="col-lg-4 mb-4">
                                <label class="form-label">Kewarganegaraan</label>
                                <input type="text" name="kewarganegaraan" class="form-control @error('kewarganegaraan') is-invalid @enderror" placeholder="Indonesia" value="{{ old('kewarganegaraan', 'Indonesia') }}">
                                @error('kewarganegaraan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Kewarganegaraan-->
                        </div>

                        <div class="row mb-6">
                            <!--begin::Hobby-->
                            <div class="col-lg-12 mb-4">
                                <label class="form-label">Hobby</label>
                                <input type="text" name="hobby" class="form-control @error('hobby') is-invalid @enderror" placeholder="Masukkan hobby" value="{{ old('hobby') }}">
                                @error('hobby')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Hobby-->
                        </div>
                    </div>
                </div>
                <!--end::Card - Data Pribadi-->

                <!--begin::Card - Data Bank-->
                <div class="card mb-5">
                    <div class="card-header">
                        <div class="card-title">
                            <h3>Informasi Bank</h3>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-6">
                            <!--begin::Nama Bank-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">Nama Bank</label>
                                <input type="text" name="nama_bank" class="form-control @error('nama_bank') is-invalid @enderror" placeholder="Contoh: Bank BCA" value="{{ old('nama_bank') }}">
                                @error('nama_bank')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::Nama Bank-->

                            <!--begin::No Rekening-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">No Rekening</label>
                                <input type="text" name="no_rek" class="form-control @error('no_rek') is-invalid @enderror" placeholder="Masukkan nomor rekening" value="{{ old('no_rek') }}">
                                @error('no_rek')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::No Rekening-->

                            <!--begin::No NPWP-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">No NPWP</label>
                                <input type="text" name="no_npwp" class="form-control @error('no_npwp') is-invalid @enderror" placeholder="Masukkan nomor NPWP (15 digit)" value="{{ old('no_npwp') }}" maxlength="15">
                                @error('no_npwp')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::No NPWP-->
                        </div>
                    </div>
                </div>
                <!--end::Card - Data Bank-->

                <!--begin::Card - Dokumen-->
                <div class="card mb-5">
                    <div class="card-header">
                        <div class="card-title">
                            <h3>Upload Dokumen</h3>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info d-flex align-items-center mb-6">
                            <i class="ki-duotone ki-information-5 fs-2x text-info me-4">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                            <div class="d-flex flex-column">
                                <span>Format file yang diperbolehkan: PDF, JPG, JPEG, PNG</span>
                                <span>Ukuran maksimal: 2 MB per file</span>
                            </div>
                        </div>

                        <div class="row mb-6">
                            <!--begin::File NPWP-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">File NPWP</label>
                                <input type="file" name="file_npwp" class="form-control @error('file_npwp') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                                @error('file_npwp')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::File NPWP-->

                            <!--begin::File SKCK-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">File SKCK</label>
                                <input type="file" name="file_skck" class="form-control @error('file_skck') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                                @error('file_skck')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::File SKCK-->
                        </div>

                        <div class="row mb-6">
                            <!--begin::File KTP-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">File KTP</label>
                                <input type="file" name="file_ktp" class="form-control @error('file_ktp') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                                @error('file_ktp')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::File KTP-->

                            <!--begin::File KK-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">File Kartu Keluarga (KK)</label>
                                <input type="file" name="file_kk" class="form-control @error('file_kk') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                                @error('file_kk')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::File KK-->
                        </div>

                        <div class="row mb-6">
                            <!--begin::File Ijazah-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">File Ijazah</label>
                                <input type="file" name="file_ijazah" class="form-control @error('file_ijazah') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                                @error('file_ijazah')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::File Ijazah-->

                            <!--begin::File Pas Foto-->
                            <div class="col-lg-6 mb-4">
                                <label class="form-label">Pas Foto</label>
                                <input type="file" name="file_pas_foto" class="form-control @error('file_pas_foto') is-invalid @enderror" accept=".jpg,.jpeg,.png">
                                @error('file_pas_foto')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <!--end::File Pas Foto-->
                        </div>
                    </div>
                </div>
                <!--end::Card - Dokumen-->

                <!--begin::Actions-->
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-end">
                            <a href="{{ route('manage-karyawan.index') }}" class="btn btn-light me-3">Batal</a>
                            <button type="submit" class="btn btn-primary">
                                <span class="indicator-label">Simpan</span>
                                <span class="indicator-progress">Menyimpan...
                                    <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
                <!--end::Actions-->
            </form>
        </div>
    </div>
    <!--end::Content-->
</div>
<!--end::Content wrapper-->
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize Select2
    $('[data-control="select2"]').select2();

    // Form validation and submit handler
    $('#kt_form_karyawan').on('submit', function() {
        var submitButton = $(this).find('button[type="submit"]');
        submitButton.attr('data-kt-indicator', 'on');
        submitButton.prop('disabled', true);
    });

    // No KTP validation - only numbers and max 16 digits
    $('input[name="no_ktp"]').on('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 16);
    });


    // Telepon validation - only numbers
    $('input[name="telp_pribadi"]').on('input', function() {
        this.value = this.value.replace(/[^0-9+]/g, '');
    });
});
</script>
@endpush
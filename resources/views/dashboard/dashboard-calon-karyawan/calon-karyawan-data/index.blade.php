@extends('layouts.master')

@section('content')

<style>
.upload-area {
    position: relative;
}

.upload-input {
    display: none;
}

.upload-dropzone {
    border: 2px dashed #E4E6EF;
    border-radius: 0.625rem;
    padding: 2rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background-color: #F9F9F9;
}

.upload-dropzone:hover {
    border-color: #009EF7;
    background-color: #F1FAFF;
}

.upload-dropzone.dragover {
    border-color: #009EF7;
    background-color: #F1FAFF;
    transform: scale(1.02);
}

.upload-dropzone .dz-message {
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0;
}

.file-preview-container {
    margin-top: 1rem;
}

.remove-file {
    position: absolute;
    right: 1rem;
}

.img-preview {
    border-radius: 0.425rem;
}
</style>

<div class="container-xxl">
    <div class="card shadow-sm">
        <div class="card-body">
            {{-- ✅ TAMBAH INI: Global Error Messages --}}
            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center p-5 mb-10">
                    <i class="ki-duotone ki-shield-cross fs-2hx text-danger me-4">
                        <span class="path1"></span>
                        <span class="path2"></span>
                        <span class="path3"></span>
                    </i>
                    <div class="d-flex flex-column">
                        <h4 class="mb-1 text-danger">Terdapat kesalahan pada form!</h4>
                        <span>Silakan periksa kembali data yang Anda masukkan:</span>
                        <ul class="mt-3 mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            {{-- END Error Messages --}}
            {{-- Progress Stepper --}}
            <div class="stepper stepper-pills stepper-column d-flex flex-column flex-xl-row flex-row-fluid gap-10" id="kt_stepper">
                {{-- Sidebar Progress --}}
                <div class="card d-flex justify-content-center justify-content-xl-start flex-row-auto w-100 w-xl-300px w-xxl-400px">
                    <div class="card-body px-6 px-lg-10 px-xxl-15 py-20">
                        <div class="stepper-nav">
                            {{-- Step 1 --}}
                            <div class="stepper-item current" data-kt-stepper-element="nav">
                                <div class="stepper-wrapper">
                                    <div class="stepper-icon w-40px h-40px">
                                        <i class="stepper-check fas fa-check"></i>
                                        <span class="stepper-number">1</span>
                                    </div>
                                    <div class="stepper-label">
                                        <h3 class="stepper-title">Data Pribadi</h3>
                                        <div class="stepper-desc fw-semibold">Biodata & Kontak</div>
                                    </div>
                                </div>
                                <div class="stepper-line h-40px"></div>
                            </div>

                            {{-- Step 2 --}}
                            <div class="stepper-item" data-kt-stepper-element="nav">
                                <div class="stepper-wrapper">
                                    <div class="stepper-icon w-40px h-40px">
                                        <i class="stepper-check fas fa-check"></i>
                                        <span class="stepper-number">2</span>
                                    </div>
                                    <div class="stepper-label">
                                        <h3 class="stepper-title">Identitas</h3>
                                        <div class="stepper-desc fw-semibold">KTP, NPWP</div>
                                    </div>
                                </div>
                                <div class="stepper-line h-40px"></div>
                            </div>

                            {{-- Step 3 --}}
                            <div class="stepper-item" data-kt-stepper-element="nav">
                                <div class="stepper-wrapper">
                                    <div class="stepper-icon w-40px h-40px">
                                        <i class="stepper-check fas fa-check"></i>
                                        <span class="stepper-number">3</span>
                                    </div>
                                    <div class="stepper-label">
                                        <h3 class="stepper-title">Informasi Bank</h3>
                                        <div class="stepper-desc fw-semibold">Rekening gaji</div>
                                    </div>
                                </div>
                                <div class="stepper-line h-40px"></div>
                            </div>

                            {{-- Step 4 --}}
                            <div class="stepper-item" data-kt-stepper-element="nav">
                                <div class="stepper-wrapper">
                                    <div class="stepper-icon w-40px h-40px">
                                        <i class="stepper-check fas fa-check"></i>
                                        <span class="stepper-number">4</span>
                                    </div>
                                    <div class="stepper-label">
                                        <h3 class="stepper-title">Upload Dokumen</h3>
                                        <div class="stepper-desc fw-semibold">Berkas persyaratan</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Form Content --}}
                <div class="card d-flex flex-row-fluid flex-center">
                    <form class="card-body py-20 w-100 mw-xl-700px px-9" action="{{ route('manage-calonkaryawan.store') }}" method="POST" enctype="multipart/form-data" id="kt_stepper_form">
                        @csrf
                        {{-- Record yang diedit ditentukan di server (users.karyawan_id / created_by_id), tidak lewat input hidden --}}

                        @if($isKaryawan ?? false)
                            <div class="notice d-flex bg-light-primary rounded border-primary border border-dashed p-6 mb-10">
                                <i class="ki-duotone ki-profile-user fs-2tx text-primary me-4">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                </i>
                                <div class="fw-semibold">
                                    <h4 class="text-gray-900 fw-bold mb-1">Anda sudah terdaftar sebagai karyawan</h4>
                                    <div class="fs-6 text-gray-700">
                                        Form ini menampilkan data karyawan Anda. Perubahan yang disimpan akan
                                        <b>memperbarui data karyawan tersebut</b>, bukan membuat data baru.
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Step 1: Data Pribadi & Kontak --}}
                        <div class="current" data-kt-stepper-element="content">
                            <div class="w-100">
                                <div class="pb-10 pb-lg-15">
                                    <h2 class="fw-bold text-dark">Data Pribadi & Kontak</h2>
                                    <div class="text-muted fw-semibold fs-6">Lengkapi biodata dan informasi kontak Anda</div>
                                </div>

                                <div class="mb-10 fv-row">
                                    <label class="form-label required">Nama Lengkap</label>
                                    <input type="text" class="form-control form-control-lg form-control-solid @error('nama_lengkap') is-invalid @enderror" 
                                           name="nama_lengkap" value="{{ old('nama_lengkap', $calonKaryawan->nama_lengkap ?? '') }}" 
                                           placeholder="Masukkan nama lengkap"/>
                                    @error('nama_lengkap')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row mb-10">
                                    <div class="col-md-6 fv-row">
                                        <label class="form-label">Email Pribadi</label>
                                        <input type="email" class="form-control form-control-lg form-control-solid @error('email_pribadi') is-invalid @enderror" 
                                               name="email_pribadi" value="{{ old('email_pribadi', $calonKaryawan->email_pribadi ?? '') }}" 
                                               placeholder="email@example.com"/>
                                        @error('email_pribadi')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 fv-row">
                                        <label class="form-label">Nomor Telepon Pribadi</label>
                                        <input type="text" class="form-control form-control-lg form-control-solid" 
                                               name="telp_pribadi" value="{{ old('telp_pribadi', $calonKaryawan->telp_pribadi ?? '') }}" 
                                               placeholder="08123456789"/>
                                    </div>
                                </div>

                                {{-- Tempat & Tanggal Lahir Terpisah --}}
                                <div class="row mb-10">
                                    <div class="col-md-6 fv-row">
                                        <label class="form-label">Tempat Lahir</label>
                                        <input type="text" class="form-control form-control-lg form-control-solid" 
                                               name="tempat_lahir" 
                                               value="{{ old('tempat_lahir', $calonKaryawan && $calonKaryawan->tempat_tanggal_lahir ? (strpos($calonKaryawan->tempat_tanggal_lahir, ', ') !== false ? explode(', ', $calonKaryawan->tempat_tanggal_lahir)[0] : '') : '') }}" 
                                               placeholder="Jakarta"/>
                                    </div>
                                    <div class="col-md-6 fv-row">
                                        <label class="form-label">Tanggal Lahir</label>
                                        <input type="date" class="form-control form-control-lg form-control-solid" 
                                               name="tanggal_lahir" 
                                               value="{{ old('tanggal_lahir', $calonKaryawan && $calonKaryawan->tempat_tanggal_lahir && strpos($calonKaryawan->tempat_tanggal_lahir, ', ') !== false ? explode(', ', $calonKaryawan->tempat_tanggal_lahir)[1] : '') }}"/>
                                    </div>
                                </div>

                                <div class="row mb-10">
                                    <div class="col-md-6 fv-row">
                                        <label class="form-label">Jenis Kelamin</label>
                                        <select class="form-select form-select-lg form-select-solid" name="jenis_kelamin">
                                            <option value="">Pilih Jenis Kelamin</option>
                                            <option value="L" {{ old('jenis_kelamin', $calonKaryawan->jenis_kelamin ?? '') == 'L' ? 'selected' : '' }}>Laki-laki</option>
                                            <option value="P" {{ old('jenis_kelamin', $calonKaryawan->jenis_kelamin ?? '') == 'P' ? 'selected' : '' }}>Perempuan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 fv-row">
                                        <label class="form-label">Agama</label>
                                        <select class="form-select form-select-lg form-select-solid" name="agama">
                                            <option value="">Pilih Agama</option>
                                            @foreach(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'] as $agama)
                                                <option value="{{ $agama }}" {{ old('agama', $calonKaryawan->agama ?? '') == $agama ? 'selected' : '' }}>{{ $agama }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-10">
                                   <div class="col-md-6 fv-row">
                                        <label class="form-label">Golongan Darah</label>
                                        <select class="form-select form-select-lg form-select-solid" name="gol_darah">
                                            <option value="">Pilih Golongan Darah</option>
                                            @foreach(['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $gol)
                                                <option value="{{ $gol }}" {{ old('gol_darah', $calonKaryawan->gol_darah ?? '') == $gol ? 'selected' : '' }}>
                                                    {{ $gol }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6 fv-row">
                                        <label class="form-label required">Status Pernikahan</label>
                                        <select class="form-select form-select-lg form-select-solid @error('status_pernikahan') is-invalid @enderror" name="status_pernikahan">
                                            <option value="">Pilih Status</option>
                                            @foreach(['belum menikah', 'menikah', 'janda/duda'] as $status)
                                                <option value="{{ $status }}" {{ old('status_pernikahan', $calonKaryawan->status_pernikahan ?? '') == $status ? 'selected' : '' }}>{{ ucwords($status) }}</option>
                                            @endforeach
                                        </select>
                                        @error('status_pernikahan')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row mb-10">
                                    <div class="col-md-6 fv-row">
                                        <label class="form-label">Kewarganegaraan</label>
                                        <input type="text" class="form-control form-control-lg form-control-solid" 
                                               name="kewarganegaraan" value="{{ old('kewarganegaraan', $calonKaryawan->kewarganegaraan ?? 'Indonesia') }}" 
                                               placeholder="Indonesia"/>
                                    </div>
                                    <div class="col-md-6 fv-row">
                                        <label class="form-label">Hobby</label>
                                        <input type="text" class="form-control form-control-lg form-control-solid" 
                                               name="hobby" value="{{ old('hobby', $calonKaryawan->hobby ?? '') }}" 
                                               placeholder="Membaca, Olahraga, dll"/>
                                    </div>
                                </div>

                                <div class="separator separator-dashed my-10"></div>

                                <div class="mb-10 fv-row">
                                    <label class="form-label">Alamat Lengkap</label>
                                    <textarea class="form-control form-control-lg form-control-solid" name="alamat" rows="3" placeholder="Jalan, RT/RW, Kelurahan, Kecamatan">{{ old('alamat', $calonKaryawan->alamat ?? '') }}</textarea>
                                </div>

                                <div class="mb-10 fv-row">
                                    <label class="form-label">Alamat Tinggal Orang Tua</label>
                                    <textarea class="form-control form-control-lg form-control-solid" name="alamat_tinggal_ortu" rows="3" placeholder="Alamat lengkap orang tua">{{ old('alamat_tinggal_ortu', $calonKaryawan->alamat_tinggal_ortu ?? '') }}</textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Step 2: Identitas --}}
                        <div class="" data-kt-stepper-element="content">
                            <div class="w-100">
                                <div class="pb-10 pb-lg-15">
                                    <h2 class="fw-bold text-dark">Identitas</h2>
                                    <div class="text-muted fw-semibold fs-6">Data KTP, NPWP</div>
                                </div>

                                <div class="mb-10 fv-row">
                                    <label class="form-label required">Nomor KTP (16 Digit)</label>
                                    <input type="text" class="form-control form-control-lg form-control-solid @error('no_ktp') is-invalid @enderror" 
                                           name="no_ktp" value="{{ old('no_ktp', $calonKaryawan->no_ktp ?? '') }}" 
                                           placeholder="3201234567891234" maxlength="16"/>
                                    @error('no_ktp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-10 fv-row">
                                    <label class="form-label required">Nomor NPWP</label>
                                    <input type="text" class="form-control form-control-lg form-control-solid @error('no_npwp') is-invalid @enderror" 
                                           name="no_npwp" value="{{ old('no_npwp', $calonKaryawan->no_npwp ?? '') }}" 
                                           placeholder="12.345.678.9-012.345"/>
                                    @error('no_npwp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Step 3: Informasi Bank --}}
                        <div class="" data-kt-stepper-element="content">
                            <div class="w-100">
                                <div class="pb-10 pb-lg-15">
                                    <h2 class="fw-bold text-dark">Informasi Bank</h2>
                                    <div class="text-muted fw-semibold fs-6">Data rekening untuk gaji</div>
                                </div>

                                <div class="mb-10 fv-row">
                                    <label class="form-label">Nama Bank</label>
                                    <input type="text" class="form-control form-control-lg form-control-solid" 
                                           name="nama_bank" value="{{ old('nama_bank', $calonKaryawan->nama_bank ?? '') }}" 
                                           placeholder="BCA, Mandiri, BNI, dll"/>
                                </div>

                                <div class="mb-10 fv-row">
                                    <label class="form-label">Nomor Rekening</label>
                                    <input type="text" class="form-control form-control-lg form-control-solid" 
                                           name="no_rek" value="{{ old('no_rek', $calonKaryawan->no_rek ?? '') }}" 
                                           placeholder="1234567890"/>
                                </div>

                            </div>
                        </div>

                        {{-- Step 4: Upload Dokumen --}}
                        <div class="" data-kt-stepper-element="content">
                            <div class="w-100">
                                <div class="pb-10 pb-lg-15">
                                    <h2 class="fw-bold text-dark">Upload Dokumen</h2>
                                    <div class="text-muted fw-semibold fs-6">Upload berkas persyaratan (PDF/JPG/PNG, Max 2MB per file)</div>
                                </div>

                                {{-- File NPWP --}}
                                <div class="mb-10">
                                    <label class="form-label fw-bold">File NPWP</label>
                                    <div class="upload-area" data-upload-type="file_npwp">
                                        <input type="file" class="upload-input" name="file_npwp" accept=".pdf,.jpg,.jpeg,.png" id="file_npwp">
                                        
                                        <div class="upload-dropzone" data-dropzone="file_npwp">
                                            <div class="dz-message">
                                                <i class="ki-duotone ki-file-up fs-3x text-primary">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="ms-4">
                                                    <h3 class="fs-5 fw-bold text-gray-900 mb-1">Drop file di sini atau klik untuk upload</h3>
                                                    <span class="fs-7 fw-semibold text-gray-400">File NPWP (PDF, JPG, PNG)</span>
                                                </div>
                                            </div>
                                        </div>

                                        @if($calonKaryawan && $calonKaryawan->file_npwp)
                                        <div class="uploaded-file-preview">
                                            <div class="d-flex align-items-center bg-light-success rounded p-5">
                                                <i class="ki-duotone ki-check-circle fs-2x text-success me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="flex-grow-1">
                                                    <a href="{{ Storage::url($calonKaryawan->file_npwp) }}" target="_blank" class="text-gray-800 text-hover-primary fw-bold fs-6">
                                                        File NPWP saat ini
                                                    </a>
                                                    <div class="text-muted fs-7">Klik untuk melihat</div>
                                                </div>
                                                <a href="{{ Storage::url($calonKaryawan->file_npwp) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                    <i class="ki-duotone ki-eye fs-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                            </div>
                                        </div>
                                        @endif

                                        <div class="file-preview-container" style="display: none;">
                                            <div class="d-flex align-items-center bg-light rounded p-5 position-relative">
                                                <div class="symbol symbol-50px me-4">
                                                    <i class="ki-duotone ki-file fs-2x text-primary">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="file-name fw-bold text-gray-800 fs-6"></div>
                                                    <div class="file-size text-muted fs-7"></div>
                                                    <div class="progress h-6px mt-2" style="display: none;">
                                                        <div class="progress-bar bg-success" role="progressbar"></div>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-icon btn-light-danger remove-file">
                                                    <i class="ki-duotone ki-cross fs-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- File SKCK --}}
                                <div class="mb-10">
                                    <label class="form-label fw-bold">File SKCK</label>
                                    <div class="upload-area" data-upload-type="file_skck">
                                        <input type="file" class="upload-input" name="file_skck" accept=".pdf,.jpg,.jpeg,.png" id="file_skck">
                                        
                                        <div class="upload-dropzone" data-dropzone="file_skck">
                                            <div class="dz-message">
                                                <i class="ki-duotone ki-file-up fs-3x text-primary">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="ms-4">
                                                    <h3 class="fs-5 fw-bold text-gray-900 mb-1">Drop file di sini atau klik untuk upload</h3>
                                                    <span class="fs-7 fw-semibold text-gray-400">File SKCK (PDF, JPG, PNG)</span>
                                                </div>
                                            </div>
                                        </div>

                                        @if($calonKaryawan && $calonKaryawan->file_skck)
                                        <div class="uploaded-file-preview">
                                            <div class="d-flex align-items-center bg-light-success rounded p-5">
                                                <i class="ki-duotone ki-check-circle fs-2x text-success me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="flex-grow-1">
                                                    <a href="{{ Storage::url($calonKaryawan->file_skck) }}" target="_blank" class="text-gray-800 text-hover-primary fw-bold fs-6">
                                                        File SKCK saat ini
                                                    </a>
                                                    <div class="text-muted fs-7">Klik untuk melihat</div>
                                                </div>
                                                <a href="{{ Storage::url($calonKaryawan->file_skck) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                    <i class="ki-duotone ki-eye fs-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                            </div>
                                        </div>
                                        @endif

                                        <div class="file-preview-container" style="display: none;">
                                            <div class="d-flex align-items-center bg-light rounded p-5 position-relative">
                                                <div class="symbol symbol-50px me-4">
                                                    <i class="ki-duotone ki-file fs-2x text-primary">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="file-name fw-bold text-gray-800 fs-6"></div>
                                                    <div class="file-size text-muted fs-7"></div>
                                                    <div class="progress h-6px mt-2" style="display: none;">
                                                        <div class="progress-bar bg-success" role="progressbar"></div>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-icon btn-light-danger remove-file">
                                                    <i class="ki-duotone ki-cross fs-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- File KTP --}}
                                <div class="mb-10">
                                    <label class="form-label fw-bold">File KTP</label>
                                    <div class="upload-area" data-upload-type="file_ktp">
                                        <input type="file" class="upload-input" name="file_ktp" accept=".pdf,.jpg,.jpeg,.png" id="file_ktp">
                                        
                                        <div class="upload-dropzone" data-dropzone="file_ktp">
                                            <div class="dz-message">
                                                <i class="ki-duotone ki-file-up fs-3x text-primary">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="ms-4">
                                                    <h3 class="fs-5 fw-bold text-gray-900 mb-1">Drop file di sini atau klik untuk upload</h3>
                                                    <span class="fs-7 fw-semibold text-gray-400">File KTP (PDF, JPG, PNG)</span>
                                                </div>
                                            </div>
                                        </div>

                                        @if($calonKaryawan && $calonKaryawan->file_ktp)
                                        <div class="uploaded-file-preview">
                                            <div class="d-flex align-items-center bg-light-success rounded p-5">
                                                <i class="ki-duotone ki-check-circle fs-2x text-success me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="flex-grow-1">
                                                    <a href="{{ Storage::url($calonKaryawan->file_ktp) }}" target="_blank" class="text-gray-800 text-hover-primary fw-bold fs-6">
                                                        File KTP saat ini
                                                    </a>
                                                    <div class="text-muted fs-7">Klik untuk melihat</div>
                                                </div>
                                                <a href="{{ Storage::url($calonKaryawan->file_ktp) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                    <i class="ki-duotone ki-eye fs-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                            </div>
                                        </div>
                                        @endif

                                        <div class="file-preview-container" style="display: none;">
                                            <div class="d-flex align-items-center bg-light rounded p-5 position-relative">
                                                <div class="symbol symbol-50px me-4">
                                                    <i class="ki-duotone ki-file fs-2x text-primary">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="file-name fw-bold text-gray-800 fs-6"></div>
                                                    <div class="file-size text-muted fs-7"></div>
                                                    <div class="progress h-6px mt-2" style="display: none;">
                                                        <div class="progress-bar bg-success" role="progressbar"></div>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-icon btn-light-danger remove-file">
                                                    <i class="ki-duotone ki-cross fs-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- File KK --}}
                                <div class="mb-10">
                                    <label class="form-label fw-bold">File Kartu Keluarga (KK)</label>
                                    <div class="upload-area" data-upload-type="file_kk">
                                        <input type="file" class="upload-input" name="file_kk" accept=".pdf,.jpg,.jpeg,.png" id="file_kk">
                                        
                                        <div class="upload-dropzone" data-dropzone="file_kk">
                                            <div class="dz-message">
                                                <i class="ki-duotone ki-file-up fs-3x text-primary">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="ms-4">
                                                    <h3 class="fs-5 fw-bold text-gray-900 mb-1">Drop file di sini atau klik untuk upload</h3>
                                                    <span class="fs-7 fw-semibold text-gray-400">File Kartu Keluarga (PDF, JPG, PNG)</span>
                                                </div>
                                            </div>
                                        </div>

                                        @if($calonKaryawan && $calonKaryawan->file_kk)
                                        <div class="uploaded-file-preview">
                                            <div class="d-flex align-items-center bg-light-success rounded p-5">
                                                <i class="ki-duotone ki-check-circle fs-2x text-success me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="flex-grow-1">
                                                    <a href="{{ Storage::url($calonKaryawan->file_kk) }}" target="_blank" class="text-gray-800 text-hover-primary fw-bold fs-6">
                                                        File KK saat ini
                                                    </a>
                                                    <div class="text-muted fs-7">Klik untuk melihat</div>
                                                </div>
                                                <a href="{{ Storage::url($calonKaryawan->file_kk) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                    <i class="ki-duotone ki-eye fs-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                            </div>
                                        </div>
                                        @endif

                                        <div class="file-preview-container" style="display: none;">
                                            <div class="d-flex align-items-center bg-light rounded p-5 position-relative">
                                                <div class="symbol symbol-50px me-4">
                                                    <i class="ki-duotone ki-file fs-2x text-primary">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="file-name fw-bold text-gray-800 fs-6"></div>
                                                    <div class="file-size text-muted fs-7"></div>
                                                    <div class="progress h-6px mt-2" style="display: none;">
                                                        <div class="progress-bar bg-success" role="progressbar"></div>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-icon btn-light-danger remove-file">
                                                    <i class="ki-duotone ki-cross fs-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- File Ijazah --}}
                                <div class="mb-10">
                                    <label class="form-label fw-bold">File Ijazah</label>
                                    <div class="upload-area" data-upload-type="file_ijazah">
                                        <input type="file" class="upload-input" name="file_ijazah" accept=".pdf,.jpg,.jpeg,.png" id="file_ijazah">
                                        
                                        <div class="upload-dropzone" data-dropzone="file_ijazah">
                                            <div class="dz-message">
                                                <i class="ki-duotone ki-file-up fs-3x text-primary">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="ms-4">
                                                    <h3 class="fs-5 fw-bold text-gray-900 mb-1">Drop file di sini atau klik untuk upload</h3>
                                                    <span class="fs-7 fw-semibold text-gray-400">File Ijazah (PDF, JPG, PNG)</span>
                                                </div>
                                            </div>
                                        </div>

                                        @if($calonKaryawan && $calonKaryawan->file_ijazah)
                                        <div class="uploaded-file-preview">
                                            <div class="d-flex align-items-center bg-light-success rounded p-5">
                                                <i class="ki-duotone ki-check-circle fs-2x text-success me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="flex-grow-1">
                                                    <a href="{{ Storage::url($calonKaryawan->file_ijazah) }}" target="_blank" class="text-gray-800 text-hover-primary fw-bold fs-6">
                                                        File Ijazah saat ini
                                                    </a>
                                                    <div class="text-muted fs-7">Klik untuk melihat</div>
                                                </div>
                                                <a href="{{ Storage::url($calonKaryawan->file_ijazah) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                    <i class="ki-duotone ki-eye fs-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                            </div>
                                        </div>
                                        @endif

                                        <div class="file-preview-container" style="display: none;">
                                            <div class="d-flex align-items-center bg-light rounded p-5 position-relative">
                                                <div class="symbol symbol-50px me-4">
                                                    <i class="ki-duotone ki-file fs-2x text-primary">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="file-name fw-bold text-gray-800 fs-6"></div>
                                                    <div class="file-size text-muted fs-7"></div>
                                                    <div class="progress h-6px mt-2" style="display: none;">
                                                        <div class="progress-bar bg-success" role="progressbar"></div>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-icon btn-light-danger remove-file">
                                                    <i class="ki-duotone ki-cross fs-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Pas Foto --}}
                                <div class="mb-10">
                                    <label class="form-label fw-bold">Pas Foto</label>
                                    <div class="upload-area" data-upload-type="file_pas_foto">
                                        <input type="file" class="upload-input" name="file_pas_foto" accept=".jpg,.jpeg,.png" id="file_pas_foto">
                                        
                                        <div class="upload-dropzone" data-dropzone="file_pas_foto">
                                            <div class="dz-message">
                                                <i class="ki-duotone ki-picture fs-3x text-primary">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="ms-4">
                                                    <h3 class="fs-5 fw-bold text-gray-900 mb-1">Drop foto di sini atau klik untuk upload</h3>
                                                    <span class="fs-7 fw-semibold text-gray-400">Pas Foto (JPG, PNG)</span>
                                                </div>
                                            </div>
                                        </div>

                                        @if($calonKaryawan && $calonKaryawan->file_pas_foto)
                                        <div class="uploaded-file-preview">
                                            <div class="d-flex align-items-center bg-light-success rounded p-5">
                                                <i class="ki-duotone ki-check-circle fs-2x text-success me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="flex-grow-1">
                                                    <a href="{{ Storage::url($calonKaryawan->file_pas_foto) }}" target="_blank" class="text-gray-800 text-hover-primary fw-bold fs-6">
                                                        Pas Foto saat ini
                                                    </a>
                                                    <div class="text-muted fs-7">Klik untuk melihat</div>
                                                </div>
                                                <a href="{{ Storage::url($calonKaryawan->file_pas_foto) }}" target="_blank" class="btn btn-sm btn-light-primary">
                                                    <i class="ki-duotone ki-eye fs-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                    </i>
                                                    Lihat
                                                </a>
                                            </div>
                                        </div>
                                        @endif

                                        <div class="file-preview-container" style="display: none;">
                                            <div class="d-flex align-items-center bg-light rounded p-5 position-relative">
                                                <div class="symbol symbol-50px me-4">
                                                    <div class="symbol-label">
                                                        <img src="" alt="Preview" class="w-100 img-preview">
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="file-name fw-bold text-gray-800 fs-6"></div>
                                                    <div class="file-size text-muted fs-7"></div>
                                                    <div class="progress h-6px mt-2" style="display: none;">
                                                        <div class="progress-bar bg-success" role="progressbar"></div>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-icon btn-light-danger remove-file">
                                                    <i class="ki-duotone ki-cross fs-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Info Notice --}}
                                <div class="notice d-flex bg-light-info rounded border-info border border-dashed p-6">
                                    <i class="ki-duotone ki-information-5 fs-2tx text-info me-4">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                    </i>
                                    <div class="d-flex flex-stack flex-grow-1">
                                        <div class="fw-semibold">
                                            <h4 class="text-gray-900 fw-bold">Tips Upload Dokumen</h4>
                                            <div class="fs-6 text-gray-700">
                                                • Pastikan dokumen jelas dan mudah dibaca<br>
                                                • Format file: PDF, JPG, atau PNG<br>
                                                • Ukuran maksimal: 2MB per file<br>
                                                • Gunakan scan atau foto dengan pencahayaan yang baik
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Navigation Buttons --}}
                        <div class="d-flex flex-stack pt-15">
                            <div class="mr-2">
                                <button type="button" class="btn btn-lg btn-light-primary me-3" data-kt-stepper-action="previous">
                                    <i class="ki-duotone ki-arrow-left fs-4 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    Kembali
                                </button>
                            </div>
                            <div>
                                <button type="button" class="btn btn-lg btn-primary me-3" data-kt-stepper-action="submit">
                                    <span class="indicator-label">
                                        Simpan Data
                                        <i class="ki-duotone ki-arrow-right fs-3 ms-2 me-0">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                    </span>
                                    <span class="indicator-progress">
                                        Mohon tunggu... <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                                    </span>
                                </button>
                                <button type="button" class="btn btn-lg btn-primary" data-kt-stepper-action="next">
                                    Lanjut
                                    <i class="ki-duotone ki-arrow-right fs-4 ms-1 me-0">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// SweetAlert untuk notifikasi sukses setelah save
@if(session('success'))
    Swal.fire({
        icon: "{{ session('alert_type') == 'create' ? 'success' : (session('alert_type') == 'update' ? 'success' : 'success') }}",
        title: "{{ session('alert_type') == 'create' ? 'Berhasil Disimpan!' : (session('alert_type') == 'update' ? 'Berhasil Diperbarui!' : 'Berhasil Dihapus!') }}",
        text: "{{ session('success') }}",
        buttonsStyling: false,
        confirmButtonText: "OK",
        customClass: {
            confirmButton: "btn btn-primary"
        }
    });
@endif

document.addEventListener('DOMContentLoaded', function() {
    // Stepper initialization
    var element = document.querySelector("#kt_stepper");
    var form = element.querySelector("#kt_stepper_form");
    
    var stepper = new KTStepper(element);

    // Fungsi untuk update visibility content berdasarkan step aktif
    function updateStepContent() {
        var currentStep = stepper.getCurrentStepIndex();
        var contents = element.querySelectorAll('[data-kt-stepper-element="content"]');
        
        contents.forEach(function(content, index) {
            if (index === currentStep - 1) {
                content.classList.add('current');
                content.style.display = 'block';
            } else {
                content.classList.remove('current');
                content.style.display = 'none';
            }
        });
    }

    // Handle next step
    stepper.on("kt.stepper.next", function (stepper) {
        stepper.goNext();
        updateStepContent();
        KTUtil.scrollTop();
    });

    // Handle previous step
    stepper.on("kt.stepper.previous", function (stepper) {
        stepper.goPrevious();
        updateStepContent();
        KTUtil.scrollTop();
    });

    // Handle click pada stepper nav
    var stepperNavs = element.querySelectorAll('[data-kt-stepper-element="nav"]');
    stepperNavs.forEach(function(nav, index) {
        nav.addEventListener('click', function() {
            stepper.goto(index + 1);
            updateStepContent();
            KTUtil.scrollTop();
        });
    });

    // Handle submit
    stepper.on("kt.stepper.submit", function (stepper) {
        Swal.fire({
            text: "Data akan disimpan. Lanjutkan?",
            icon: "warning",
            buttonsStyling: false,
            showCancelButton: true,
            confirmButtonText: "Ya, Simpan!",
            cancelButtonText: "Batal",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-active-light"
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });

    // Initial update
    updateStepContent();
});

document.addEventListener('DOMContentLoaded', function() {
    // Handle all upload areas
    document.querySelectorAll('.upload-area').forEach(uploadArea => {
        const input = uploadArea.querySelector('.upload-input');
        const dropzone = uploadArea.querySelector('.upload-dropzone');
        const previewContainer = uploadArea.querySelector('.file-preview-container');
        const uploadedPreview = uploadArea.querySelector('.uploaded-file-preview');
        
        // Click to upload
        dropzone.addEventListener('click', () => input.click());
        
        // File selection
        input.addEventListener('change', function(e) {
            handleFile(this.files[0], uploadArea);
        });
        
        // Drag and drop
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, () => dropzone.classList.add('dragover'), false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, () => dropzone.classList.remove('dragover'), false);
        });
        
        dropzone.addEventListener('drop', function(e) {
            const dt = e.dataTransfer;
            const file = dt.files[0];
            
            // Set file to input
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            input.files = dataTransfer.files;
            
            handleFile(file, uploadArea);
        });
        
        // Remove file
        if (previewContainer) {
            const removeBtn = previewContainer.querySelector('.remove-file');
            if (removeBtn) {
                removeBtn.addEventListener('click', function() {
                    input.value = '';
                    previewContainer.style.display = 'none';
                    dropzone.style.display = 'block';
                    if (uploadedPreview) uploadedPreview.style.display = 'block';
                });
            }
        }
    });
    
    function handleFile(file, uploadArea) {
        if (!file) return;
        
        const dropzone = uploadArea.querySelector('.upload-dropzone');
        const previewContainer = uploadArea.querySelector('.file-preview-container');
        const uploadedPreview = uploadArea.querySelector('.uploaded-file-preview');
        
        // Validate file size (2MB)
        if (file.size > 2 * 1024 * 1024) {
            Swal.fire({
                icon: 'error',
                title: 'File Terlalu Besar',
                text: 'Ukuran file maksimal 2MB',
                confirmButtonText: 'OK',
                buttonsStyling: false,
                customClass: {
                    confirmButton: "btn btn-primary"
                }
            });
            return;
        }
        
        // Hide dropzone and old preview
        dropzone.style.display = 'none';
        if (uploadedPreview) uploadedPreview.style.display = 'none';
        
        // Show preview
        previewContainer.style.display = 'block';
        
        // Update preview info
        const fileName = previewContainer.querySelector('.file-name');
        const fileSize = previewContainer.querySelector('.file-size');
        const progressBar = previewContainer.querySelector('.progress');
        const progressBarFill = previewContainer.querySelector('.progress-bar');
        
        fileName.textContent = file.name;
        fileSize.textContent = formatFileSize(file.size);
        
        // Show progress animation
        progressBar.style.display = 'block';
        let progress = 0;
        const interval = setInterval(() => {
            progress += 10;
            progressBarFill.style.width = progress + '%';
            if (progress >= 100) {
                clearInterval(interval);
                setTimeout(() => {
                    progressBar.style.display = 'none';
                }, 500);
            }
        }, 50);
        
        // Preview image if it's an image file
        if (file.type.startsWith('image/')) {
            const imgPreview = previewContainer.querySelector('.img-preview');
            if (imgPreview) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imgPreview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        }
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }
});
</script>
@endpush
@endsection

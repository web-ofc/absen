@extends('layouts.master')

@section('title', 'Tambah Absensi')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h2>Tambah Absensi Manual</h2>
    </div>

    <div class="card">
        @if ($errors->any())
            <div class="alert alert-danger mx-6 mt-6">
                <h5><i class="fas fa-exclamation-triangle me-2"></i> Terjadi kesalahan:</h5>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger mx-6 mt-6">
                <i class="fas fa-times-circle me-2"></i> {{ session('error') }}
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success mx-6 mt-6">
                <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            </div>
        @endif

        <div class="card-header">
            <h3 class="card-title">Form Tambah Absensi</h3>
        </div>
        <form action="{{ route('manage-attendanceadmin.store') }}" method="POST" enctype="multipart/form-data" id="createAttendanceForm">
            @csrf
            <div class="card-body">
                {{-- User Selection --}}
                <div class="row mb-6">
                    <label class="col-lg-3 col-form-label required fw-semibold fs-6">Pilih Karyawan</label>
                    <div class="col-lg-9">
                        <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required data-control="select2" >
                            <option value="">-- Pilih Karyawan --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }} - {{ $user->email }}
                                </option>
                            @endforeach
                        </select>
                        @error('user_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Check-In Time --}}
                <div class="row mb-6">
                    <label class="col-lg-3 col-form-label required fw-semibold fs-6">Waktu Check-In</label>
                    <div class="col-lg-9">
                        <input type="datetime-local" name="time_in" class="form-control @error('time_in') is-invalid @enderror" 
                               value="{{ old('time_in') }}" required>
                        @error('time_in')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Check-Out Time --}}
                <div class="row mb-6">
                    <label class="col-lg-3 col-form-label fw-semibold fs-6">Waktu Check-Out</label>
                    <div class="col-lg-9">
                        <input type="datetime-local" name="time_out" class="form-control @error('time_out') is-invalid @enderror" 
                               value="{{ old('time_out') }}">
                        @error('time_out')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Opsional - Kosongkan jika belum check-out</div>
                    </div>
                </div>

                {{-- Photo Check-In --}}
                <div class="row mb-6">
                    <label class="col-lg-3 col-form-label fw-semibold fs-6">Foto Check-In</label>
                    <div class="col-lg-9">
                        <input type="file" name="photo_in" class="form-control @error('photo_in') is-invalid @enderror" 
                               accept="image/jpeg,image/png,image/jpg" onchange="previewImage(this, 'photoInPreview')">
                        @error('photo_in')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Format: JPG, JPEG, PNG. Maksimal 2MB</div>
                        <div class="mt-3">
                            <img id="photoInPreview" src="" class="img-thumbnail" style="max-height: 200px; display: none;">
                        </div>
                    </div>
                </div>

                {{-- Photo Check-Out --}}
                <div class="row mb-6">
                    <label class="col-lg-3 col-form-label fw-semibold fs-6">Foto Check-Out</label>
                    <div class="col-lg-9">
                        <input type="file" name="photo_out" class="form-control @error('photo_out') is-invalid @enderror" 
                               accept="image/jpeg,image/png,image/jpg" onchange="previewImage(this, 'photoOutPreview')">
                        @error('photo_out')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Format: JPG, JPEG, PNG. Maksimal 2MB</div>
                        <div class="mt-3">
                            <img id="photoOutPreview" src="" class="img-thumbnail" style="max-height: 200px; display: none;">
                        </div>
                    </div>
                </div>

                {{-- Coordinates Section (Optional) --}}
                <div class="separator separator-dashed my-6"></div>
                <h4 class="mb-4">Koordinat Lokasi (Opsional)</h4>

                {{-- Check-In Coordinates --}}
                <div class="row mb-6">
                    <label class="col-lg-3 col-form-label fw-semibold fs-6">Latitude Check-In</label>
                    <div class="col-lg-4">
                        <input type="number" step="any" name="check_in_lat" class="form-control @error('check_in_lat') is-invalid @enderror" 
                               value="{{ old('check_in_lat') }}" placeholder="-6.200000">
                        @error('check_in_lat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <label class="col-lg-1 col-form-label fw-semibold fs-6 text-end">Longitude</label>
                    <div class="col-lg-4">
                        <input type="number" step="any" name="check_in_lng" class="form-control @error('check_in_lng') is-invalid @enderror" 
                               value="{{ old('check_in_lng') }}" placeholder="106.816666">
                        @error('check_in_lng')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Check-Out Coordinates --}}
                <div class="row mb-6">
                    <label class="col-lg-3 col-form-label fw-semibold fs-6">Latitude Check-Out</label>
                    <div class="col-lg-4">
                        <input type="number" step="any" name="check_out_lat" class="form-control @error('check_out_lat') is-invalid @enderror" 
                               value="{{ old('check_out_lat') }}" placeholder="-6.200000">
                        @error('check_out_lat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <label class="col-lg-1 col-form-label fw-semibold fs-6 text-end">Longitude</label>
                    <div class="col-lg-4">
                        <input type="number" step="any" name="check_out_lng" class="form-control @error('check_out_lng') is-invalid @enderror" 
                               value="{{ old('check_out_lng') }}" placeholder="106.816666">
                        @error('check_out_lng')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end py-6 px-9">
                <a href="{{ route('attendance.index') }}" class="btn btn-light me-2">Batal</a>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="ki-duotone ki-check fs-2"></i>
                    Simpan Absensi
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('#user_id').select2({
            placeholder: 'Pilih Opsi',
            allowClear: true,
            width: '100%'
        });
    });
    
    // Preview image sebelum upload
    function previewImage(input, previewId) {
        const preview = document.getElementById(previewId);
        const file = input.files[0];
        
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            reader.readAsDataURL(file);
        } else {
            preview.src = '';
            preview.style.display = 'none';
        }
    }

    // Handle form submission
    document.getElementById('createAttendanceForm').addEventListener('submit', function(e) {
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = `
            <span class="spinner-border spinner-border-sm align-middle me-2"></span>
            Menyimpan...
        `;
    });

    // Set default time to now if empty
    window.addEventListener('DOMContentLoaded', function() {
        const timeInInput = document.querySelector('input[name="time_in"]');
        if (!timeInInput.value) {
            const now = new Date();
            const offset = now.getTimezoneOffset() * 60000;
            const localISOTime = (new Date(now - offset)).toISOString().slice(0, 16);
            timeInInput.value = localISOTime;
        }
    });
</script>
@endpush
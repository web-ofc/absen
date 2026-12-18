@extends('layouts.master')
@section('butuh-faceapi', '1')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Edit User: {{ $user->name }}</h2>
        <a href="{{ route('manage-user.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <form id="userForm" method="POST" action="{{ route('manage-user.update', $user->id) }}">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="name" class="form-label">Nama Lengkap</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
        </div>
        
        <div class="mb-3">
            <label for="password" class="form-label">Password <small class="text-muted">(kosongkan jika tidak ingin mengubah)</small></label>
            <input type="password" name="password" class="form-control">
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
        </div>

        <div class="mb-3">
            <label for="daily_work_hours" class="form-label">Jam Kerja Per Hari <span class="text-danger">*</span></label>
            <select name="daily_work_hours" id="daily_work_hours" class="form-select" required>
                <option value="">Pilih Jam Kerja</option>
                <option value="7" {{ old('daily_work_hours', $user->daily_work_hours) == '7' ? 'selected' : '' }}>7 Jam</option>
                <option value="8" {{ old('daily_work_hours', $user->daily_work_hours) == '8' ? 'selected' : '' }}>8 Jam</option>
                <option value="8.5" {{ old('daily_work_hours', $user->daily_work_hours) == '8.5' ? 'selected' : '' }}>8.5 Jam</option>
                <option value="9" {{ old('daily_work_hours', $user->daily_work_hours) == '9' ? 'selected' : '' }}>9 Jam</option>
            </select>
            <small class="text-muted">Total jam kerja yang harus diselesaikan per hari</small>
        </div>

        <div class="mb-3 form-check">
            <input type="checkbox" name="can_attend_anywhere" id="can_attend_anywhere" class="form-check-input" value="1"
                   {{ old('can_attend_anywhere', $user->can_attend_anywhere) ? 'checked' : '' }}>
            <label for="can_attend_anywhere" class="form-check-label">Boleh Absen di Mana Saja</label>
        </div>

        <div class="mb-3" id="geozoneField" style="display: {{ old('can_attend_anywhere', $user->can_attend_anywhere) ? 'none' : 'block' }};">
            <label for="geozones" class="form-label">Geozone <span class="text-danger" id="geozoneRequired" style="display: {{ old('can_attend_anywhere', $user->can_attend_anywhere) ? 'none' : 'inline' }}">*</span></label>
            <select name="geozones[]" id="geozones" class="form-select" multiple {{ !old('can_attend_anywhere', $user->can_attend_anywhere) ? 'required' : '' }}>
                @foreach($geozones as $zone)
                    <option value="{{ $zone->id }}" 
                            {{ in_array($zone->id, old('geozones', $userGeozoneIds)) ? 'selected' : '' }}>
                        {{ $zone->name }}
                    </option>
                @endforeach
            </select>
            <small class="text-muted">
                <span id="geozoneHelp">
                    {{ old('can_attend_anywhere', $user->can_attend_anywhere) ? 'Tidak perlu dipilih karena bisa absen di mana saja.' : 'Wajib dipilih minimal 1 jika tidak bisa absen di mana saja.' }}
                </span>
            </small>
        </div>

        <div class="mb-3 form-check">
            <input type="checkbox" name="can_anytime" id="can_anytime" class="form-check-input" value="1"
                   {{ old('can_anytime', $user->can_anytime) ? 'checked' : '' }}>
            <label for="can_anytime" class="form-check-label">Bisa Absen Kapan Saja</label>
        </div>
        
        <div class="mb-3" id="workScheduleField" style="display: {{ old('can_anytime', $user->can_anytime) ? 'none' : 'block' }};">
            <label for="work_schedule_id" class="form-label">Work Schedule <span class="text-danger" id="workScheduleRequired" style="display: {{ old('can_anytime', $user->can_anytime) ? 'none' : 'inline' }}">*</span></label>
            <select name="work_schedule_id" id="work_schedule_id" class="form-select" {{ !old('can_anytime', $user->can_anytime) ? 'required' : '' }}>
                <option value="">Pilih Work Schedule</option>
                @foreach($workSchedules as $schedule)
                    <option value="{{ $schedule->id }}" 
                            {{ old('work_schedule_id', $user->work_schedule_id) == $schedule->id ? 'selected' : '' }}>
                        {{ $schedule->name }}
                    </option>
                @endforeach
            </select>
            <small class="text-muted">
                <span id="workScheduleHelp">
                    {{ old('can_anytime', $user->can_anytime) ? 'Tidak perlu dipilih karena bisa absen kapan saja' : 'Wajib dipilih jika tidak bisa absen kapan saja' }}
                </span>
            </small>
        </div>

        @php
            $customDays = $user->work_days ? \App\Models\WorkSchedule::parseWorkDays($user->work_days) : null;
            $wdMode = old('work_days_mode', $customDays ? 'khusus' : 'ikut');
            $wdSelected = old('work_days', $customDays ?? \App\Services\WorkdayService::resolveWorkDays(null, $user->workSchedule));
        @endphp
        <div class="mb-3">
            <label class="form-label">Hari Kerja</label>
            <select name="work_days_mode" id="work_days_mode" class="form-select">
                <option value="ikut" {{ $wdMode === 'ikut' ? 'selected' : '' }}>Ikut jadwal kerja (tanpa jadwal: Senin–Jumat)</option>
                <option value="khusus" {{ $wdMode === 'khusus' ? 'selected' : '' }}>Atur khusus karyawan ini</option>
            </select>
            <div id="workDaysCustom" class="d-flex flex-wrap mt-3" style="display: {{ $wdMode === 'khusus' ? 'flex' : 'none' }} !important;">
                <label class="form-check form-check-inline me-4 mb-2">
                    <input type="checkbox" name="work_days[]" value="1" class="form-check-input" {{ in_array(1, array_map('intval', (array) $wdSelected)) ? 'checked' : '' }}>
                    <span class="form-check-label">Senin</span>
                </label>
                <label class="form-check form-check-inline me-4 mb-2">
                    <input type="checkbox" name="work_days[]" value="2" class="form-check-input" {{ in_array(2, array_map('intval', (array) $wdSelected)) ? 'checked' : '' }}>
                    <span class="form-check-label">Selasa</span>
                </label>
                <label class="form-check form-check-inline me-4 mb-2">
                    <input type="checkbox" name="work_days[]" value="3" class="form-check-input" {{ in_array(3, array_map('intval', (array) $wdSelected)) ? 'checked' : '' }}>
                    <span class="form-check-label">Rabu</span>
                </label>
                <label class="form-check form-check-inline me-4 mb-2">
                    <input type="checkbox" name="work_days[]" value="4" class="form-check-input" {{ in_array(4, array_map('intval', (array) $wdSelected)) ? 'checked' : '' }}>
                    <span class="form-check-label">Kamis</span>
                </label>
                <label class="form-check form-check-inline me-4 mb-2">
                    <input type="checkbox" name="work_days[]" value="5" class="form-check-input" {{ in_array(5, array_map('intval', (array) $wdSelected)) ? 'checked' : '' }}>
                    <span class="form-check-label">Jumat</span>
                </label>
                <label class="form-check form-check-inline me-4 mb-2">
                    <input type="checkbox" name="work_days[]" value="6" class="form-check-input" {{ in_array(6, array_map('intval', (array) $wdSelected)) ? 'checked' : '' }}>
                    <span class="form-check-label">Sabtu</span>
                </label>
                <label class="form-check form-check-inline me-4 mb-2">
                    <input type="checkbox" name="work_days[]" value="7" class="form-check-input" {{ in_array(7, array_map('intval', (array) $wdSelected)) ? 'checked' : '' }}>
                    <span class="form-check-label">Minggu</span>
                </label>
            </div>
            <div class="alert alert-warning d-flex align-items-start p-3 mt-3 mb-0" style="font-size: 13px;">
                <i class="fas fa-exclamation-triangle me-3 mt-1"></i>
                <div>
                    <div class="fw-semibold mb-1">Hari kerja menentukan cuti yang terpotong. Urutan yang dipakai:</div>
                    <ol class="mb-1 ps-4">
                        <li>Hari kerja khusus karyawan, kalau diatur di sini.</li>
                        <li>Kalau tidak, hari kerja dari jadwal kerjanya (atur di menu Jadwal Kerja).</li>
                        <li>Kalau tidak punya jadwal (absen kapan saja), Senin–Jumat.</li>
                    </ol>
                    <div class="text-gray-700">Karyawan fleksibel atau yang hari kerjanya beda dari jadwal: pilih <b>Atur khusus karyawan ini</b>. Perubahan hanya berlaku untuk pengajuan baru.</div>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label for="karyawan_id" class="form-label">Pilih Karyawan (Opsional)</label>
            <select name="karyawan_id" id="karyawan_id" class="form-select" data-control="select2">
                <option value="">-- Pilih Karyawan --</option>
                @foreach($karyawans as $karyawan)
                    <option value="{{ $karyawan->id }}" {{ $user->karyawan_id == $karyawan->id ? 'selected' : '' }} >
                        {{ $karyawan->nama_lengkap }} ({{ $karyawan->nik }})
                    </option>
                @endforeach
            </select>
            <small class="text-muted">Opsional — Hubungkan user ini dengan data karyawan yang sudah ada.</small>
        </div>


        <div class="row">
            <div class="col-12 mb-3">
                <label for="role" class="mb-3">Role <span class="text-danger">*</span></label>
                <select name="role" class="form-control" required>
                    <option value="">Select a role</option>
                    <option value="admin" {{ old('role', $user->role) == 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="user" {{ old('role', $user->role) == 'user' ? 'selected' : '' }}>User</option>
                    <option value="calon_karyawan" {{ old('role', $user->role) == 'calon_karyawan' ? 'selected' : '' }}>Calon Karyawan</option>
                </select>
            </div>
        </div>

        <!-- Current Photo Display -->
        @if($user->photo)
        <div class="mb-3">
            <label class="form-label">Foto Saat Ini</label>
            <div class="border p-3">
                <img src="{{ asset('storage/' . $user->photo) }}" class="img-thumbnail" style="max-width: 200px;">
                <p class="text-muted mt-2">Foto yang sedang digunakan</p>
            </div>
        </div>
        @endif

        <!-- Face Capture Section -->
        <div class="mb-3">
            <label>Update Foto Wajah <small class="text-muted">(opsional - kosongkan jika tidak ingin mengubah)</small></label>
            <div class="border p-3">
                <video id="video" width="320" height="240" autoplay muted class="d-none"></video>
                <canvas id="canvas" width="320" height="240" class="d-none"></canvas>
                <img id="capturedPhoto" width="320" class="d-none"/>
                <div class="mt-2">
                    <button type="button" class="btn btn-primary" onclick="startCamera()">Mulai Kamera</button>
                    <button type="button" class="btn btn-success d-none" id="captureBtn" onclick="capturePhoto()">Ambil Foto</button>
                    <button type="button" class="btn btn-secondary d-none" id="resetBtn" onclick="resetCamera()">Reset</button>
                </div>
                <small id="debug" class="text-muted d-block mt-2">Debug: Camera ready...</small>
            </div>
        </div>

        <button type="submit" id="submitButton" class="btn btn-primary">
            <span id="buttonText">Simpan Perubahan</span>
            <span id="spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script defer src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>

<script>
$(document).ready(function() {
// Initialize Select2
    $('[data-control="select2"]').select2();
});

let video = document.getElementById('video');
let canvas = document.getElementById('canvas');
let capturedPhoto = document.getElementById('capturedPhoto');
let debugEl = document.getElementById('debug');
let photoData = null;
let stream = null;

// Toggle work schedule field berdasarkan can_anytime
document.getElementById('can_anytime').addEventListener('change', function() {
    const workScheduleField = document.getElementById('workScheduleField');
    const workScheduleSelect = document.getElementById('work_schedule_id');
    const workScheduleRequired = document.getElementById('workScheduleRequired');
    const workScheduleHelp = document.getElementById('workScheduleHelp');
    
    if (this.checked) {
        // Bisa absen kapan saja - sembunyikan work schedule
        workScheduleField.style.display = 'none';
        workScheduleSelect.removeAttribute('required');
        workScheduleRequired.style.display = 'none';
        workScheduleHelp.textContent = 'Tidak perlu dipilih karena bisa absen kapan saja';
        workScheduleSelect.value = ''; // Clear selection
    } else {
        // Tidak bisa absen kapan saja - tampilkan work schedule
        workScheduleField.style.display = 'block';
        workScheduleSelect.setAttribute('required', 'required');
        workScheduleRequired.style.display = 'inline';
        workScheduleHelp.textContent = 'Wajib dipilih jika tidak bisa absen kapan saja';
    }
});

// Hari kerja khusus karyawan
document.getElementById('work_days_mode').addEventListener('change', function() {
    document.getElementById('workDaysCustom').style.setProperty('display', this.value === 'khusus' ? 'flex' : 'none', 'important');
});

// Toggle geozone field berdasarkan can_attend_anywhere
document.getElementById('can_attend_anywhere').addEventListener('change', function() {
    const geozoneField = document.getElementById('geozoneField');
    const geozoneSelect = document.getElementById('geozones');
    const geozoneRequired = document.getElementById('geozoneRequired');
    const geozoneHelp = document.getElementById('geozoneHelp');
    
    if (this.checked) {
        // Bisa absen di mana saja - sembunyikan geozone
        geozoneField.style.display = 'none';
        geozoneSelect.removeAttribute('required');
        geozoneRequired.style.display = 'none';
        geozoneHelp.textContent = 'Tidak perlu dipilih karena bisa absen di mana saja.';
        // Clear selection
        Array.from(geozoneSelect.options).forEach(option => option.selected = false);
    } else {
        // Tidak bisa absen di mana saja - tampilkan geozone
        geozoneField.style.display = 'block';
        geozoneSelect.setAttribute('required', 'required');
        geozoneRequired.style.display = 'inline';
        geozoneHelp.textContent = 'Wajib dipilih minimal 1 jika tidak bisa absen di mana saja.';
    }
});

function updateDebug(msg) {
    debugEl.innerText = "Debug: " + msg;
}

async function loadModels() {
    updateDebug("Loading face-api models...");
    try {
        await faceapi.nets.tinyFaceDetector.loadFromUri('/models');
        await faceapi.nets.faceLandmark68Net.loadFromUri('/models');
        await faceapi.nets.faceRecognitionNet.loadFromUri('/models');
        updateDebug("Face API Models loaded ✅");
    } catch (err) {
        updateDebug("Error loading models: " + err.message);
    }
}

async function startCamera() {
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: true });
        video.srcObject = stream;
        video.classList.remove('d-none');
        document.getElementById('captureBtn').classList.remove('d-none');
        document.getElementById('resetBtn').classList.remove('d-none');
        updateDebug("Camera started 🎥");
    } catch (err) {
        updateDebug("Camera error: " + err.message);
    }
}

function capturePhoto() {
    let ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    photoData = canvas.toDataURL('image/png');

    capturedPhoto.src = photoData;
    capturedPhoto.classList.remove('d-none');
    video.classList.add('d-none');
    updateDebug("Photo captured 📸");
    
    // Stop camera
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
    }
}

function resetCamera() {
    // Stop camera if running
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
    }
    
    // Reset UI
    video.classList.add('d-none');
    capturedPhoto.classList.add('d-none');
    document.getElementById('captureBtn').classList.add('d-none');
    document.getElementById('resetBtn').classList.add('d-none');
    
    // Clear photo data
    photoData = null;
    updateDebug("Camera reset 🔄");
}

async function generateDescriptorFromImage(imgElement) {
    const options = new faceapi.TinyFaceDetectorOptions();
    const detection = await faceapi
        .detectSingleFace(imgElement, options)
        .withFaceLandmarks()
        .withFaceDescriptor();

    if (!detection) {
        updateDebug("No face detected ❌");
        return null;
    }
    updateDebug("Face detected ✅");
    return Array.from(detection.descriptor);
}

document.getElementById('userForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const submitButton = document.getElementById('submitButton');
    const buttonText = document.getElementById('buttonText');
    const spinner = document.getElementById('spinner');
    
    // Validasi: pastikan work schedule dipilih jika can_anytime false
    const canAnytime = document.getElementById('can_anytime').checked;
    const workScheduleId = document.getElementById('work_schedule_id').value;
    
    if (!canAnytime && !workScheduleId) {
        Swal.fire({
            icon: 'error',
            title: 'Validasi Gagal',
            text: 'Work schedule harus dipilih jika tidak bisa absen kapan saja!',
        });
        return;
    }

    // Validasi: pastikan geozone dipilih jika can_attend_anywhere false
    const canAttendAnywhere = document.getElementById('can_attend_anywhere').checked;
    const selectedGeozones = Array.from(document.getElementById('geozones').selectedOptions);
    
    if (!canAttendAnywhere && selectedGeozones.length === 0) {
        Swal.fire({
            icon: 'error',
            title: 'Validasi Gagal',
            text: 'Minimal harus memilih 1 geozone jika tidak bisa absen di mana saja!',
        });
        return;
    }

    // Disable tombol submit
    submitButton.disabled = true;
    buttonText.textContent = 'Menyimpan...';
    spinner.classList.remove('d-none');

    // Tampilkan SweetAlert Loading
    Swal.fire({
        title: 'Mohon Tunggu...',
        text: 'Sedang memperbarui data user...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    try {
        const formData = new FormData(this);
        
        // Handle checkbox values explicitly
        formData.set('can_attend_anywhere', canAttendAnywhere ? '1' : '0');
        formData.set('can_anytime', canAnytime ? '1' : '0');
        
        // Handle photo and face descriptor if captured
        if (photoData) {
            updateDebug("Processing face data...");
            const descriptor = await generateDescriptorFromImage(capturedPhoto);
            if (descriptor) {
                formData.append('photo', photoData);
                formData.append('face_descriptor', JSON.stringify(descriptor));
                updateDebug("Face data processed ✅");
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: 'Wajah tidak terdeteksi. Coba lagi dengan pencahayaan lebih baik.',
                });
                return;
            }
        }

        const response = await fetch(this.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: formData
        });

        const result = await response.json();
        
        Swal.close(); // Tutup SweetAlert loading
        
        if (response.ok && result.success) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: result.message || "Data berhasil diperbarui!",
            }).then(() => {
                window.location.href = "{{ route('manage-user.index') }}";
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Terjadi Kesalahan',
                text: result.message || "Terjadi kesalahan saat memperbarui data.",
            });
        }
    } catch (error) {
        Swal.close(); // Tutup SweetAlert loading
        Swal.fire({
            icon: 'error',
            title: 'Terjadi Kesalahan Jaringan',
            text: 'Gagal terhubung ke server. Periksa koneksi Anda.',
        });
        console.error('Error:', error);
    } finally {
        // Aktifkan kembali tombol submit
        submitButton.disabled = false;
        buttonText.textContent = 'Simpan Perubahan';
        spinner.classList.add('d-none');
    }
});

// Cleanup function untuk stop camera saat page unload
window.addEventListener('beforeunload', function() {
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
    }
});

document.addEventListener("DOMContentLoaded", function() {
    loadModels();
    // Set initial state berdasarkan checkbox yang sudah ada
    // Tidak perlu trigger event karena sudah diatur dengan display style di blade
});
</script>
@endpush
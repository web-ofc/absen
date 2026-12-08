@extends('layouts.master')
@push('css')
<link href="{{ asset('assets/css/recognition.css') }}" rel="stylesheet" type="text/css" />
@endpush
@section('content')

<div class="attendance-container">
    <div class="container">
        <!-- Header Section -->
        <div class="text-center mb-5">
            <h1 class="text-black mb-3 fw-bold">Face Recognition Attendance</h1>
            <p class="text-black-50 fs-5">Secure and convenient attendance system</p>
            <div class="badge badge-light-info fs-6 mt-2 px-3 py-2">
                <i class="ki-outline ki-geolocation fs-6 me-1"></i>
                Attendance Anywhere Mode
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Video Recognition Section -->
            <div class="col-lg-8 mx-auto">
                <div class="attendance-card p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h4 class="mb-0 text-dark fw-bold">Face Recognition</h4>
                        <div class="feature-badge">
                            <i class="ki-outline ki-scanner fs-5 me-2"></i>
                            AI Powered
                        </div>
                    </div>
                    
                    <div class="video-container position-relative">
                        <video id="video" autoplay muted playsinline></video>
                        <canvas id="overlay"></canvas>
                        <div id="status-indicator" class="status-indicator status-searching">
                            <div class="loading-spinner"></div>
                            <span id="status-text">Loading models...</span>
                        </div>
                    </div>
                    
                    <!-- Location Info (minimal) -->
                    <div id="location-info" class="alert alert-info d-flex align-items-center mt-3">
                        <div class="loading-spinner me-2"></div>
                        <span>Detecting location...</span>
                    </div>
                    
                    <div class="attendance-buttons mt-3">
                        <button id="absenMasukBtn" class="btn btn-attendance btn-check-in" disabled>
                            <i class="ki-outline ki-entrance-right fs-4 me-2"></i>
                            Check In
                        </button>
                        <button id="absenPulangBtn" class="btn btn-attendance btn-check-out" disabled>
                            <i class="ki-outline ki-entrance-left fs-4 me-2"></i>
                            Check Out
                        </button>
                    </div>

                    <div class="d-flex w-100 justify-content-around fw-bold text-center mt-4">
                        <div>
                            <span class="d-block text-muted">Check In</span>
                            <span class="d-block fs-3 text-primary">
                                {{ $lastAttendance ? \Carbon\Carbon::parse($lastAttendance->time_in)->format('H:i') : '-' }}
                            </span>
                        </div>

                        <div>
                            <span class="d-block text-muted">Check Out</span>
                            @if ($lastAttendance && $lastAttendance->time_out)
                                <span class="d-block fs-3 text-success">
                                    {{ \Carbon\Carbon::parse($lastAttendance->time_out)->format('H:i') }}
                                </span>
                            @elseif ($predictedTimeOut)
                                <span class="d-block fs-3 text-info">
                                    {{ $predictedTimeOut }}
                                </span>
                                {{-- 🔥 UBAH: Tampilkan jam kerja dinamis --}}
                                <small class="d-block text-muted fst-italic">
                                    (Minimal {{ $requiredHours ?? 9 }} jam)
                                </small>
                            @else
                                <span class="d-block fs-3 text-muted">-</span>
                            @endif
                        </div>

                        <div>
                            <span class="d-block text-muted">Time</span>
                            <span class="d-block fs-3 text-dark" id="current-time">--:--</span>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="info-card mt-4">
                    <h6 class="fw-bold mb-3">Today's Status</h6>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="d-flex align-items-center">
                                <div class="symbol symbol-30px me-2">
                                    <div class="symbol-label bg-success">
                                        <i class="ki-outline ki-check fs-6 text-white"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fs-7 text-muted">Status</div>
                                    <div class="fw-bold" id="today-status">Not checked</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center">
                                <div class="symbol symbol-30px me-2">
                                    <div class="symbol-label bg-info">
                                        <i class="ki-outline ki-geolocation fs-6 text-white"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fs-7 text-muted">Location</div>
                                    <div class="fw-bold" id="location-coords">--</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    let currentDetectedUser = null;
    let userLocation = null;
    let authenticatedUser = null;
    
    let isUserLocked = false;
    let lockedUserName = null;
    let faceRecognitionInterval = null;
    let consecutiveDetections = 0;
    let requiredConsecutiveDetections = 2;
    let detectionFPS = 3; // 🚀 3 FPS for fast detection
    let isProcessing = false;
    let faceMatcher = null;
    let modelsLoaded = false;
    let videoStarted = false;
    
    // DOM Elements
    const video = document.getElementById('video');
    const overlay = document.getElementById('overlay');
    const statusIndicator = document.getElementById('status-indicator');
    const statusText = document.getElementById('status-text');
    const absenMasukBtn = document.getElementById('absenMasukBtn');
    const absenPulangBtn = document.getElementById('absenPulangBtn');
    const locationInfo = document.getElementById('location-info');
    const todayStatus = document.getElementById('today-status');
    const currentTimeEl = document.getElementById('current-time');
    const locationCoords = document.getElementById('location-coords');
    
    function updateTime() {
        const now = new Date();
        currentTimeEl.textContent = now.toLocaleTimeString('id-ID', { 
            hour: '2-digit', 
            minute: '2-digit' 
        });
    }
    setInterval(updateTime, 1000);
    updateTime();
    
    function updateStatusIndicator(type, message, showSpinner = false) {
        requestAnimationFrame(() => {
            statusIndicator.className = `status-indicator status-${type}`;
            statusText.innerHTML = showSpinner ? 
                '<div class="loading-spinner"></div>' + message : 
                message;
        });
    }
    
    function updateLocationInfo(type, message) {
        const alertClasses = {
            'info': 'alert-info',
            'success': 'alert-success', 
            'warning': 'alert-warning',
            'danger': 'alert-danger'
        };
        
        requestAnimationFrame(() => {
            locationInfo.className = `alert ${alertClasses[type]} d-flex align-items-center mt-3`;
            locationInfo.innerHTML = message;
        });
    }

    async function loadUserData() {
        try {
            updateLocationInfo('info', '<div class="loading-spinner me-2"></div>Loading user data...');
            
            const res = await fetch("/me");
            const data = await res.json();
            
            authenticatedUser = {
                id: data.id,
                name: data.name,
                email: data.email
            };
            
            console.log(`✅ Authenticated: ${authenticatedUser.name} (Anywhere Mode)`);
            
            // 🌍 Get GPS location (no zone check needed)
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    pos => {
                        userLocation = { 
                            lat: pos.coords.latitude, 
                            lon: pos.coords.longitude 
                        };

                        updateLocationInfo('success', 
                            `<i class="ki-outline ki-check-circle me-2"></i>
                            Location detected: ${userLocation.lat.toFixed(6)}, ${userLocation.lon.toFixed(6)}`
                        );
                        
                        locationCoords.textContent = `${userLocation.lat.toFixed(4)}, ${userLocation.lon.toFixed(4)}`;
                        
                        updateButtonState();
                    },
                    err => {
                        console.warn('GPS error:', err);
                        updateLocationInfo('warning', 
                            '<i class="ki-outline ki-information-2 me-2"></i>GPS unavailable - Attendance allowed without location'
                        );
                        locationCoords.textContent = 'No GPS';
                        userLocation = null;
                        updateButtonState();
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            } else {
                updateLocationInfo('warning', 
                    '<i class="ki-outline ki-information-2 me-2"></i>GPS not supported - Attendance allowed'
                );
                locationCoords.textContent = 'No GPS';
                updateButtonState();
            }
        } catch (error) {
            console.error('User data error:', error);
            updateLocationInfo('danger', '<i class="ki-outline ki-cross-circle me-2"></i>Error loading user data');
            updateButtonState();
        }
    }

    function lockUser(userName, confidence) {
        if (isUserLocked) return;
        
        isUserLocked = true;
        lockedUserName = userName;
        currentDetectedUser = userName;
        
        if (faceRecognitionInterval) {
            clearInterval(faceRecognitionInterval);
            faceRecognitionInterval = null;
        }
        
        console.log(`🔒 Locked: ${userName} (${confidence.toFixed(1)}%)`);
        
        drawLockedState(userName, confidence);
        updateButtonState();
        
        setTimeout(() => {
            updateStatusIndicator('recognized', `🔒 ${userName} - Ready`, false);
        }, 100);
    }
    
    function unlockUser() {
        if (!isUserLocked) return;
        
        isUserLocked = false;
        lockedUserName = null;
        currentDetectedUser = null;
        consecutiveDetections = 0;
        
        console.log('🔓 Unlocked');
        
        const canvas = overlay.getContext("2d");
        canvas.clearRect(0, 0, overlay.width, overlay.height);
        
        startFaceRecognition();
        updateStatusIndicator('searching', 'Searching...', true);
        updateButtonState();
    }
    
    function drawLockedState(userName, confidence) {
        const canvas = overlay.getContext("2d");
        canvas.clearRect(0, 0, overlay.width, overlay.height);
        
        const centerX = overlay.width / 2;
        const centerY = overlay.height / 2;
        
        canvas.fillStyle = 'rgba(16, 185, 129, 0.2)';
        canvas.fillRect(0, 0, overlay.width, overlay.height);
        
        canvas.fillStyle = 'rgba(16, 185, 129, 0.9)';
        canvas.fillRect(centerX - 80, centerY - 40, 160, 80);
        
        canvas.fillStyle = 'white';
        canvas.font = 'bold 18px Inter, sans-serif';
        canvas.textAlign = 'center';
        canvas.fillText('🔒 LOCKED', centerX, centerY - 15);
        
        canvas.font = '14px Inter, sans-serif';
        canvas.fillText(userName, centerX, centerY + 5);
        canvas.fillText(`${confidence.toFixed(1)}%`, centerX, centerY + 25);
    }

    // 🔥 NO ZONE CHECK - Only face + auth check
    function updateButtonState() {
        const faceDetected = isUserLocked ? true : (currentDetectedUser && currentDetectedUser !== "unknown");
        const detectedUser = isUserLocked ? lockedUserName : currentDetectedUser;
        const isAuthorizedUser = faceDetected && authenticatedUser && 
                                detectedUser === authenticatedUser.name;
        
        // 🔥 NO GEOZONE CHECK - Can attend anywhere!
        const canAbsen = faceDetected && isAuthorizedUser;
        
        requestAnimationFrame(() => {
            absenMasukBtn.disabled = !canAbsen;
            absenPulangBtn.disabled = !canAbsen;
        });
        
        if (!authenticatedUser) {
            updateStatusIndicator('unknown', 'Loading...', true);
        } else if (isUserLocked) {
            if (!isAuthorizedUser) {
                updateStatusIndicator('unknown', `🔒 ${lockedUserName} - Not your account!`);
            } else {
                updateStatusIndicator('recognized', `🔒 ${lockedUserName} - Ready to attend`);
            }
        } else if (!currentDetectedUser) {
            updateStatusIndicator('searching', 'Searching...', true);
        } else if (currentDetectedUser === "unknown") {
            updateStatusIndicator('unknown', 'Face not registered');
        } else if (!isAuthorizedUser) {
            updateStatusIndicator('unknown', `⚠️ ${currentDetectedUser} - Not your account!`);
        } else {
            updateStatusIndicator('recognized', `${currentDetectedUser} - Ready to attend`);
        }
        
        updateUnlockButton();
    }

    function capturePhoto(vid) {
        const canvas = document.createElement("canvas");
        canvas.width = 640;
        canvas.height = 480;
        const ctx = canvas.getContext("2d", { alpha: false });
        ctx.drawImage(vid, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL("image/jpeg", 0.85);
    }

    async function loadModels() {
        if (modelsLoaded) return;
        
        updateStatusIndicator('searching', 'Loading AI models...', true);
        const modelPath = "/models";
        
        try {
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(modelPath),
                faceapi.nets.faceLandmark68Net.loadFromUri(modelPath),
                faceapi.nets.faceRecognitionNet.loadFromUri(modelPath)
            ]);
            
            modelsLoaded = true;
            console.log('✅ Models loaded');
            updateStatusIndicator('searching', 'AI ready!', false);
            
        } catch (error) {
            console.error('Model loading error:', error);
            updateStatusIndicator('unknown', 'Failed to load models');
        }
    }

    function startVideo() {
        if (videoStarted) return;
        
        navigator.mediaDevices.getUserMedia({ 
            video: { 
                width: { ideal: 640 },
                height: { ideal: 480 },
                facingMode: 'user',
                frameRate: { ideal: 20, max: 30 }
            } 
        })
        .then(stream => {
            video.srcObject = stream;
            video.onloadedmetadata = () => {
                overlay.width = video.videoWidth;
                overlay.height = video.videoHeight;
                videoStarted = true;
                
                video.play().then(() => {
                    console.log('✅ Video ready');
                    updateStatusIndicator('searching', 'Camera ready!', false);
                });
            };
        })
        .catch(err => {
            console.error('Camera error:', err);
            updateStatusIndicator('unknown', 'Camera access denied');
        });
    }

    async function loadLabeledDescriptors() {
        try {
            const response = await fetch("/me", {
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });
            if (!response.ok) throw new Error("Gagal memuat profil wajah");
            const me = await response.json();
            const users = me && me.name ? [me] : [];

            const validDescriptors = users
                .filter(user => {
                    if (!user.face_descriptor) return false;

                    try {
                        const parsed = JSON.parse(user.face_descriptor);
                        return Array.isArray(parsed) && parsed.length === 128;
                    } catch {
                        return false;
                    }
                })
                .map(user => ({
                    label: user.name,
                    descriptors: [new Float32Array(JSON.parse(user.face_descriptor))]
                }));

            return validDescriptors;
        } catch (error) {
            console.error("Descriptor load error:", error);
            return [];
        }
    }

    function createStrictFaceMatcher(labeledDescriptors, threshold = 0.45) {
        return {
            findBestMatch: (queryDescriptor) => {
                let bestMatch = { label: "unknown", distance: 1.0 };
                
                if (labeledDescriptors.length === 0) return bestMatch;
                
                labeledDescriptors.forEach(({ label, descriptors }) => {
                    descriptors.forEach(descriptor => {
                        const distance = faceapi.euclideanDistance(queryDescriptor, descriptor);
                        if (distance < bestMatch.distance) {
                            bestMatch = { label, distance };
                        }
                    });
                });

                return bestMatch.distance < threshold ? bestMatch : { label: "unknown", distance: bestMatch.distance };
            }
        };
    }

    async function startFaceRecognition() {
        if (isUserLocked || faceRecognitionInterval) return;
        
        const labeledDescriptors = await loadLabeledDescriptors();
        
        if (labeledDescriptors.length === 0) {
            console.warn("⚠️ No registered users");
            updateStatusIndicator('unknown', 'No registered users');
            return;
        }
        
        faceMatcher = createStrictFaceMatcher(labeledDescriptors, 0.45);
        const canvas = overlay.getContext("2d");
        
        const intervalTime = 1000 / detectionFPS;
        
        let detectionCount = 0;
        let totalDetectionTime = 0;
        const performanceLog = () => {
            if (detectionCount > 0) {
                const avgTime = (totalDetectionTime / detectionCount).toFixed(2);
                console.log(`📊 Avg detection: ${avgTime}ms | FPS: ${detectionFPS} | Checks: ${detectionCount}`);
            }
        };
        setInterval(performanceLog, 10000);
        
        faceRecognitionInterval = setInterval(async () => {
            if (isUserLocked || isProcessing) return;
            
            isProcessing = true;
            const startTime = performance.now();
            
            try {
                const detections = await faceapi
                    .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ 
                        inputSize: 160,
                        scoreThreshold: 0.4
                    }))
                    .withFaceLandmarks()
                    .withFaceDescriptor();

                const detectionTime = performance.now() - startTime;
                totalDetectionTime += detectionTime;
                detectionCount++;

                if (detections) {
                    canvas.clearRect(0, 0, overlay.width, overlay.height);
                    
                    const box = detections.detection.box;
                    const { x, y, width, height } = box;
                    
                    const scaleX = overlay.width / video.videoWidth;
                    const scaleY = overlay.height / video.videoHeight;
                    
                    const scaledX = x * scaleX;
                    const scaledY = y * scaleY;
                    const scaledWidth = width * scaleX;
                    const scaledHeight = height * scaleY;
                    
                    const recognitionResult = faceMatcher.findBestMatch(detections.descriptor);
                    
                    const color = recognitionResult.label !== "unknown" ? "#10b981" : "#ef4444";
                    canvas.strokeStyle = color;
                    canvas.lineWidth = 3;
                    canvas.strokeRect(scaledX, scaledY, scaledWidth, scaledHeight);
                    
                    canvas.fillStyle = color;
                    canvas.font = "16px Inter, sans-serif";
                    
                    let labelText = "Unknown";
                    if (recognitionResult.label !== "unknown") {
                        const confidence = Math.round((1 - recognitionResult.distance) * 100);
                        labelText = `${recognitionResult.label} (${confidence}%)`;
                        
                        if (recognitionResult.label === authenticatedUser.name) {
                            if (currentDetectedUser === recognitionResult.label) {
                                consecutiveDetections++;
                            } else {
                                consecutiveDetections = 1;
                                currentDetectedUser = recognitionResult.label;
                            }
                            
                            if (consecutiveDetections >= requiredConsecutiveDetections) {
                                console.log(`⚡ Lock! Detection: ${detectionTime.toFixed(2)}ms`);
                                lockUser(recognitionResult.label, confidence);
                                isProcessing = false;
                                return;
                            }
                        } else {
                            consecutiveDetections = 0;
                            currentDetectedUser = recognitionResult.label;
                        }
                    } else {
                        consecutiveDetections = 0;
                        currentDetectedUser = "unknown";
                    }
                    
                    canvas.fillText(
                        labelText,
                        scaledX,
                        scaledY > 20 ? scaledY - 5 : scaledY + scaledHeight + 20
                    );
                    
                } else {
                    canvas.clearRect(0, 0, overlay.width, overlay.height);
                    currentDetectedUser = null;
                    consecutiveDetections = 0;
                }

                updateButtonState();
                
            } catch (error) {
                console.error('Detection error:', error);
            } finally {
                isProcessing = false;
            }
            
        }, intervalTime);
    }

    video.addEventListener("play", () => {
        startFaceRecognition();
    });

    async function submitAttendance(type) {
        const userToSubmit = isUserLocked ? lockedUserName : currentDetectedUser;
        
        if (!authenticatedUser) {
            Swal.fire({
                title: 'Error',
                text: 'Unable to verify session.',
                icon: 'error'
            });
            return;
        }

        if (!userToSubmit || userToSubmit === "unknown") {
            Swal.fire({
                title: 'Face Not Recognized',
                text: 'Your face is not detected.',
                icon: 'warning'
            });
            return;
        }

        if (userToSubmit !== authenticatedUser.name) {
            Swal.fire({
                title: 'Unauthorized',
                html: `<p>Detected: <strong>${userToSubmit}</strong></p><p>Your account: <strong>${authenticatedUser.name}</strong></p>`,
                icon: 'error'
            });
            return;
        }

        const typeText = type === 'in' ? 'Check In' : 'Check Out';
        
        Swal.fire({
            title: 'Processing...',
            html: `<div class="spinner-border text-primary mb-3"></div><p>${typeText}</p>`,
            allowOutsideClick: false,
            showConfirmButton: false
        });

        try {
            const photo = capturePhoto(video);
            
            const submitResponse = await fetch("/store-anywhere", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    name: userToSubmit,
                    photo: photo,
                    type: type,
                    latitude: userLocation?.lat || null, // 🔥 Send GPS if available
                    longitude: userLocation?.lon || null, // 🔥 Send GPS if available
                    authenticated_user_id: authenticatedUser.id,
                    is_locked_mode: isUserLocked,
                    attendance_anywhere: true // 🔥 Flag for anywhere mode
                })
            });
            
            const data = await submitResponse.json();
            
             if (submitResponse.ok) {
                // 🔥 Langsung redirect tanpa SweetAlert
                window.location.href = "{{ route('attendancereport.index') }}?success=" + encodeURIComponent(data.message);
            } else {
                Swal.fire({
                    title: 'Error',
                    text: data.message,
                    icon: 'error'
                });
            }
            
        } catch (err) {
            console.error('Submission error:', err);
            Swal.fire({
                title: 'Network Error',
                text: 'Failed to record attendance.',
                icon: 'error'
            });
        }
    }

    function updateUserInfo() {
        if (authenticatedUser && !document.getElementById('user-auth-badge')) {
            const userInfoEl = document.querySelector('.attendance-container .text-center h1');
            if (userInfoEl) {
                const authBadge = document.createElement('div');
                authBadge.id = 'user-auth-badge';
                authBadge.className = 'mt-2';
                authBadge.innerHTML = `
                    <div class="badge badge-light-success fs-6 px-3 py-2">
                        <i class="ki-outline ki-profile-user fs-6 me-1"></i>
                        ${authenticatedUser.name}
                    </div>
                    <button id="unlock-btn" class="btn btn-sm btn-light-warning ms-2" style="display: none;">
                        <i class="ki-outline ki-unlock fs-7 me-1"></i>
                        Unlock
                    </button>
                `;
                userInfoEl.parentNode.insertBefore(authBadge, userInfoEl.nextSibling);
                
                document.getElementById('unlock-btn').addEventListener('click', () => {
                    Swal.fire({
                        title: 'Unlock?',
                        text: 'Restart face recognition?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Yes'
                    }).then((result) => {
                        if (result.isConfirmed) unlockUser();
                    });
                });
            }
        }
    }
    
    function updateUnlockButton() {
        const unlockBtn = document.getElementById('unlock-btn');
        if (unlockBtn) {
            unlockBtn.style.display = isUserLocked ? 'inline-block' : 'none';
        }
    }

    absenMasukBtn.addEventListener('click', () => submitAttendance('in'));
    absenPulangBtn.addEventListener('click', () => submitAttendance('out'));
    
    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey && e.shiftKey && e.key === 'U') {
            e.preventDefault();
            if (isUserLocked) unlockUser();
        }
    });

    // 🚀 INITIALIZATION
    (async () => {
        await loadModels();
        startVideo();
        await loadUserData(); // No geozone loading
        
        setTimeout(() => {
            updateUserInfo();
        }, 1500);
    })();
});
</script>
@endpush
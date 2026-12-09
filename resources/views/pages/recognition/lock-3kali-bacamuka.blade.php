@extends('layouts.master')
@section('butuh-faceapi', '1')
@section('butuh-peta', '1')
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
        </div>
        
        <div class="row g-4">
            <!-- Video Recognition Section -->
            <div class="col-lg-7">
                <div class="attendance-card p-4 h-100">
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
                    
                    <div class="attendance-buttons">
                        <button id="absenMasukBtn" class="btn btn-attendance btn-check-in" disabled>
                            <i class="ki-outline ki-entrance-right fs-4 me-2"></i>
                            Check In
                        </button>
                        <button id="absenPulangBtn" class="btn btn-attendance btn-check-out" disabled>
                            <i class="ki-outline ki-entrance-left fs-4 me-2"></i>
                            Check Out
                        </button>
                    </div>

                    <div class="d-flex w-100 justify-content-around fw-bold text-center mt-3">
                        <div>
                            <span class="d-block text-muted">Check In</span>
                            <span class="d-block fs-3 text-primary">
                                {{ $lastAttendance ? \Carbon\Carbon::parse($lastAttendance->time_in)->format('H:i') : '-' }}
                            </span>
                        </div>

                        <div>
                            <span class="d-block text-muted">Check Out</span>
                            @if ($lastAttendance && $lastAttendance->time_out)
                                {{-- Menampilkan jam pulang jika sudah check out --}}
                                <span class="d-block fs-3 text-success">
                                    {{ \Carbon\Carbon::parse($lastAttendance->time_out)->format('H:i') }}
                                </span>
                            @elseif ($predictedTimeOut)
                                {{-- Menampilkan jam perkiraan jika belum check out --}}
                                <span class="d-block fs-3 text-info">
                                    {{ $predictedTimeOut }}
                                </span>
                                <small class="d-block text-muted fst-italic">(Perkiraan)</small>
                            @else
                                {{-- Menampilkan tanda "-" jika belum ada data atau tidak ada prediksi --}}
                                <span class="d-block fs-3 text-muted">-</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Location & Info Section -->
            <div class="col-lg-5">
                <!-- Location Status Card -->
                <div class="info-card mb-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="symbol symbol-40px me-3">
                            <div class="symbol-label bg-primary">
                                <i class="ki-outline ki-geolocation text-white fs-4"></i>
                            </div>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold">Location Status</h6>
                            <small class="text-muted">GPS & Geozone validation</small>
                        </div>
                    </div>
                    <div id="location-status" class="alert alert-info d-flex align-items-center">
                        <div class="loading-spinner me-2"></div>
                        <span>Detecting location...</span>
                    </div>
                </div>
                
                <!-- Map Section -->
                <div class="attendance-card p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="mb-0 fw-bold">Authorized Zones</h5>
                        <div class="feature-badge">
                            <i class="ki-outline ki-map fs-6 me-1"></i>
                            Live
                        </div>
                    </div>
                    <div class="map-container">
                        <div id="map"></div>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="info-card mt-4">
                    <h6 class="fw-bold mb-3">Quick Info</h6>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="d-flex align-items-center">
                                <div class="symbol symbol-30px me-2">
                                    <div class="symbol-label bg-success">
                                        <i class="ki-outline ki-check fs-6 text-white"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fs-7 text-muted">Today</div>
                                    <div class="fw-bold" id="today-status">Not checked</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center">
                                <div class="symbol symbol-30px me-2">
                                    <div class="symbol-label bg-info">
                                        <i class="ki-outline ki-time fs-6 text-white"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fs-7 text-muted">Time</div>
                                    <div class="fw-bold" id="current-time">--:--</div>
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
{{-- <script defer src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" /> --}}

<script>
document.addEventListener("DOMContentLoaded", function () {
   let map;
    let currentDetectedUser = null;
    let userLocation = null;
    let isInGeozone = false;
    let authenticatedUser = null;
    
    // 🔥 NEW: Variables for optimization
    let isUserLocked = false;
    let lockedUserName = null;
    let faceRecognitionInterval = null;
    let lastDetectionTime = null;
    let consecutiveDetections = 0;
    let requiredConsecutiveDetections = 3; // Perlu 3 deteksi berturut-turut untuk lock
    
    // DOM Elements
    const video = document.getElementById('video');
    const overlay = document.getElementById('overlay');
    const statusIndicator = document.getElementById('status-indicator');
    const statusText = document.getElementById('status-text');
    const absenMasukBtn = document.getElementById('absenMasukBtn');
    const absenPulangBtn = document.getElementById('absenPulangBtn');
    const locationStatus = document.getElementById('location-status');
    const todayStatus = document.getElementById('today-status');
    const currentTimeEl = document.getElementById('current-time');
    
    
    // Update current time
    function updateTime() {
        const now = new Date();
        currentTimeEl.textContent = now.toLocaleTimeString('id-ID', { 
            hour: '2-digit', 
            minute: '2-digit' 
        });
    }
    setInterval(updateTime, 1000);
    updateTime();
    
    // Update status indicator
    function updateStatusIndicator(type, message, showSpinner = false) {
        statusIndicator.className = `status-indicator status-${type}`;
        statusText.innerHTML = showSpinner ? 
            '<div class="loading-spinner"></div>' + message : 
            message;
    }
    
    // Update location status
    function updateLocationStatus(type, message) {
        const alertClasses = {
            'info': 'alert-info',
            'success': 'alert-success', 
            'warning': 'alert-warning',
            'danger': 'alert-danger'
        };
        
        locationStatus.className = `alert ${alertClasses[type]} d-flex align-items-center`;
        locationStatus.innerHTML = message;
    }
    
    function haversineDistance(lat1, lon1, lat2, lon2) {
        const R = 6371e3;
        const φ1 = lat1 * Math.PI/180;
        const φ2 = lat2 * Math.PI/180;
        const Δφ = (lat2-lat1) * Math.PI/180;
        const Δλ = (lon2-lon1) * Math.PI/180;

        const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
                  Math.cos(φ1) * Math.cos(φ2) *
                  Math.sin(Δλ/2) * Math.sin(Δλ/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));

        return R * c;
    }

    function checkGeozone(userLat, userLon, geozones) {
        for (const zone of geozones) {
            const distance = haversineDistance(userLat, userLon, zone.latitude, zone.longitude);
            if (distance <= zone.radius) {
                return true;
            }
        }
        return false;
    }
    
    function initMap(lat, lon, zoom = 16) {
        map = L.map("map").setView([lat, lon], zoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
    }

    async function loadUserGeozones() {
        try {
            updateLocationStatus('info', '<div class="loading-spinner me-2"></div>Detecting location...');
            
            const res = await fetch("/me");
            const data = await res.json();
            
            authenticatedUser = {
                id: data.id,
                name: data.name,
                email: data.email
            };
            
            console.log(`Authenticated user: ${authenticatedUser.name}`);
            
            const geozones = data.geozones;
            const canAttendAnywhere = data.can_attend_anywhere;

            if (geozones.length > 0) {
                const firstZone = geozones[0];
                initMap(firstZone.latitude, firstZone.longitude);

                geozones.forEach(zone => {
                    L.circle([zone.latitude, zone.longitude], {
                        color: "#3b82f6",
                        fillColor: "#3b82f6",
                        fillOpacity: 0.2,
                        radius: zone.radius
                    }).addTo(map).bindPopup(`<b>${zone.name}</b><br>Radius: ${zone.radius}m`);
                });
            } else {
                initMap(-6.200000, 106.816666);
            }

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    pos => {
                        userLocation = { 
                            lat: pos.coords.latitude, 
                            lon: pos.coords.longitude 
                        };

                        const userMarker = L.marker([userLocation.lat, userLocation.lon], {
                            icon: L.divIcon({
                                className: 'custom-user-marker',
                                html: '<div style="background: #ef4444; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3);"></div>',
                                iconSize: [20, 20],
                                iconAnchor: [10, 10]
                            })
                        }).addTo(map);

                        map.setView([userLocation.lat, userLocation.lon], 16);

                        if (canAttendAnywhere) {
                            isInGeozone = true;
                            updateLocationStatus('success', '<i class="ki-outline ki-check-circle me-2"></i>Can attend from anywhere');
                        } else {
                            isInGeozone = checkGeozone(userLocation.lat, userLocation.lon, geozones);
                            if (isInGeozone) {
                                updateLocationStatus('success', '<i class="ki-outline ki-check-circle me-2"></i>You are in authorized zone');
                            } else {
                                updateLocationStatus('warning', '<i class="ki-outline ki-cross-circle me-2"></i>You are outside authorized zones');
                            }
                        }
                        
                        updateButtonState();
                    },
                    err => {
                        if (canAttendAnywhere) {
                            isInGeozone = true;
                            updateLocationStatus('success', '<i class="ki-outline ki-check-circle me-2"></i>Can attend from anywhere (GPS not required)');
                        } else {
                            isInGeozone = false;
                            updateLocationStatus('danger', '<i class="ki-outline ki-cross-circle me-2"></i>GPS required for attendance');
                        }
                        updateButtonState();
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            }
        } catch (error) {
            updateLocationStatus('danger', '<i class="ki-outline ki-cross-circle me-2"></i>Error loading location data');
            isInGeozone = false;
            updateButtonState();
        }
    }

    // 🔥 NEW: Function to lock user and stop face detection
    function lockUser(userName, confidence) {
        if (isUserLocked) return;
        
        isUserLocked = true;
        lockedUserName = userName;
        currentDetectedUser = userName;
        
        // Stop face recognition interval
        if (faceRecognitionInterval) {
            clearInterval(faceRecognitionInterval);
            faceRecognitionInterval = null;
        }
        
        console.log(`🔒 User locked: ${userName} with confidence ${confidence.toFixed(1)}%`);
        
        // Draw final locked state on canvas
        drawLockedState(userName, confidence);
        
        // Update UI to locked state
        updateButtonState();
        
        // Show lock confirmation
        setTimeout(() => {
            updateStatusIndicator('recognized', `🔒 ${userName} - Locked & Ready`, false);
        }, 100);
    }
    
    // 🔥 NEW: Function to unlock user (for testing or reset)
    function unlockUser() {
        if (!isUserLocked) return;
        
        isUserLocked = false;
        lockedUserName = null;
        currentDetectedUser = null;
        consecutiveDetections = 0;
        
        console.log('🔓 User unlocked - Face detection resumed');
        
        // Clear canvas
        const canvas = overlay.getContext("2d");
        canvas.clearRect(0, 0, overlay.width, overlay.height);
        
        // Restart face recognition
        startFaceRecognition();
        
        updateStatusIndicator('searching', 'Searching for face...', true);
        updateButtonState();
    }
    
    // 🔥 NEW: Draw locked state on canvas
    function drawLockedState(userName, confidence) {
        const canvas = overlay.getContext("2d");
        canvas.clearRect(0, 0, overlay.width, overlay.height);
        
        // Draw lock indicator in center
        const centerX = overlay.width / 2;
        const centerY = overlay.height / 2;
        
        // Background
        canvas.fillStyle = 'rgba(16, 185, 129, 0.2)';
        canvas.fillRect(0, 0, overlay.width, overlay.height);
        
        // Lock icon background
        canvas.fillStyle = 'rgba(16, 185, 129, 0.9)';
        canvas.fillRect(centerX - 80, centerY - 40, 160, 80);
        
        // Lock text
        canvas.fillStyle = 'white';
        canvas.font = 'bold 18px Inter, sans-serif';
        canvas.textAlign = 'center';
        canvas.fillText('🔒 LOCKED', centerX, centerY - 15);
        
        canvas.font = '14px Inter, sans-serif';
        canvas.fillText(userName, centerX, centerY + 5);
        canvas.fillText(`${confidence.toFixed(1)}%`, centerX, centerY + 25);
    }

    function updateButtonState() {
        // 🔥 UPDATED: Simplified logic with user lock
        const faceDetected = isUserLocked ? true : (currentDetectedUser && currentDetectedUser !== "unknown");
        const locationValid = isInGeozone;
        
        // Use locked user or current detected user
        const detectedUser = isUserLocked ? lockedUserName : currentDetectedUser;
        const isAuthorizedUser = faceDetected && authenticatedUser && 
                                detectedUser === authenticatedUser.name;
        
        // Button active if all conditions met
        const canAbsen = faceDetected && locationValid && isAuthorizedUser;
        
        absenMasukBtn.disabled = !canAbsen;
        absenPulangBtn.disabled = !canAbsen;
        
        // Update status indicator
        if (!authenticatedUser) {
            updateStatusIndicator('unknown', 'Loading user data...', true);
        } else if (isUserLocked) {
            // Show locked status
            if (!isAuthorizedUser) {
                updateStatusIndicator('unknown', `🔒 ${lockedUserName} - Not your account!`);
            } else if (!locationValid) {
                updateStatusIndicator('location', `🔒 ${lockedUserName} - Outside authorized area`);
            } else {
                updateStatusIndicator('recognized', `🔒 ${lockedUserName} - Ready to attend`);
            }
        } else if (!currentDetectedUser) {
            updateStatusIndicator('searching', 'Searching for face...', true);
        } else if (currentDetectedUser === "unknown") {
            updateStatusIndicator('unknown', 'Face not registered in system');
        } else if (!isAuthorizedUser) {
            updateStatusIndicator('unknown', `⚠️ Face detected: ${currentDetectedUser} - Not your account!`);
        } else if (!locationValid) {
            updateStatusIndicator('location', `${currentDetectedUser} - Outside authorized area`);
        } else {
            updateStatusIndicator('recognized', `${currentDetectedUser} - Ready to attend`);
        }
    }

    // Face Recognition Functions
    function capturePhoto(vid) {
        const canvas = document.createElement("canvas");
        canvas.width = vid.videoWidth;
        canvas.height = vid.videoHeight;
        const ctx = canvas.getContext("2d");
        ctx.drawImage(vid, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL("image/jpeg");
    }

    async function loadModels() {
        updateStatusIndicator('searching', 'Loading AI models...', true);
        const modelPath = "/models";
        await faceapi.nets.tinyFaceDetector.loadFromUri(modelPath);
        await faceapi.nets.faceLandmark68Net.loadFromUri(modelPath);
        await faceapi.nets.faceRecognitionNet.loadFromUri(modelPath);
        updateStatusIndicator('searching', 'Models loaded! Starting camera...', false);
    }

    function startVideo() {
        navigator.mediaDevices.getUserMedia({ 
            video: { 
                width: { ideal: 320 },
                height: { ideal: 240 },
                facingMode: 'user'
            } 
        })
        .then(stream => {
            video.srcObject = stream;
            video.onloadedmetadata = () => {
                overlay.width = video.videoWidth;
                overlay.height = video.videoHeight;
            };
        })
        .catch(err => {
            updateStatusIndicator('unknown', 'Camera access denied');
            updateLocationStatus('danger', '<i class="ki-outline ki-cross-circle me-2"></i>Camera required for attendance');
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
            console.error("Error loading face descriptors:", error);
            return [];
        }
    }

    function createStrictFaceMatcher(labeledDescriptors, threshold = 0.4) {
        return {
            findBestMatch: (queryDescriptor) => {
                let bestMatch = { label: "unknown", distance: 1.0 };
                
                if (labeledDescriptors.length === 0) {
                    return bestMatch;
                }
                
                labeledDescriptors.forEach(({ label, descriptors }) => {
                    descriptors.forEach(descriptor => {
                        const distance = faceapi.euclideanDistance(queryDescriptor, descriptor);
                        if (distance < bestMatch.distance) {
                            bestMatch = { label, distance };
                        }
                    });
                });

                if (bestMatch.distance < threshold) {
                    console.log(`✅ Face recognized: ${bestMatch.label} (distance: ${bestMatch.distance.toFixed(3)})`);
                    return bestMatch;
                } else {
                    console.log(`❌ Face not recognized - closest match: ${bestMatch.label} (distance: ${bestMatch.distance.toFixed(3)}) - REJECTED (threshold: ${threshold})`);
                    return { label: "unknown", distance: bestMatch.distance };
                }
            }
        };
    }

    // 🔥 NEW: Optimized face recognition with user locking
    async function startFaceRecognition() {
        if (isUserLocked) {
            console.log('Face recognition skipped - user is locked');
            return;
        }
        
        const labeledDescriptors = await loadLabeledDescriptors();
        
        if (labeledDescriptors.length === 0) {
            console.warn("⚠️ No registered users found! All faces will be marked as unknown.");
            updateStatusIndicator('unknown', 'No registered users in system');
            return;
        }
        
        const faceMatcher = createStrictFaceMatcher(labeledDescriptors, 0.4);
        const canvas = overlay.getContext("2d");
        
        // 🔥 NEW: Use interval with longer delay to reduce CPU usage
        faceRecognitionInterval = setInterval(async () => {
            // Skip if user is already locked
            if (isUserLocked) {
                clearInterval(faceRecognitionInterval);
                return;
            }
            
            try {
                const detections = await faceapi
                    .detectAllFaces(video, new faceapi.TinyFaceDetectorOptions())
                    .withFaceLandmarks()
                    .withFaceDescriptors();

                if (detections.length > 0) {
                    canvas.clearRect(0, 0, overlay.width, overlay.height);
                    
                    const detection = detections[0]; // Only process first face
                    const box = detection.detection.box;
                    const { x, y, width, height } = box;
                    
                    // Scale coordinates
                    const scaleX = overlay.width / video.videoWidth;
                    const scaleY = overlay.height / video.videoHeight;
                    
                    const scaledX = x * scaleX;
                    const scaledY = y * scaleY;
                    const scaledWidth = width * scaleX;
                    const scaledHeight = height * scaleY;
                    
                    // Face recognition
                    const recognitionResult = faceMatcher.findBestMatch(detection.descriptor);
                    
                    // Draw box and label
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
                        
                        // 🔥 NEW: Check for consecutive detections
                        if (recognitionResult.label === authenticatedUser.name) {
                            if (currentDetectedUser === recognitionResult.label) {
                                consecutiveDetections++;
                            } else {
                                consecutiveDetections = 1;
                                currentDetectedUser = recognitionResult.label;
                            }
                            
                            // 🔥 NEW: Lock user after consecutive detections
                            if (consecutiveDetections >= requiredConsecutiveDetections) {
                                lockUser(recognitionResult.label, confidence);
                                return; // Exit the interval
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
                console.error('Face detection error:', error);
            }
            
        }, 300); // 🔥 Reduced frequency: 300ms instead of 100ms
    }

    // 🔥 UPDATED: Modified video play event
    video.addEventListener("play", () => {
        startFaceRecognition();
    });

    async function validateFaceDescriptorWithRetry(descriptor, userDescriptors, maxAttempts = 3, threshold = 0.45) {
        let bestResult = { isValid: false, user: null, confidence: 0, distance: 1.0 };
        
        for (let attempt = 1; attempt <= maxAttempts; attempt++) {
            console.log(`Face validation attempt ${attempt}/${maxAttempts}`);
            
            await new Promise(resolve => setTimeout(resolve, 200));
            
            const detections = await faceapi
                .detectAllFaces(video, new faceapi.TinyFaceDetectorOptions())
                .withFaceLandmarks()
                .withFaceDescriptors();
                
            if (detections.length === 0) {
                console.log(`Attempt ${attempt}: No face detected`);
                continue;
            }
            
            for (const userDesc of userDescriptors) {
                try {
                    const savedDescriptor = new Float32Array(JSON.parse(userDesc.face_descriptor));
                    const distance = faceapi.euclideanDistance(detections[0].descriptor, savedDescriptor);
                    const confidence = (1 - distance) * 100;
                    
                    console.log(`Attempt ${attempt} - User: ${userDesc.name}, Distance: ${distance.toFixed(3)}, Confidence: ${confidence.toFixed(1)}%`);
                    
                    if (distance < bestResult.distance) {
                        bestResult = {
                            isValid: distance < threshold,
                            user: userDesc.name,
                            confidence: confidence,
                            distance: distance
                        };
                    }
                    
                    if (distance < 0.3 && userDesc.name === authenticatedUser.name) {
                        console.log(`✅ Excellent match found on attempt ${attempt}`);
                        return bestResult;
                    }
                    
                } catch (error) {
                    console.error(`Error validating descriptor for user ${userDesc.name}:`, error);
                }
            }
            
            if (bestResult.isValid && bestResult.user === authenticatedUser.name) {
                console.log(`✅ Valid match found on attempt ${attempt}`);
                break;
            }
        }
        
        console.log(`Final result: ${bestResult.isValid ? 'VALID' : 'INVALID'} - User: ${bestResult.user}, Confidence: ${bestResult.confidence.toFixed(1)}%`);
        return bestResult;
    }

    async function submitAttendance(type) {
        // Use locked user if available
        const userToSubmit = isUserLocked ? lockedUserName : currentDetectedUser;
        
        if (!authenticatedUser) {
            Swal.fire({
                title: 'Authentication Error',
                text: 'Unable to verify your login session. Please refresh the page.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
            return;
        }

        if (!userToSubmit || userToSubmit === "unknown") {
            Swal.fire({
                title: 'Face Not Recognized',
                text: 'Your face is not registered in the system or not clearly detected.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return;
        }

        if (userToSubmit !== authenticatedUser.name) {
            Swal.fire({
                title: 'Unauthorized Access',
                html: `<div style="text-align: center;">
                        <i class="ki-outline ki-shield-cross fs-2x text-danger mb-3"></i>
                        <p><strong>Security Alert!</strong></p>
                        <p>Face detected: <span class="badge badge-light-primary">${userToSubmit}</span></p>
                        <p>Your account: <span class="badge badge-light-info">${authenticatedUser.name}</span></p>
                        <p class="text-muted mt-3">You can only use your own face for attendance.</p>
                    </div>`,
                icon: 'error',
                confirmButtonText: 'I Understand',
                confirmButtonColor: '#dc3545'
            });
            return;
        }

        if (!isInGeozone) {
            Swal.fire({
                title: 'Location Error',
                text: 'You are outside the authorized attendance area.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
            return;
        }

        const typeText = type === 'in' ? 'Check In' : 'Check Out';
        
        Swal.fire({
            title: 'Processing...',
            html: `<div style="text-align: center;">
                    <div class="spinner-border text-primary mb-3" role="status"></div>
                    <p>Processing ${typeText}...</p>
                    <p class="badge badge-light-success fs-6">${authenticatedUser.name}</p>
                    ${isUserLocked ? '<p class="badge badge-light-info fs-7">🔒 Secured Mode</p>' : ''}
                    <div class="progress mt-3" style="height: 6px;">
                        <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                    </div>
                </div>`,
            allowOutsideClick: false,
            showConfirmButton: false
        });

        try {
            const progressBar = document.querySelector('.progress-bar');
            if (progressBar) progressBar.style.width = '50%';
            
            const photo = capturePhoto(video);
            
            if (progressBar) progressBar.style.width = '100%';
            
            const submitResponse = await fetch("/attendance", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    name: userToSubmit,
                    photo: photo,
                    type: type,
                    latitude: userLocation?.lat,
                    longitude: userLocation?.lon,
                    authenticated_user_id: authenticatedUser.id,
                    is_locked_mode: isUserLocked // Send lock status
                })
            });
            
            const data = await submitResponse.json();
            
            if (submitResponse.ok) {
                Swal.fire({
                    title: 'Success!',
                    html: `<div style="text-align: center;">
                            <i class="ki-outline ki-check-circle fs-2x text-success mb-3"></i>
                            <p><strong>${data.message}</strong></p>
                            <p class="badge badge-light-success">${authenticatedUser.name}</p>
                            ${isUserLocked ? '<p class="badge badge-light-info fs-7 mt-2">🔒 Secured Mode</p>' : ''}
                        </div>`,
                    icon: 'success',
                    timer: 3000,
                    showConfirmButton: false
                });
                
                todayStatus.textContent = typeText + ' completed';
                
                // Temporarily disable buttons
                if (type === 'in') {
                    absenMasukBtn.disabled = true;
                    setTimeout(() => { updateButtonState(); }, 10000);
                } else {
                    absenPulangBtn.disabled = true;
                    setTimeout(() => { updateButtonState(); }, 10000);
                }
            } else {
                Swal.fire({
                    title: 'Server Error',
                    text: data.message,
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
            
        } catch (err) {
            console.error('Attendance submission error:', err);
            Swal.fire({
                title: 'Network Error',
                text: 'Failed to record attendance. Please check your connection and try again.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    }

    function updateUserInfo() {
        if (authenticatedUser) {
            const userInfoEl = document.querySelector('.attendance-container .text-center h1');
            if (userInfoEl && !document.getElementById('user-auth-badge')) {
                const authBadge = document.createElement('div');
                authBadge.id = 'user-auth-badge';
                authBadge.className = 'mt-2';
                authBadge.innerHTML = `
                    <div class="badge badge-light-success fs-6 px-3 py-2">
                        <i class="ki-outline ki-profile-user fs-6 me-1"></i>
                        Logged in as: ${authenticatedUser.name}
                    </div>
                    <button id="unlock-btn" class="btn btn-sm btn-light-warning ms-2" style="display: none;">
                        <i class="ki-outline ki-unlock fs-7 me-1"></i>
                        Unlock
                    </button>
                `;
                userInfoEl.parentNode.insertBefore(authBadge, userInfoEl.nextSibling);
                
                // 🔥 NEW: Add unlock button functionality
                document.getElementById('unlock-btn').addEventListener('click', () => {
                    Swal.fire({
                        title: 'Unlock Face Detection?',
                        text: 'This will restart face recognition scanning.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, Unlock',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            unlockUser();
                        }
                    });
                });
            }
        }
    }
    
    // 🔥 NEW: Show/hide unlock button based on lock status
    function updateUnlockButton() {
        const unlockBtn = document.getElementById('unlock-btn');
        if (unlockBtn) {
            unlockBtn.style.display = isUserLocked ? 'inline-block' : 'none';
        }
    }
    
    // 🔥 NEW: Override updateButtonState to include unlock button update
    const originalUpdateButtonState = updateButtonState;
    updateButtonState = function() {
        originalUpdateButtonState();
        updateUnlockButton();
    };

    // Event listeners
    absenMasukBtn.addEventListener('click', () => submitAttendance('in'));
    absenPulangBtn.addEventListener('click', () => submitAttendance('out'));
    
    // 🔥 NEW: Add keyboard shortcut for unlock (for testing)
    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey && e.shiftKey && e.key === 'U') {
            e.preventDefault();
            if (isUserLocked) {
                unlockUser();
            }
        }
    });

    // Initialize
    (async () => {
        await loadModels();
        startVideo();
        await loadUserGeozones();
        updateUserInfo();
    })();
});
</script>
@endpush
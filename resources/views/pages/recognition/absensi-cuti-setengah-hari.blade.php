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
            <h1 class="text-black mb-3 fw-bold">Absensi Cuti Setengah Hari</h1>
            <p class="text-black-50 fs-5">Face Recognition untuk Cuti Setengah Hari</p>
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
                    
                    {{-- 🔥 SINGLE BUTTON: Hanya Check In --}}
                    <div class="attendance-buttons justify-content-center">
                        <button id="absenCutiBtn" class="btn btn-attendance btn-check-in" disabled style="min-width: 250px;">
                            <i class="ki-outline ki-time fs-4 me-2"></i>
                            Check Out Cuti Setengah Hari
                        </button>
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
                                    <div class="symbol-label bg-warning">
                                        <i class="ki-outline ki-time fs-6 text-white"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fs-7 text-muted">Type</div>
                                    <div class="fw-bold">Cuti ½ Hari</div>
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
<script>
document.addEventListener("DOMContentLoaded", function () {
    let map;
    let currentDetectedUser = null;
    let userLocation = null;
    let isInGeozone = false;
    let authenticatedUser = null;
    
    let isUserLocked = false;
    let lockedUserName = null;
    let faceRecognitionInterval = null;
    let consecutiveDetections = 0;
    let requiredConsecutiveDetections = 2;
    let detectionFPS = 2;
    let isProcessing = false;
    let faceMatcher = null;
    let modelsLoaded = false;
    
    let mapInitialized = false;
    let mapLoadRequested = false;
    let videoStarted = false;
    let geozonesData = null;
    
    // DOM Elements
    const video = document.getElementById('video');
    const overlay = document.getElementById('overlay');
    const statusIndicator = document.getElementById('status-indicator');
    const statusText = document.getElementById('status-text');
    const absenCutiBtn = document.getElementById('absenCutiBtn'); // 🔥 Single button
    const locationStatus = document.getElementById('location-status');
    const currentTimeEl = document.getElementById('current-time');
    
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
    
    function updateLocationStatus(type, message) {
        const alertClasses = {
            'info': 'alert-info',
            'success': 'alert-success', 
            'warning': 'alert-warning',
            'danger': 'alert-danger'
        };
        
        requestAnimationFrame(() => {
            locationStatus.className = `alert ${alertClasses[type]} d-flex align-items-center`;
            locationStatus.innerHTML = message;
        });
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

    // Akurasi lokasi ikut dihitung (laptop tanpa GPS), toleransi maks 100 m (sama dengan server).
    function checkGeozone(userLat, userLon, geozones, accuracy) {
        const tol = Math.min(Math.max(Number(accuracy) || 0, 0), 100);
        for (const zone of geozones) {
            const distance = haversineDistance(userLat, userLon, zone.latitude, zone.longitude);
            if (distance - tol <= zone.radius) {
                return true;
            }
        }
        return false;
    }
    
    function initMapWhenNeeded() {
        if (mapInitialized || mapLoadRequested) return;
        
        mapLoadRequested = true;
        console.log('🗺️ Loading map...');
        
        setTimeout(() => {
            if (!geozonesData) return;
            
            const { geozones, userLat, userLon } = geozonesData;
            
            try {
                const lat = geozones.length > 0 ? geozones[0].latitude : -6.200000;
                const lon = geozones.length > 0 ? geozones[0].longitude : 106.816666;
                
                map = L.map("map", {
                    preferCanvas: true,
                    zoomControl: true,
                    attributionControl: false
                }).setView([lat, lon], 16);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 18,
                    updateWhenIdle: true,
                    updateWhenZooming: false,
                    keepBuffer: 2
                }).addTo(map);
                
                geozones.forEach(zone => {
                    L.circle([zone.latitude, zone.longitude], {
                        color: "#3b82f6",
                        fillColor: "#3b82f6",
                        fillOpacity: 0.2,
                        radius: zone.radius,
                        weight: 2
                    }).addTo(map).bindPopup(`<b>${zone.name}</b><br>Radius: ${zone.radius}m`);
                });
                
                if (userLat && userLon) {
                    L.marker([userLat, userLon], {
                        icon: L.divIcon({
                            className: 'custom-user-marker',
                            html: '<div style="background: #ef4444; width: 16px; height: 16px; border-radius: 50%; border: 2px solid white; box-shadow: 0 1px 3px rgba(0,0,0,0.3);"></div>',
                            iconSize: [16, 16],
                            iconAnchor: [8, 8]
                        })
                    }).addTo(map);
                    
                    map.setView([userLat, userLon], 16);
                }
                
                mapInitialized = true;
                console.log('✅ Map loaded');
                
            } catch (error) {
                console.error('Map initialization error:', error);
            }
        }, 2000);
    }
    
    function setupMapLazyLoad() {
        const mapContainer = document.getElementById('map');
        if (!mapContainer) return;
        
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        console.log('🗺️ Map visible, loading...');
                        initMapWhenNeeded();
                        observer.disconnect();
                    }
                });
            }, {
                rootMargin: '50px'
            });
            
            observer.observe(mapContainer);
        } else {
            setTimeout(initMapWhenNeeded, 3000);
        }
    }

    async function loadUserGeozones() {
        try {
            updateLocationStatus('info', '<div class="loading-spinner me-2"></div>Detecting location...');
            
            // 🔥 UBAH: Endpoint ke /me-cuti (dari controller kita)
            const res = await fetch("/me-cuti");
            const data = await res.json();
            
            authenticatedUser = {
                id: data.id,
                name: data.name,
                email: data.email
            };
            
            console.log(`✅ Authenticated: ${authenticatedUser.name}`);
            
            const geozones = data.geozones;
            const canAttendAnywhere = data.can_attend_anywhere;

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    pos => {
                        userLocation = { 
                            lat: pos.coords.latitude, 
                            lon: pos.coords.longitude,
                            accuracy: pos.coords.accuracy
                        };

                        geozonesData = {
                            geozones: geozones,
                            userLat: userLocation.lat,
                            userLon: userLocation.lon
                        };
                        
                        setupMapLazyLoad();

                        if (canAttendAnywhere) {
                            isInGeozone = true;
                            updateLocationStatus('success', '<i class="ki-outline ki-check-circle me-2"></i>Can attend from anywhere');
                        } else {
                            isInGeozone = checkGeozone(userLocation.lat, userLocation.lon, geozones, userLocation.accuracy);
                            if (isInGeozone) {
                                updateLocationStatus('success', '<i class="ki-outline ki-check-circle me-2"></i>In authorized zone');
                            } else {
                                updateLocationStatus('warning', '<i class="ki-outline ki-cross-circle me-2"></i>Outside authorized zones');
                            }
                        }
                        
                        updateButtonState();
                    },
                    err => {
                        geozonesData = {
                            geozones: geozones,
                            userLat: null,
                            userLon: null
                        };
                        setupMapLazyLoad();
                        
                        if (canAttendAnywhere) {
                            isInGeozone = true;
                            updateLocationStatus('success', '<i class="ki-outline ki-check-circle me-2"></i>Can attend anywhere');
                        } else {
                            isInGeozone = false;
                            updateLocationStatus('danger', '<i class="ki-outline ki-cross-circle me-2"></i>GPS required');
                        }
                        updateButtonState();
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            } else {
                geozonesData = {
                    geozones: geozones,
                    userLat: null,
                    userLon: null
                };
                setupMapLazyLoad();
            }
        } catch (error) {
            console.error('Location error:', error);
            updateLocationStatus('danger', '<i class="ki-outline ki-cross-circle me-2"></i>Error loading location');
            isInGeozone = false;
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

    function updateButtonState() {
        const faceDetected = isUserLocked ? true : (currentDetectedUser && currentDetectedUser !== "unknown");
        const locationValid = isInGeozone;
        
        const detectedUser = isUserLocked ? lockedUserName : currentDetectedUser;
        const isAuthorizedUser = faceDetected && authenticatedUser && 
                                detectedUser === authenticatedUser.name;
        
        const canAbsen = faceDetected && locationValid && isAuthorizedUser;
        
        // 🔥 UBAH: Hanya 1 button
        requestAnimationFrame(() => {
            absenCutiBtn.disabled = !canAbsen;
        });
        
        if (!authenticatedUser) {
            updateStatusIndicator('unknown', 'Loading...', true);
        } else if (isUserLocked) {
            if (!isAuthorizedUser) {
                updateStatusIndicator('unknown', `🔒 ${lockedUserName} - Not your account!`);
            } else if (!locationValid) {
                updateStatusIndicator('location', `🔒 ${lockedUserName} - Outside area`);
            } else {
                updateStatusIndicator('recognized', `🔒 ${lockedUserName} - Ready`);
            }
        } else if (!currentDetectedUser) {
            updateStatusIndicator('searching', 'Searching...', true);
        } else if (currentDetectedUser === "unknown") {
            updateStatusIndicator('unknown', 'Face not registered');
        } else if (!isAuthorizedUser) {
            updateStatusIndicator('unknown', `⚠️ ${currentDetectedUser} - Not your account!`);
        } else if (!locationValid) {
            updateStatusIndicator('location', `${currentDetectedUser} - Outside area`);
        } else {
            updateStatusIndicator('recognized', `${currentDetectedUser} - Ready`);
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
            updateStatusIndicator('searching', 'Warming up AI...', false);
            
        } catch (error) {
            console.error('Model loading error:', error);
            updateStatusIndicator('unknown', 'Failed to load models');
        }
    }

    function startVideo() {
        if (videoStarted) return;
        
        // iPhone/iPad: resolusi rendah membuat Safari memotong sensor (kamera nge-zoom).
        const isIOS = /iP(hone|ad|od)/.test(navigator.userAgent)
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        navigator.mediaDevices.getUserMedia({
            video: {
                width: { ideal: isIOS ? 1280 : 640 },
                height: { ideal: isIOS ? 720 : 480 },
                facingMode: 'user',
                frameRate: { ideal: isIOS ? 15 : 20, max: 30 }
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
            updateLocationStatus('danger', '<i class="ki-outline ki-cross-circle me-2"></i>Camera required');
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

                if (bestMatch.distance < threshold) {
                    return bestMatch;
                } else {
                    return { label: "unknown", distance: bestMatch.distance };
                }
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
                console.log(`📊 Avg detection time: ${avgTime}ms | FPS: ${detectionFPS} | Checks: ${detectionCount}`);
            }
        };
        setInterval(performanceLog, 10000);
        
        faceRecognitionInterval = setInterval(async () => {
            if (isUserLocked || isProcessing) {
                return;
            }
            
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
                                console.log(`⚡ Instant lock! Detection time: ${detectionTime.toFixed(2)}ms`);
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

    // 🔥 SUBMIT ABSENSI CUTI SETENGAH HARI
    async function submitAbsensiCuti() {
        const userToSubmit = isUserLocked ? lockedUserName : currentDetectedUser;
        
        if (!authenticatedUser) {
            Swal.fire({
                title: 'Error',
                text: 'Unable to verify session. Please refresh.',
                icon: 'error'
            });
            return;
        }

        if (!userToSubmit || userToSubmit === "unknown") {
            Swal.fire({
                title: 'Face Not Recognized',
                text: 'Your face is not detected clearly.',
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

        if (!isInGeozone) {
            Swal.fire({
                title: 'Location Error',
                text: 'Outside authorized area.',
                icon: 'error'
            });
            return;
        }
        
        // 🔥 Disable button to prevent double submission
        absenCutiBtn.disabled = true;
        
        Swal.fire({
            title: 'Processing...',
            html: '<div class="spinner-border text-primary mb-3"></div><p>Check In Cuti Setengah Hari</p>',
            allowOutsideClick: false,
            showConfirmButton: false
        });

        try {
            const photo = capturePhoto(video);
            
            // 🔥 UBAH: Endpoint ke /absensicutisetengahhari
            const submitResponse = await fetch("/absensicutisetengahhari", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    name: userToSubmit,
                    photo: photo,
                    latitude: userLocation?.lat,
                    longitude: userLocation?.lon,
                    accuracy: userLocation?.accuracy,
                    authenticated_user_id: authenticatedUser.id,
                    is_locked_mode: isUserLocked
                })
            });
            
            const data = await submitResponse.json();
            
            if (submitResponse.ok) {
                console.log('✅ Absensi cuti setengah hari saved:', data);
                
                // 🔥 Delay untuk pastikan server commit data
                await new Promise(resolve => setTimeout(resolve, 500));
                
                // ✅ Success alert dengan auto redirect
                Swal.fire({
                    title: 'Berhasil!',
                    html: `<div class="text-start">
                        <p class="mb-2"><strong>Absensi Cuti Setengah Hari</strong></p>
                        <p class="mb-1"><i class="ki-outline ki-user me-2"></i>${data.user}</p>
                        <p class="mb-1"><i class="ki-outline ki-time me-2"></i>Waktu: ${data.time}</p>
                        <p class="text-success mb-0"><i class="ki-outline ki-check-circle me-2"></i>Verified</p>
                    </div>`,
                    icon: 'success',
                    timer: 3000,
                    timerProgressBar: true,
                    showConfirmButton: false
                }).then(() => {
                    // Redirect ke halaman index atau report
                    window.location.href = "{{ route('attendancereport.index') }}";
                });
                
            } else {
                // ❌ Error dari server
                console.error('Server error:', data);
                Swal.fire({
                    title: 'Error',
                    text: data.message,
                    icon: 'error'
                });
                
                // Re-enable button
                updateButtonState();
            }
            
        } catch (err) {
            console.error('Submission error:', err);
            Swal.fire({
                title: 'Network Error',
                text: 'Failed to record. Check connection.',
                icon: 'error'
            });
            
            // Re-enable button
            updateButtonState();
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

    // 🔥 Event listener untuk button cuti
    absenCutiBtn.addEventListener('click', submitAbsensiCuti);
    
    // Keyboard shortcut untuk unlock
    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey && e.shiftKey && e.key === 'U') {
            e.preventDefault();
            if (isUserLocked) unlockUser();
        }
    });

    // 🚀 INITIALIZATION
    (async () => {
        // Priority 1: Load user session
        await loadUserGeozones();
        
        // Priority 2: Load AI models
        await loadModels();
        
        // Priority 3: Start video
        startVideo();
        
        // Priority 4: Update UI
        setTimeout(() => {
            updateUserInfo();
        }, 1500);
    })();
});
</script>
@endpush
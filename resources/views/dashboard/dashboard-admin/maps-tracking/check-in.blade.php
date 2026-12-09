@extends('layouts.master')
@section('butuh-peta', '1')

@section('title', 'Maps Tracking - Attendance')

@section('content')
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Toolbar-->
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-xxl d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0">
                    Maps Tracking
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.admin') }}" class="text-muted text-hover-primary">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-400 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Attendance</li>
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-400 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-muted">Maps Tracking</li>
                </ul>
            </div>
        </div>
    </div>
    <!--end::Toolbar-->

    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">
            
            <!--begin::Card-->
            <div class="card">
                <!--begin::Card header-->
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <div class="d-flex align-items-center gap-3">
                            <div class="position-relative">
                                <i class="ki-duotone ki-calendar fs-3 position-absolute ms-5">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                <input type="date" 
                                       class="form-control form-control-solid w-250px ps-13" 
                                       id="date-filter"
                                       value="{{ $date }}" />
                            </div>
                            <div class="position-relative">
                                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                <input type="text" 
                                       class="form-control form-control-solid w-250px ps-13" 
                                       id="user-search"
                                       placeholder="Search user..." />
                            </div>
                        </div>
                    </div>
                    <div class="card-toolbar">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge badge-light-primary fs-7">
                                <i class="ki-duotone ki-geolocation fs-5 me-1">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Total Check-in: <span id="total-checkin">{{ count($attendances) }}</span>
                            </span>
                        </div>
                    </div>
                </div>
                <!--end::Card header-->

                <!--begin::Card body-->
                <div class="card-body pt-0">
                    <!--begin::Map container-->
                    <div id="map" style="height: 600px; border-radius: 0.625rem;" class="rounded"></div>
                    <!--end::Map container-->
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->

        </div>
    </div>
    <!--end::Content-->
</div>
@endsection

@push('css')
<style>
    .leaflet-popup-content-wrapper {
        border-radius: 0.625rem;
        padding: 0;
    }
    .leaflet-popup-content {
        margin: 0;
        min-width: 250px;
    }
    .popup-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 15px;
        border-radius: 0.625rem 0.625rem 0 0;
    }
    .popup-body {
        padding: 15px;
    }
    .popup-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        border: 3px solid white;
        object-fit: cover;
    }
    .info-item {
        display: flex;
        align-items: center;
        margin-bottom: 8px;
    }
    .info-item i {
        margin-right: 8px;
        color: #7239ea;
    }
    .marker-cluster-small {
        background-color: rgba(181, 226, 140, 0.6);
    }
    .marker-cluster-small div {
        background-color: rgba(110, 204, 57, 0.6);
    }
    .marker-cluster-medium {
        background-color: rgba(241, 211, 87, 0.6);
    }
    .marker-cluster-medium div {
        background-color: rgba(240, 194, 12, 0.6);
    }
    .marker-cluster-large {
        background-color: rgba(253, 156, 115, 0.6);
    }
    .marker-cluster-large div {
        background-color: rgba(241, 128, 23, 0.6);
    }
    .search-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border: 1px solid #e4e6ef;
        border-radius: 0.625rem;
        max-height: 300px;
        overflow-y: auto;
        z-index: 1000;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        display: none;
        margin-top: 5px;
    }
    .search-results.show {
        display: block;
    }
    .search-result-item {
        padding: 10px 15px;
        cursor: pointer;
        border-bottom: 1px solid #f5f8fa;
        transition: all 0.2s;
    }
    .search-result-item:last-child {
        border-bottom: none;
    }
    .search-result-item:hover {
        background-color: #f5f8fa;
    }
    .search-result-item.selected {
        background-color: #e8f5e9;
    }
    .highlight-marker {
        animation: bounce 0.5s ease-in-out 3;
    }
    @keyframes bounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }
    .d-flex.align-items-center.gap-3 .position-relative {
    display: flex;
    align-items: center;
}

.position-relative i {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    color: #5E6278; /* warna abu lembut */
}

input.form-control.form-control-solid {
    height: 45px;
    line-height: 45px;
    padding-left: 45px !important; /* beri ruang cukup untuk ikon */
}

</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Data dari controller
        const attendances = @json($attendances);
        
        // Initialize map
        const map = L.map('map').setView([-6.2088, 106.8456], 12); // Default Jakarta
        
        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: 19
        }).addTo(map);
        
        // Custom marker icon
        const customIcon = L.divIcon({
            className: 'custom-marker',
            html: `<div style="background-color: #7239ea; width: 30px; height: 30px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center;">
                    <i class="ki-duotone ki-user fs-5 text-white">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                   </div>`,
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -15]
        });
        
        // Store markers for search functionality
        const markers = {};
        
        // Add markers
        if (attendances.length > 0) {
            const bounds = [];
            
            attendances.forEach(function(attendance) {
                const marker = L.marker([attendance.lat, attendance.lng], {
                    icon: customIcon
                }).addTo(map);
                
                // Store marker reference
                markers[attendance.id] = marker;
                
                // Popup content
                const popupContent = `
                    <div class="popup-header">
                        <div class="d-flex align-items-center">
                            ${attendance.photo_in ? 
                                `<img src="${attendance.photo_in}" class="popup-avatar me-3" alt="User Photo">` :
                                `<div class="popup-avatar me-3 bg-light-primary d-flex align-items-center justify-content-center">
                                    <i class="ki-duotone ki-user fs-2x text-primary">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                 </div>`
                            }
                            <div>
                                <div class="fw-bold fs-6">${attendance.user_name}</div>
                                <div class="fs-7 opacity-75">${attendance.user_email}</div>
                            </div>
                        </div>
                    </div>
                    <div class="popup-body">
                        <div class="info-item">
                            <i class="ki-duotone ki-time fs-5">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <span class="fw-semibold fs-7">Check In:</span>
                            <span class="ms-2 fs-7">${attendance.time_in}</span>
                        </div>
                        ${attendance.time_out !== '-' ? `
                        <div class="info-item">
                            <i class="ki-duotone ki-time fs-5">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <span class="fw-semibold fs-7">Check Out:</span>
                            <span class="ms-2 fs-7">${attendance.time_out}</span>
                        </div>
                        ` : ''}
                        <div class="info-item">
                            <i class="ki-duotone ki-geolocation fs-5">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <span class="fs-8 text-muted">${attendance.lat.toFixed(6)}, ${attendance.lng.toFixed(6)}</span>
                        </div>
                    </div>
                `;
                
                marker.bindPopup(popupContent, {
                    maxWidth: 300
                });
                
                bounds.push([attendance.lat, attendance.lng]);
            });
            
            // Fit map to show all markers
            if (bounds.length > 0) {
                map.fitBounds(bounds, { padding: [50, 50] });
            }
        } else {
            // Show message if no data
            const noDataMessage = L.popup()
                .setLatLng([-6.2088, 106.8456])
                .setContent('<div class="text-center p-3"><i class="ki-duotone ki-information-5 fs-3x text-warning mb-3"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i><div class="fw-bold">Tidak ada data check-in untuk tanggal ini</div></div>')
                .openOn(map);
        }
        
        // Date filter
        document.getElementById('date-filter').addEventListener('change', function() {
            const selectedDate = this.value;
            window.location.href = `{{ route('maps.tracking') }}?date=${selectedDate}`;
        });
        
        // Search functionality
        const searchInput = document.getElementById('user-search');
        const searchWrapper = searchInput.parentElement;
        
        // Create search results container
        const searchResults = document.createElement('div');
        searchResults.className = 'search-results';
        searchWrapper.appendChild(searchResults);
        
        let selectedIndex = -1;
        
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            searchResults.innerHTML = '';
            selectedIndex = -1;
            
            if (query.length === 0) {
                searchResults.classList.remove('show');
                return;
            }
            
            const filtered = attendances.filter(att => 
                att.user_name.toLowerCase().includes(query) || 
                att.user_email.toLowerCase().includes(query)
            );
            
            if (filtered.length > 0) {
                filtered.forEach((att, index) => {
                    const item = document.createElement('div');
                    item.className = 'search-result-item';
                    item.innerHTML = `
                        <div class="d-flex align-items-center">
                            ${att.photo_in ? 
                                `<img src="${att.photo_in}" class="rounded me-3" width="35" height="35" style="object-fit: cover;" alt="User Photo">` :
                                `<div class="bg-light-primary rounded me-3 d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                    <i class="ki-duotone ki-user fs-6 text-primary">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                 </div>`
                            }
                            <div>
                                <div class="fw-bold fs-7">${att.user_name}</div>
                                <div class="fs-8 text-muted">${att.user_email}</div>
                            </div>
                        </div>
                    `;
                    
                    item.addEventListener('click', function() {
                        focusOnMarker(att);
                        searchResults.classList.remove('show');
                        searchInput.value = att.user_name;
                    });
                    
                    searchResults.appendChild(item);
                });
                
                searchResults.classList.add('show');
            } else {
                searchResults.innerHTML = '<div class="search-result-item text-center text-muted">Tidak ada hasil</div>';
                searchResults.classList.add('show');
            }
        });
        
        // Keyboard navigation
        searchInput.addEventListener('keydown', function(e) {
            const items = searchResults.querySelectorAll('.search-result-item');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (selectedIndex < items.length - 1) {
                    selectedIndex++;
                    updateSelectedItem(items);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (selectedIndex > 0) {
                    selectedIndex--;
                    updateSelectedItem(items);
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (selectedIndex >= 0 && items[selectedIndex]) {
                    items[selectedIndex].click();
                }
            } else if (e.key === 'Escape') {
                searchResults.classList.remove('show');
            }
        });
        
        function updateSelectedItem(items) {
            items.forEach((item, index) => {
                if (index === selectedIndex) {
                    item.classList.add('selected');
                    item.scrollIntoView({ block: 'nearest' });
                } else {
                    item.classList.remove('selected');
                }
            });
        }
        
        // Focus on marker function
        function focusOnMarker(attendance) {
            const marker = markers[attendance.id];
            if (marker) {
                // Zoom to marker
                map.setView([attendance.lat, attendance.lng], 16, {
                    animate: true,
                    duration: 1
                });
                
                // Open popup
                setTimeout(() => {
                    marker.openPopup();
                    
                    // Add bounce animation
                    const markerElement = marker.getElement();
                    if (markerElement) {
                        markerElement.classList.add('highlight-marker');
                        setTimeout(() => {
                            markerElement.classList.remove('highlight-marker');
                        }, 1500);
                    }
                }, 500);
            }
        }
        
        // Close search results when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchWrapper.contains(e.target)) {
                searchResults.classList.remove('show');
            }
        });
    });
</script>
@endpush
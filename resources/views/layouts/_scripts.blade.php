{{-- <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script> --}}
{{-- Library berat hanya dimuat di halaman yang memintanya lewat @section('butuh-...') --}}
@hasSection('butuh-faceapi')
<script src="{{ asset('assets/js/face-api.js') }}"></script>
@endif

<script>
    var hostUrl = "{{ asset('assets/') }}";
</script>

{{-- <script src="{{ asset('assets/plugins/custom/leaflet/leaflet.bundle.js') }}" ></script> --}}
<script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
<script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
@if(Auth::check() && Auth::user()->role === 'user')
{{-- Pesan sukses karyawan tampil sebagai modal bawah bergaya app (menggantikan popup/toast sukses) --}}
<script src="{{ asset('assets/js/haadhir-sheet.js') }}?v=1"></script>
<script>
    // PWA: bisa dipasang ke layar utama HP (buka full layar). SW tidak menyimpan data pribadi.
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/haadhir-sw.js', { scope: '/' }).catch(() => {}));
    }
</script>
@endif
<script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
@hasSection('butuh-kalender')
<script src="{{ asset('assets/plugins/custom/fullcalendar/fullcalendar.bundle.js') }}"></script>
@endif
<script src="{{ asset('assets/js/custom/mobile-nav.js') }}"></script>
@hasSection('butuh-peta')
<script src="{{ asset('leaflet/leaflet.js') }}"></script>
@endif
@auth
<script src="{{ asset('assets/js/haadhir-csrf.js') }}?v=1" data-url="{{ route('csrf.refresh') }}"></script>
@if(config('realtime.enabled') && config('realtime.app_key'))
@php
    $rtUser = auth()->user();
    $rtChannels = [
        'private-user.' . $rtUser->id,
        'haadhir.announcements',
    ];
    if ($rtUser->karyawan_id) {
        $rtChannels[] = 'private-atasan.' . $rtUser->karyawan_id;
    }
    if ($rtUser->role === 'admin') {
        $rtChannels[] = 'private-admin.attendance';
    }
    $rtConfig = [
        'enabled' => true,
        'appKey' => config('realtime.app_key'),
        'wsPath' => config('realtime.ws_path', '/ws'),
        'wsUrl' => config('realtime.ws_url'),
        'authEndpoint' => url('/broadcasting/auth'),
        'csrfToken' => csrf_token(),
        'channels' => $rtChannels,
    ];
@endphp
<script>
    window.__HAADHIR_REALTIME__ = @json($rtConfig);
</script>
<script src="{{ asset('assets/js/haadhir-realtime.js') }}?v=3"></script>
@endif
@endauth
@stack('scripts')
{{-- <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script> --}}
<script src="{{ asset('assets/js/face-api.js') }}"></script>

<script>
    var hostUrl = "{{ asset('assets/') }}";
</script>

{{-- <script src="{{ asset('assets/plugins/custom/leaflet/leaflet.bundle.js') }}" ></script> --}}
<script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
<script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
<script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script src="{{ asset('assets/plugins/custom/fullcalendar/fullcalendar.bundle.js') }}"></script>
<script src="{{ asset('assets/js/widgets.bundle.js') }}"></script>
<script src="{{ asset('assets/js/custom/widgets.js') }}"></script>
<script src="{{ asset('assets/js/custom/apps/chat/chat.js') }}"></script>
<script src="{{ asset('assets/js/custom/utilities/modals/upgrade-plan.js') }}"></script>
<script src="{{ asset('assets/js/custom/utilities/modals/create-app.js') }}"></script>
<script src="{{ asset('assets/js/custom/utilities/modals/users-search.js') }}"></script>
<script src="{{ asset('assets/js/custom/mobile-nav.js') }}"></script>
<script src="{{ asset('leaflet/leaflet.js') }}"></script>
@auth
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
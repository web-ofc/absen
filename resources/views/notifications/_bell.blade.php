{{-- Lonceng notifikasi topbar: 8 terbaru + jumlah belum dibaca (tabel notifications, sama dengan app). --}}
@php
    $authUser = Auth::user();
    $bellUnread = $authUser ? $authUser->unreadNotifications()->count() : 0;
    $bellItems = $authUser ? $authUser->notifications()->latest()->limit(8)->get() : collect();
@endphp
<div class="app-navbar-item ms-1 ms-md-4">
    <a href="#" class="btn btn-icon btn-custom btn-icon-muted btn-active-light btn-active-color-primary w-35px h-35px position-relative"
       data-kt-menu-trigger="{default: 'click', lg: 'click'}" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end"
       aria-label="Notifikasi">
        <i class="ki-outline ki-notification-on fs-1" id="hdBellIcon"></i>
        <span id="hdBellBadge" class="position-absolute top-0 start-100 translate-middle badge badge-circle badge-danger fs-9 w-20px h-20px {{ $bellUnread > 0 ? '' : 'd-none' }}">
            {{ $bellUnread > 99 ? '99+' : $bellUnread }}
        </span>
    </a>
    <div class="menu menu-sub menu-sub-dropdown menu-column w-325px w-lg-375px hd-bell-menu" data-kt-menu="true">
        <div class="d-flex align-items-center justify-content-between px-6 py-5 border-bottom">
            <div>
                <div class="fw-bold fs-5 text-gray-900">Notifikasi</div>
                <div class="text-muted fs-8" id="hdBellSub">{{ $bellUnread > 0 ? $bellUnread.' belum dibaca' : 'Semua sudah dibaca' }}</div>
            </div>
            <form method="POST" action="{{ route('notifications.read-all') }}" id="hdBellReadAll" class="{{ $bellUnread > 0 ? '' : 'd-none' }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-light-primary py-2 px-3 fs-8">Tandai dibaca</button>
            </form>
        </div>
        <div class="scroll-y mh-375px" id="hdBellList">
            @include('notifications._bell_items', ['bellItems' => $bellItems])
        </div>
        <div class="py-3 text-center border-top">
            <a href="{{ route('notifications.index') }}" class="btn btn-color-gray-700 btn-active-color-primary btn-sm">
                Lihat semua <i class="ki-outline ki-arrow-right fs-5"></i>
            </a>
        </div>
    </div>
</div>

{{-- Penyegaran berkala: lonceng ikut ter-update tanpa muat ulang halaman. --}}
<script>
(function () {
    if (window.__hdBell) return;
    window.__hdBell = true;
    const URL = "{{ route('notifications.summary') }}";
    let last = {{ (int) $bellUnread }};
    let busy = false;

    function toastNew(title) {
        const el = document.createElement('div');
        el.className = 'hd-bell-toast';
        el.textContent = title;
        document.body.appendChild(el);
        requestAnimationFrame(() => el.classList.add('show'));
        setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 300); }, 4200);
    }

    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const res = await fetch(URL, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const d = await res.json();
            const badge = document.getElementById('hdBellBadge');
            const sub = document.getElementById('hdBellSub');
            const list = document.getElementById('hdBellList');
            const readAll = document.getElementById('hdBellReadAll');
            if (badge) {
                badge.textContent = d.unread > 99 ? '99+' : d.unread;
                badge.classList.toggle('d-none', d.unread <= 0);
            }
            if (sub) sub.textContent = d.unread > 0 ? d.unread + ' belum dibaca' : 'Semua sudah dibaca';
            if (readAll) readAll.classList.toggle('d-none', d.unread <= 0);
            if (list && typeof d.html === 'string') list.innerHTML = d.html;
            if (d.unread > last && d.latest_title) {
                toastNew(d.latest_title);
                document.getElementById('hdBellIcon')?.classList.add('hd-bell-ring');
                setTimeout(() => document.getElementById('hdBellIcon')?.classList.remove('hd-bell-ring'), 1200);
            }
            last = d.unread;
        } catch (e) { /* offline: coba lagi nanti */ }
        finally { busy = false; }
    }

    setInterval(refresh, 20000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
})();
</script>
<style>
    .hd-bell-toast {
        position: fixed; right: 20px; top: 76px; z-index: 2000; max-width: 320px;
        background: #0f1e46; color: #fff; padding: 12px 16px; border-radius: 14px;
        font-size: 13px; font-weight: 600; box-shadow: 0 12px 28px rgba(15, 30, 70, .28);
        opacity: 0; transform: translateY(-8px); transition: opacity .25s, transform .25s;
    }
    .hd-bell-toast.show { opacity: 1; transform: translateY(0); }
    @keyframes hdRing { 0%,100% { transform: rotate(0); } 20% { transform: rotate(14deg); } 40% { transform: rotate(-12deg); } 60% { transform: rotate(8deg); } 80% { transform: rotate(-5deg); } }
    .hd-bell-ring { display: inline-block; animation: hdRing .9s ease; }
</style>

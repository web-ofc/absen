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
        <i class="ki-outline ki-notification-on fs-1"></i>
        @if($bellUnread > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge badge-circle badge-danger fs-9 w-20px h-20px">
                {{ $bellUnread > 99 ? '99+' : $bellUnread }}
            </span>
        @endif
    </a>
    <div class="menu menu-sub menu-sub-dropdown menu-column w-325px w-lg-375px" data-kt-menu="true">
        <div class="d-flex align-items-center justify-content-between px-6 py-5 border-bottom">
            <div>
                <div class="fw-bold fs-5 text-gray-900">Notifikasi</div>
                <div class="text-muted fs-8">{{ $bellUnread > 0 ? $bellUnread.' belum dibaca' : 'Semua sudah dibaca' }}</div>
            </div>
            @if($bellUnread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-light-primary py-2 px-3 fs-8">Tandai dibaca</button>
                </form>
            @endif
        </div>
        <div class="scroll-y mh-375px">
            @forelse($bellItems as $n)
                @php $cat = (string) ($n->data['category'] ?? ''); @endphp
                <a href="{{ route('notifications.open', $n->id) }}"
                   class="d-flex align-items-start px-6 py-4 border-bottom border-gray-200 text-hover-primary {{ $n->read_at ? '' : 'bg-light-primary' }}">
                    <span class="symbol symbol-35px me-4 flex-shrink-0">
                        <span class="symbol-label bg-light-primary">
                            <i class="ki-outline {{ \App\Support\NotificationLinks::icon($cat) }} fs-3 text-primary"></i>
                        </span>
                    </span>
                    <span class="d-flex flex-column flex-grow-1 min-w-0">
                        <span class="fw-bold text-gray-900 fs-7 text-truncate">{{ $n->data['title'] ?? 'Notifikasi' }}</span>
                        <span class="text-gray-600 fs-8" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">{{ $n->data['body'] ?? '' }}</span>
                        <span class="text-muted fs-9 mt-1">{{ $n->created_at?->locale('id')->diffForHumans() }}</span>
                    </span>
                    @unless($n->read_at)
                        <span class="bullet bullet-dot bg-primary h-8px w-8px ms-2 mt-2 flex-shrink-0"></span>
                    @endunless
                </a>
            @empty
                <div class="text-center text-muted py-10 px-6">
                    <i class="ki-outline ki-notification fs-3x text-gray-300 d-block mb-3"></i>
                    Belum ada notifikasi.
                </div>
            @endforelse
        </div>
        <div class="py-3 text-center border-top">
            <a href="{{ route('notifications.index') }}" class="btn btn-color-gray-700 btn-active-color-primary btn-sm">
                Lihat semua <i class="ki-outline ki-arrow-right fs-5"></i>
            </a>
        </div>
    </div>
</div>

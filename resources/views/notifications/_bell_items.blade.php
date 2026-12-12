{{-- Daftar isi lonceng (dipakai render awal & penyegaran berkala). --}}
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

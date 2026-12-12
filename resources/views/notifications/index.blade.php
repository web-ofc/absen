@extends('layouts.master')

@section('title', 'Notifikasi')

@section('content')
<div class="container-xxl">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-5">
        <div>
            <h1 class="fs-2 fw-bold text-gray-900 mb-1">Notifikasi</h1>
            <div class="text-muted fs-7">Kabar pengajuan, persetujuan, slip gaji, dan info HR. Sama dengan yang ada di app Haadhir.</div>
        </div>
        @if(Auth::user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-light-primary btn-sm">
                    <i class="ki-outline ki-double-check fs-4"></i> Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success py-3 fs-7">{{ session('success') }}</div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body p-0">
            @forelse($notifications as $n)
                @php $cat = (string) ($n->data['category'] ?? ''); @endphp
                <div class="d-flex align-items-start gap-4 px-6 py-5 border-bottom border-gray-200 {{ $n->read_at ? '' : 'bg-light-primary' }}">
                    <span class="symbol symbol-40px flex-shrink-0">
                        <span class="symbol-label bg-light-primary">
                            <i class="ki-outline {{ \App\Support\NotificationLinks::icon($cat) }} fs-2 text-primary"></i>
                        </span>
                    </span>
                    <a href="{{ route('notifications.open', $n->id) }}" class="flex-grow-1 min-w-0 text-gray-900 text-hover-primary">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold fs-6">{{ $n->data['title'] ?? 'Notifikasi' }}</span>
                            @unless($n->read_at)
                                <span class="badge badge-primary fs-9">Baru</span>
                            @endunless
                        </div>
                        <div class="text-gray-700 fs-7 mt-1">{{ $n->data['body'] ?? '' }}</div>
                        <div class="text-muted fs-8 mt-1">
                            {{ $n->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }}
                            · {{ $n->created_at?->locale('id')->diffForHumans() }}
                        </div>
                    </a>
                    <form method="POST" action="{{ route('notifications.destroy', $n->id) }}" class="flex-shrink-0"
                          onsubmit="return confirm('Hapus notifikasi ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-icon btn-sm btn-light btn-active-light-danger" title="Hapus">
                            <i class="ki-outline ki-trash fs-4"></i>
                        </button>
                    </form>
                </div>
            @empty
                <div class="text-center text-muted py-15">
                    <i class="ki-outline ki-notification fs-4x text-gray-300 d-block mb-4"></i>
                    <div class="fw-semibold fs-6 text-gray-700">Belum ada notifikasi</div>
                    <div class="fs-7">Kabar terbaru soal pengajuan dan slip gaji akan muncul di sini.</div>
                </div>
            @endforelse
        </div>
    </div>

    <div class="mt-5">
        {{ $notifications->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection

{{-- =====================================================================
     resources/views/dashboard/dashboard-user/partials/announcement.blade.php
     Pakai: @include('dashboard.dashboard-user.partials.announcement')
     - Popup modal (UI Metronic) muncul SETIAP buka dashboard
     - Hanya bisa ditutup lewat tombol "Tutup" (klik luar / Esc tidak menutup)
     Kolom: title, description, image, start_date, end_date
===================================================================== --}}
@php
    $announcements = collect($announcements ?? []);
    $annImg = function ($a) {
        if (!$a->image) return null;
        return \Illuminate\Support\Str::startsWith($a->image, ['http://', 'https://', '/'])
            ? $a->image
            : asset('storage/' . $a->image);
    };
    $annPeriode = function ($a) {
        if (!$a->start_date && !$a->end_date) return null;
        $s = $a->start_date ? \Carbon\Carbon::parse($a->start_date)->translatedFormat('d M Y') : null;
        $e = $a->end_date ? \Carbon\Carbon::parse($a->end_date)->translatedFormat('d M Y') : null;
        return $s && $e ? "$s - $e" : ($s ? "Mulai $s" : "s/d $e");
    };
@endphp

@if($announcements->isNotEmpty())
<div class="modal fade" id="kt_modal_announcement" tabindex="-1" aria-hidden="true"
     data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold d-flex align-items-center mb-0">
                    <i class="ki-duotone ki-notification-bing fs-1 text-warning me-2">
                        <span class="path1"></span><span class="path2"></span><span class="path3"></span>
                    </i>
                    Pengumuman
                </h2>
            </div>

            <div class="modal-body scroll-y mx-5 my-5" style="max-height: 65vh">
                @foreach($announcements as $a)
                    @if($annImg($a))
                        <a href="{{ $annImg($a) }}" target="_blank" rel="noopener">
                            <img src="{{ $annImg($a) }}" alt="{{ $a->title }}" class="d-block w-100 h-auto rounded mb-5">
                        </a>
                    @endif

                    <h3 class="fw-bold text-gray-900 fs-3 mb-2">{{ $a->title }}</h3>

                    @if($annPeriode($a))
                        <div class="mb-4">
                            <span class="badge badge-light-warning fs-7">
                                <i class="ki-duotone ki-calendar fs-7 text-warning me-1"><span class="path1"></span><span class="path2"></span></i>
                                {{ $annPeriode($a) }}
                            </span>
                        </div>
                    @endif

                    @if($a->description)
                        <div class="text-gray-700 fs-6" style="white-space: pre-line">{{ strip_tags($a->description) }}</div>
                    @endif

                    @unless($loop->last)
                        <div class="separator separator-dashed my-8"></div>
                    @endunless
                @endforeach
            </div>

            <div class="modal-footer flex-center">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('kt_modal_announcement');
    if (!modalEl || typeof bootstrap === 'undefined') return;

    const showAnnouncement = function () {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    };

    const cutiMinusModalEl = document.getElementById('kt_modal_cuti_minus');
    if (cutiMinusModalEl) {
        cutiMinusModalEl.addEventListener('hidden.bs.modal', function () {
            setTimeout(showAnnouncement, 200);
        }, { once: true });
        return;
    }

    setTimeout(showAnnouncement, 400);
});
</script>
@endpush
@endif

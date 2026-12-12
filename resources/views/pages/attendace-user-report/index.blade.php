@extends('layouts.master')

@section('title', 'Riwayat kehadiran')

@php
    $s = $history['summary'] ?? [];
    $items = $history['items'] ?? [];
    $filters = ['semua' => 'Semua', 'hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'cuti_sakit' => 'Cuti & sakit', 'wfh' => 'WFH'];
    $url = fn (array $q) => route('attendancereport.index', array_merge(['month' => $history['month'], 'filter' => $filter], $q));
    $dur = function ($m) {
        if ($m === null) return null;
        $h = intdiv((int) $m, 60); $mm = (int) $m % 60;
        return $h > 0 ? ($mm > 0 ? "{$h} jam {$mm} mnt" : "{$h} jam") : "{$mm} mnt";
    };
    // [warna latar, warna teks, label status]
    $tone = fn ($it) => match ($it['status']) {
        'tepat_waktu' => ['#dcfce7', '#15803d', 'Tepat waktu'],
        'terlambat' => ['#fee2e2', '#b91c1c', 'Telat ' . $dur($it['minutes_late'] ?? 0)],
        'berjalan' => ['#fef3c7', '#b45309', 'Belum pulang'],
        'cuti' => ['#e0e7ff', '#4338ca', 'Cuti'],
        'sakit' => ['#ffe4e6', '#be123c', 'Sakit'],
        'wfh' => ['#e0f2fe', '#0369a1', 'WFH'],
        default => ['#eef2f7', '#475569', $it['label'] ?? '-'],
    };
@endphp

@section('content')
<div class="hd-dash hd-history">

    {{-- Header: judul + pilih bulan --}}
    <div class="hd-hero hd-hero-sm">
        <div class="d-flex align-items-center justify-content-between gap-3 position-relative" style="z-index: 1;">
            <div>
                <div class="hd-hi">Riwayat kehadiran</div>
                <div class="hd-name mb-0">{{ $monthLabel }}</div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ $url(['month' => $prevMonth]) }}" class="hd-nav" aria-label="Bulan sebelumnya"><i class="ki-outline ki-left"></i></a>
                @if($nextMonth)
                    <a href="{{ $url(['month' => $nextMonth]) }}" class="hd-nav" aria-label="Bulan berikutnya"><i class="ki-outline ki-right"></i></a>
                @else
                    <span class="hd-nav disabled"><i class="ki-outline ki-right"></i></span>
                @endif
            </div>
        </div>
    </div>

    <div class="hd-card hd-a-summary hd-history-top mb-4">
        <div class="hd-stats">
            <div class="hd-stat green"><div class="n">{{ $s['hadir'] ?? 0 }}</div><div class="l">Hadir</div></div>
            <div class="hd-stat red"><div class="n">{{ $s['late'] ?? 0 }}</div><div class="l">Terlambat</div></div>
            <div class="hd-stat violet"><div class="n">{{ $s['lupa_checkout'] ?? 0 }}</div><div class="l">Lupa pulang</div></div>
            <div class="hd-stat blue"><div class="n">{{ $s['cuti'] ?? 0 }}</div><div class="l">Cuti</div></div>
            <div class="hd-stat amber"><div class="n">{{ $s['sakit'] ?? 0 }}</div><div class="l">Sakit</div></div>
            <div class="hd-stat"><div class="n" style="color:#0369a1">{{ $s['wfh'] ?? 0 }}</div><div class="l">WFH</div></div>
        </div>
        <div class="hd-filter">
            @foreach($filters as $key => $label)
                <a href="{{ $url(['filter' => $key]) }}" class="{{ $filter === $key ? 'on' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    @if(empty($items))
        <div class="hd-card text-center py-10">
            <img src="{{ asset('assets/media/illustrations/all_done.webp') }}" alt="" style="width: 160px; max-width: 60%;" class="mb-3">
            <div class="fw-bold fs-5" style="color: var(--hd-text);">Belum ada catatan</div>
            <div class="hd-card-sub">Nggak ada data {{ $filter === 'semua' ? '' : strtolower($filters[$filter]) . ' ' }}di {{ $monthLabel }}.</div>
        </div>
    @else
        <div class="hd-card p-0 overflow-hidden">
            @foreach($items as $it)
                @php
                    [$bg, $fg, $lbl] = $tone($it);
                    $d = \Carbon\Carbon::parse($it['date']);
                    $end = !empty($it['end_date']) && $it['end_date'] !== $it['date'] ? \Carbon\Carbon::parse($it['end_date']) : null;
                @endphp
                <button type="button" class="hd-rec" data-item='@json($it)'>
                    <span class="hd-rec-date" style="background: {{ $bg }}; color: {{ $fg }};">
                        <span class="d">{{ $d->format('d') }}</span>
                        <span class="w">{{ $d->locale('id')->translatedFormat('D') }}</span>
                    </span>
                    <span class="flex-grow-1 min-w-0 text-start">
                        @if($it['type'] === 'attendance')
                            <span class="hd-rec-times">
                                <span><small>Masuk</small>{{ $it['time_in'] ?? '—' }}</span>
                                <span><small>Pulang</small>{{ $it['time_out'] ?? '—' }}</span>
                                @if(!empty($it['worked_minutes']))
                                    <span class="d-none d-sm-inline-flex"><small>Durasi</small>{{ $dur($it['worked_minutes']) }}</span>
                                @endif
                            </span>
                        @else
                            <span class="hd-rec-title">{{ $it['label'] }}</span>
                            <span class="hd-rec-sub">
                                {{ $end ? $d->locale('id')->translatedFormat('j M') . ' – ' . $end->locale('id')->translatedFormat('j M') . ' · ' . ($it['days'] ?? 1) . ' hari' : ($it['type'] === 'wfh' ? 'Kerja dari rumah' : '1 hari') }}
                            </span>
                        @endif
                    </span>
                    <span class="hd-rec-chip" style="background: {{ $bg }}; color: {{ $fg }};">{{ $lbl }}</span>
                    <i class="ki-outline ki-right fs-5 text-gray-400"></i>
                </button>
            @endforeach
        </div>
    @endif
</div>

{{-- Detail catatan: modal bawah --}}
<div id="hdRecRoot">
    <div class="hd-sheet-backdrop"></div>
    <div class="hd-sheet hd-rec-sheet" role="dialog" aria-modal="true" aria-labelledby="hdRecTitle">
        <div class="hd-sheet-grab"></div>
        <div class="hd-sheet-title" id="hdRecTitle"></div>
        <div class="hd-sheet-msg" id="hdRecSub"></div>
        <div id="hdRecBody" class="text-start mt-4"></div>
        <button type="button" class="hd-sheet-btn" id="hdRecClose">Tutup</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const root = document.getElementById('hdRecRoot');
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmtDate = (s) => new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const dur = (m) => { if (m == null) return '—'; const h = Math.floor(m / 60), r = m % 60; return h ? (r ? `${h} jam ${r} menit` : `${h} jam`) : `${r} menit`; };
    const map = (p) => p ? `<a href="https://maps.google.com/?q=${p.lat},${p.lng}" target="_blank" rel="noopener" class="hd-link">Lihat peta</a>` : '<span class="text-muted">—</span>';
    const row = (k, v) => `<div class="hd-kv"><span>${k}</span><span>${v}</span></div>`;

    function open(it) {
        document.getElementById('hdRecTitle').textContent = it.status === 'terlambat'
            ? 'Telat ' + dur(it.minutes_late || 0)
            : (it.type === 'attendance' ? (it.label || 'Kehadiran') : (it.label || ''));
        document.getElementById('hdRecSub').textContent = fmtDate(it.date) + (it.end_date && it.end_date !== it.date ? ' – ' + fmtDate(it.end_date) : '');
        let html = '';
        if (it.type === 'attendance') {
            html += '<div class="hd-photos">'
                + `<figure>${it.photo_in_url ? `<a href="${esc(it.photo_in_url)}" target="_blank" rel="noopener"><img src="${esc(it.photo_in_url)}" alt="Foto masuk"></a>` : '<div class="ph">Tanpa foto</div>'}<figcaption>Masuk ${esc(it.time_in || '—')}</figcaption></figure>`
                + `<figure>${it.photo_out_url ? `<a href="${esc(it.photo_out_url)}" target="_blank" rel="noopener"><img src="${esc(it.photo_out_url)}" alt="Foto pulang"></a>` : '<div class="ph">Tanpa foto</div>'}<figcaption>Pulang ${esc(it.time_out || '—')}</figcaption></figure>`
                + '</div>';
            html += row('Durasi kerja', dur(it.worked_minutes));
            if (it.schedule) html += row('Jadwal', esc(it.schedule));
            html += row('Lokasi masuk', map(it.location_in));
            html += row('Lokasi pulang', map(it.location_out));
            if (it.note) html += row('Catatan', esc(it.note));
        } else {
            if (it.days) html += row('Lama', esc(it.days) + ' hari');
            if (it.reason) html += row('Alasan', esc(it.reason));
            if (it.approver) html += row('Disetujui oleh', esc(it.approver));
            if (it.note) html += row('Catatan', esc(it.note));
            if (it.document_url) html += row('Dokumen', `<a href="${esc(it.document_url)}" target="_blank" rel="noopener" class="hd-link">Lihat dokumen</a>`);
        }
        document.getElementById('hdRecBody').innerHTML = html;
        root.classList.add('show');
    }
    const close = () => root.classList.remove('show');
    document.querySelectorAll('.hd-rec').forEach(b => b.addEventListener('click', () => open(JSON.parse(b.dataset.item))));
    root.querySelector('.hd-sheet-backdrop').addEventListener('click', close);
    document.getElementById('hdRecClose').addEventListener('click', close);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });

    // Absen berhasil (diarahkan ke sini dengan ?success=...): modal bawah gaya app.
    const msg = new URLSearchParams(location.search).get('success');
    if (msg) {
        if (window.HdSheet) {
            HdSheet.show({ message: msg });
        } else {
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: msg });
        }
        const u = new URL(location.href);
        u.searchParams.delete('success');
        history.replaceState(null, '', u);
    }
})();
</script>
@endpush

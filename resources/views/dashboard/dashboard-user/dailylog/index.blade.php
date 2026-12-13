@extends('layouts.master')

@section('title', 'Log harian')

@php
    $filters = ['semua' => 'Semua', 'hadir' => 'Hadir', 'cuti' => 'Cuti', 'sakit' => 'Sakit', 'lainnya' => 'Lainnya'];
    $url = fn (array $q) => route('manage-dailylog.index', array_merge(['month' => $month, 'filter' => $filter], $q));
    // [latar, teks, label]
    $tone = fn ($it) => match ($it['kind']) {
        'hadir' => ['#dcfce7', '#15803d', 'Hadir'],
        'cuti' => ['#e0e7ff', '#4338ca', 'Cuti'],
        'sakit' => ['#ffe4e6', '#be123c', 'Sakit'],
        default => ['#eef2f7', '#475569', $it['status'] ?: 'Lainnya'],
    };
@endphp

@section('content')
<div class="hd-dash hd-history">

    {{-- Header: judul + pilih bulan (sama dengan Riwayat kehadiran) --}}
    <div class="hd-hero hd-hero-sm">
        <div class="d-flex align-items-center justify-content-between gap-3 position-relative" style="z-index: 1;">
            <div>
                <div class="hd-hi">Log harian</div>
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
            <div class="hd-stat"><div class="n">{{ $counts['hadir'] }}</div><div class="l">Hadir</div></div>
            <div class="hd-stat"><div class="n">{{ $counts['cuti'] }}</div><div class="l">Cuti</div></div>
            <div class="hd-stat"><div class="n">{{ $counts['sakit'] }}</div><div class="l">Sakit</div></div>
            <div class="hd-stat"><div class="n">{{ $counts['lainnya'] }}</div><div class="l">Lainnya</div></div>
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
            <div class="fw-semibold fs-5" style="color: var(--hd-text);">Belum ada catatan</div>
            <div class="hd-card-sub">Nggak ada log {{ $filter === 'semua' ? '' : strtolower($filters[$filter]) . ' ' }}di {{ $monthLabel }}.</div>
        </div>
    @else
        <div class="hd-card p-0 overflow-hidden">
            @foreach($items as $it)
                @php
                    [$bg, $fg, $lbl] = $tone($it);
                    $d = \Carbon\Carbon::parse($it['date']);
                @endphp
                <div class="hd-rec" style="cursor: default;">
                    <span class="hd-rec-date" style="background: {{ $bg }}; color: {{ $fg }};">
                        <span class="d">{{ $d->format('d') }}</span>
                        <span class="w">{{ $d->locale('id')->translatedFormat('D') }}</span>
                    </span>
                    <span class="flex-grow-1 min-w-0 text-start">
                        @if($it['time_in'] || $it['time_out'])
                            <span class="hd-rec-times">
                                <span><small>Masuk</small>{{ $it['time_in'] ?? '—' }}</span>
                                <span><small>Pulang</small>{{ $it['time_out'] ?? '—' }}</span>
                            </span>
                        @else
                            <span class="hd-rec-title">{{ $it['status'] ?: '-' }}</span>
                            @if($it['note'])
                                <span class="hd-rec-sub text-truncate">{{ $it['note'] }}</span>
                            @endif
                        @endif
                    </span>
                    <span class="hd-rec-chip" style="background: {{ $bg }}; color: {{ $fg }};">{{ $lbl }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

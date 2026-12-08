@extends('layouts.master')

@push('css')
<style>
    /* ================= LAYOUT ================= */
    /* Mobile: jarak samping & antar elemen dibuat lega */
    .fr-page {
        padding-top: 20px;
        padding-bottom: 32px;
        padding-left: 20px !important;
        padding-right: 20px !important;
    }

    /* Laptop / tablet (md ke atas) */
    @media (min-width: 768px) {
        .fr-page {
            padding-top: 28px;
            padding-bottom: 40px;
            padding-left: calc(var(--bs-gutter-x, 1.5rem) * .5) !important;
            padding-right: calc(var(--bs-gutter-x, 1.5rem) * .5) !important;
        }

        /* Kamera dibungkus kartu supaya kolom kiri terlihat penuh */
        .fr-stage {
            padding: 20px;
            border-radius: 24px;
            background: #fff;
            border: 1px solid #eef0f4;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
        }

        /* Tetap 3:4, tapi dibatasi tinggi layar supaya tidak perlu scroll di laptop */
        .fr-camera {
            max-width: min(100%, calc((100vh - 260px) * .75));
            margin: 0 auto;
            border-radius: 22px;
        }

        .fr-panel {
            position: sticky;
            top: 24px;
        }

        .fr-hello h1 { font-size: 24px; }
        .fr-clock    { font-size: 24px; }
    }

    .fr-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
    }
    .fr-hello small {
        display: block;
        font-size: 13px;
        color: #7e8299;
    }
    .fr-hello h1 {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
        color: #181c32;
    }
    .fr-clock {
        text-align: right;
        font-size: 20px;
        font-weight: 700;
        color: #181c32;
        font-variant-numeric: tabular-nums;
    }
    .fr-clock small {
        display: block;
        font-size: 12px;
        font-weight: 500;
        color: #7e8299;
    }

    /* ================= CAMERA ================= */
    .fr-camera {
        position: relative;
        width: 100%;
        aspect-ratio: 3 / 4;
        border-radius: 28px;
        overflow: hidden;
        background: #0b0f17;
        box-shadow: 0 12px 32px rgba(15, 23, 42, .18);
    }
    .fr-camera video {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scaleX(-1); /* mirror seperti kamera selfie */
    }
    .fr-mask {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
    }

    .fr-oval-track {
        fill: none;
        stroke: rgba(255, 255, 255, .6);
        stroke-width: 3;
        stroke-dasharray: 2 4;
        transition: stroke .3s;
    }
    .fr-oval-progress {
        fill: none;
        stroke: #22c55e;
        stroke-width: 6;
        stroke-linecap: round;
        stroke-dasharray: 100;
        stroke-dashoffset: 100;
        transition: stroke-dashoffset .35s ease, stroke .3s;
    }

    /* State bingkai */
    .fr-camera[data-state="searching"] .fr-oval-track { animation: frPulse 1.6s ease-in-out infinite; }
    .fr-camera[data-state="loading"]   .fr-oval-track { stroke: rgba(255, 255, 255, .25); }
    .fr-camera[data-state="adjust"]    .fr-oval-track { stroke: #f59e0b; stroke-dasharray: none; }
    .fr-camera[data-state="mismatch"]  .fr-oval-track,
    .fr-camera[data-state="error"]     .fr-oval-track { stroke: #ef4444; stroke-dasharray: none; }
    .fr-camera[data-state="verifying"] .fr-oval-track { stroke: rgba(255, 255, 255, .3); stroke-dasharray: none; }
    .fr-camera[data-state="locked"]    .fr-oval-track { stroke: rgba(34, 197, 94, .35); stroke-dasharray: none; }
    .fr-camera[data-state="outside"]   .fr-oval-track { stroke: rgba(245, 158, 11, .35); stroke-dasharray: none; }
    .fr-camera[data-state="outside"]   .fr-oval-progress { stroke: #f59e0b; }

    @keyframes frPulse {
        0%, 100% { opacity: .45; }
        50%      { opacity: 1; }
    }

    /* Instruksi di atas bingkai */
    .fr-instruction {
        position: absolute;
        top: 18px;
        left: 16px;
        right: 16px;
        text-align: center;
        color: #fff;
    }
    .fr-instruction h2 {
        margin: 0 0 4px;
        font-size: 18px;
        font-weight: 700;
        color: #fff;
        text-shadow: 0 1px 8px rgba(0, 0, 0, .45);
    }
    .fr-instruction p {
        margin: 0;
        min-height: 18px;
        font-size: 13px;
        opacity: .85;
    }

    /* Spinner di tengah oval saat loading */
    .fr-spinner {
        position: absolute;
        left: 50%;
        top: 51.25%;
        width: 44px;
        height: 44px;
        margin: -22px 0 0 -22px;
        border: 4px solid rgba(255, 255, 255, .25);
        border-top-color: #fff;
        border-radius: 50%;
        animation: frSpin .9s linear infinite;
        opacity: 0;
        transition: opacity .2s;
    }
    .fr-camera[data-state="loading"] .fr-spinner,
    .fr-camera[data-state="processing"] .fr-spinner { opacity: 1; }
    @keyframes frSpin { to { transform: rotate(360deg); } }

    /* Centang di bawah oval saat terverifikasi */
    .fr-check {
        position: absolute;
        left: 50%;
        top: 85%;
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: #22c55e;
        display: grid;
        place-items: center;
        transform: translate(-50%, -50%) scale(.4);
        opacity: 0;
        transition: transform .3s cubic-bezier(.34, 1.56, .64, 1), opacity .2s;
        box-shadow: 0 4px 14px rgba(34, 197, 94, .5);
    }
    .fr-check i { font-size: 28px; color: #fff; }
    .fr-camera[data-state="success"] .fr-check,
    .fr-camera[data-state="locked"] .fr-check {
        opacity: 1;
        transform: translate(-50%, -50%) scale(1);
    }

    /* Pill countdown */
    .fr-pill {
        position: absolute;
        left: 50%;
        bottom: 14px;
        transform: translateX(-50%);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 999px;
        background: rgba(0, 0, 0, .55);
        backdrop-filter: blur(6px);
        color: #fff;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }
    .fr-pill i { color: #fff; font-size: 14px; }
    .fr-pill[hidden] { display: none; }

    .fr-camera-footer {
        display: flex;
        justify-content: center;
        min-height: 40px;
        margin-top: 10px;
    }
    .fr-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 0;
        background: none;
        color: #3b82f6;
        font-weight: 600;
        font-size: 14px;
        padding: 6px 10px;
    }
    .fr-link i { color: inherit; font-size: 16px; }
    .fr-link[hidden] { display: none; }

    /* ================= PANEL ================= */
    .fr-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    /* Mobile: tombol menempel di bawah layar */
    @media (max-width: 767.98px) {
        .fr-actions {
            position: sticky;
            bottom: 16px;
            z-index: 5;
            padding: 8px;
            border-radius: 18px;
            background: rgba(255, 255, 255, .92);
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 24px rgba(15, 23, 42, .12);
        }
    }

    .fr-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 44px;
        padding: 0 12px;
        border: 0;
        border-radius: 12px;
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        white-space: nowrap;
        transition: transform .15s, background .2s, color .2s;
    }
    .fr-btn i { font-size: 18px; color: inherit; }
    .fr-btn:not(:disabled):active { transform: scale(.97); }
    .fr-btn-in  { background: #16a34a; }
    .fr-btn-out { background: #2563eb; }
    .fr-btn:disabled {
        background: #eef0f4;
        color: #a1a5b7;
        cursor: not-allowed;
    }

    .fr-card {
        margin-top: 16px;
        padding: 18px 20px;
        border-radius: 20px;
        background: #fff;
        border: 1px solid #eef0f4;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
    }
    .fr-card-label {
        margin-bottom: 8px;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: .02em;
        text-transform: uppercase;
        color: #a1a5b7;
    }

    .fr-summary {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }
    .fr-summary-item + .fr-summary-item {
        border-left: 1px solid #eef0f4;
        padding-left: 12px;
    }
    .fr-summary-value {
        font-size: 24px;
        font-weight: 700;
        color: #181c32;
        font-variant-numeric: tabular-nums;
    }
    .fr-summary-value.is-done      { color: #16a34a; }
    .fr-summary-value.is-predicted { color: #3b82f6; }
    .fr-summary-value.is-empty     { color: #a1a5b7; }
    .fr-summary-note {
        font-size: 12px;
        color: #7e8299;
    }

    .fr-loc {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        font-weight: 600;
    }
    .fr-loc i { font-size: 20px; color: inherit; }
    .fr-loc small { font-weight: 500; opacity: .75; margin-left: 4px; }
    .fr-loc[data-type="success"] { color: #15803d; }
    .fr-loc[data-type="warning"] { color: #b45309; }
    .fr-loc[data-type="danger"]  { color: #b91c1c; }
    .fr-loc[data-type="info"]    { color: #475569; }
    .fr-loc .fr-mini-spinner {
        width: 16px;
        height: 16px;
        border: 2px solid #cbd5e1;
        border-top-color: #475569;
        border-radius: 50%;
        animation: frSpin .9s linear infinite;
    }

    .fr-map summary {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        list-style: none;
        font-size: 14px;
        font-weight: 600;
        color: #181c32;
    }
    .fr-map summary::-webkit-details-marker { display: none; }
    .fr-map summary i { font-size: 18px; color: #3b82f6; }
    .fr-map summary .fr-chevron { margin-left: auto; transition: transform .2s; color: #a1a5b7; }
    .fr-map[open] summary .fr-chevron { transform: rotate(180deg); }
    .fr-map #map {
        height: 240px;
        margin-top: 12px;
        border-radius: 14px;
        overflow: hidden;
    }

    /* ================= PERINGATAN BINGKAI ================= */
    .fr-notice {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 16px;
        padding: 12px 14px;
        border-radius: 14px;
        background: #fff7ed;
        border: 1px solid #fed7aa;
        color: #9a3412;
        font-size: 13px;
        line-height: 1.45;
    }
    .fr-notice i {
        flex-shrink: 0;
        margin-top: 1px;
        font-size: 22px;
        color: #ea580c;
    }
    .fr-notice strong {
        display: block;
        margin-bottom: 2px;
        font-size: 14px;
        color: #7c2d12;
    }

    .fr-notice-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 6px;
        padding: 0;
        border: 0;
        background: none;
        font-size: 13px;
        font-weight: 700;
        color: #c2410c;
        text-decoration: underline;
        text-underline-offset: 2px;
    }
    .fr-notice-link i { font-size: 15px; color: inherit; margin: 0; }

    /* Status jendela check-in (di atas tombol) */
    .fr-checkin-status {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 12px;
        padding: 12px 14px;
        border-radius: 14px;
        border: 1px solid;
        font-size: 13px;
        line-height: 1.45;
    }
    .fr-checkin-status[hidden] { display: none; }
    .fr-checkin-status i { flex-shrink: 0; font-size: 22px; color: inherit; margin-top: 1px; }
    .fr-checkin-status strong { display: block; font-size: 14px; margin-bottom: 2px; }
    .fr-checkin-status[data-type="not_open"] { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
    .fr-checkin-status[data-type="closed"]   { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .fr-checkin-status[data-type="open"]     { background: #f0fdf4; border-color: #bbf7d0; color: #166534; }

    [data-bs-theme="dark"] .fr-checkin-status[data-type="not_open"] { background: rgba(59,130,246,.12); border-color: rgba(59,130,246,.35); color: #93c5fd; }
    [data-bs-theme="dark"] .fr-checkin-status[data-type="closed"]   { background: rgba(239,68,68,.12); border-color: rgba(239,68,68,.35); color: #fca5a5; }
    [data-bs-theme="dark"] .fr-checkin-status[data-type="open"]     { background: rgba(34,197,94,.12); border-color: rgba(34,197,94,.35); color: #86efac; }

    /* Contoh gambar benar / salah (dipakai di popup) */
    .fr-ex-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-top: 4px;
    }
    @media (min-width: 576px) {
        .fr-ex-grid.is-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .fr-ex {
        padding: 8px 8px 10px;
        border-radius: 14px;
        border: 2px solid;
        text-align: center;
    }
    .fr-ex.is-ok  { border-color: #22c55e; background: #f0fdf4; }
    .fr-ex.is-bad { border-color: #fca5a5; background: #fef2f2; }
    .fr-ex svg { display: block; width: 100%; height: auto; }
    .fr-ex-title {
        margin-top: 8px;
        font-size: 13px;
        font-weight: 800;
    }
    .fr-ex.is-ok  .fr-ex-title { color: #15803d; }
    .fr-ex.is-bad .fr-ex-title { color: #b91c1c; }
    .fr-ex-text {
        margin-top: 2px;
        font-size: 12px;
        line-height: 1.35;
        color: #4b5563;
    }

    /* Alert merah di dalam kamera saat wajah keluar bingkai */
    .fr-alert {
        position: absolute;
        left: 12px;
        right: 12px;
        bottom: 56px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        border-radius: 14px;
        background: rgba(220, 38, 38, .95);
        color: #fff;
        font-size: 13px;
        line-height: 1.35;
        animation: frShake .45s ease, frGlow 1s ease-in-out .45s infinite;
    }
    .fr-alert[hidden] { display: none; }
    .fr-alert i {
        flex-shrink: 0;
        font-size: 26px;
        color: #fff;
    }
    .fr-alert strong {
        display: block;
        font-size: 15px;
    }

    .fr-camera[data-state="lost"] .fr-oval-track {
        stroke: #ef4444;
        stroke-width: 5;
        stroke-dasharray: none;
        animation: frBlink .6s ease-in-out infinite;
    }
    .fr-camera[data-state="lost"] .fr-oval-progress { stroke: #ef4444; }
    .fr-camera[data-state="lost"]::after {
        content: "";
        position: absolute;
        inset: 0;
        border: 4px solid #ef4444;
        border-radius: inherit;
        pointer-events: none;
        animation: frBlink .6s ease-in-out infinite;
    }

    @keyframes frBlink {
        0%, 100% { opacity: 1; }
        50%      { opacity: .35; }
    }
    @keyframes frGlow {
        0%, 100% { box-shadow: 0 6px 20px rgba(220, 38, 38, .35); }
        50%      { box-shadow: 0 6px 28px rgba(220, 38, 38, .8); }
    }
    @keyframes frShake {
        0%, 100% { transform: translateX(0); }
        20% { transform: translateX(-6px); }
        40% { transform: translateX(6px); }
        60% { transform: translateX(-4px); }
        80% { transform: translateX(4px); }
    }

    /* ================= MODE ABSEN OTOMATIS ================= */
    .fr-camera[data-state="processing"] .fr-oval-track { stroke: rgba(255, 255, 255, .3); stroke-dasharray: none; }
    .fr-camera[data-state="success"]    .fr-oval-track { stroke: #22c55e; stroke-dasharray: none; }

    .fr-mode {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 16px;
        border-radius: 18px;
        border: 1px solid;
        transition: background .2s, border-color .2s;
    }
    .fr-mode-icon {
        flex-shrink: 0;
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        color: #fff;
    }
    .fr-mode-icon i { font-size: 22px; color: inherit; }
    .fr-mode-label {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .03em;
        text-transform: uppercase;
        opacity: .7;
    }
    .fr-mode-title { font-size: 17px; font-weight: 800; line-height: 1.25; }
    .fr-mode-hint  { margin-top: 2px; font-size: 12.5px; line-height: 1.4; opacity: .85; }

    .fr-mode[data-mode="in"]         { background: #f0fdf4; border-color: #bbf7d0; color: #14532d; }
    .fr-mode[data-mode="in"] .fr-mode-icon         { background: #16a34a; }
    .fr-mode[data-mode="out"]        { background: #eff6ff; border-color: #bfdbfe; color: #1e3a8a; }
    .fr-mode[data-mode="out"] .fr-mode-icon        { background: #2563eb; }
    .fr-mode[data-mode="missed_out"] { background: #fff7ed; border-color: #fed7aa; color: #7c2d12; }
    .fr-mode[data-mode="missed_out"] .fr-mode-icon { background: #ea580c; }
    .fr-mode[data-mode="done"]       { background: #f8fafc; border-color: #e2e8f0; color: #334155; }
    .fr-mode[data-mode="done"] .fr-mode-icon       { background: #64748b; }

    @media (max-width: 767.98px) {
        .fr-mode {
            position: sticky;
            bottom: 16px;
            z-index: 5;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .12);
        }
    }

    [data-bs-theme="dark"] .fr-mode[data-mode="in"]         { background: #12261a; border-color: #1f4d2e; color: #bbf7d0; }
    [data-bs-theme="dark"] .fr-mode[data-mode="out"]        { background: #12203a; border-color: #1e3a6b; color: #bfdbfe; }
    [data-bs-theme="dark"] .fr-mode[data-mode="missed_out"] { background: #2a1a0e; border-color: #7c3a12; color: #fed7aa; }
    [data-bs-theme="dark"] .fr-mode[data-mode="done"]       { background: #1e1e2d; border-color: #2b2b40; color: #cbd5e1; }

    /* ================= DARK MODE (Metronic) ================= */
    [data-bs-theme="dark"] .fr-notice {
        background: rgba(234, 88, 12, .12);
        border-color: rgba(234, 88, 12, .35);
        color: #fdba74;
    }
    [data-bs-theme="dark"] .fr-notice strong { color: #fed7aa; }
    [data-bs-theme="dark"] .fr-hello h1,
    [data-bs-theme="dark"] .fr-clock,
    [data-bs-theme="dark"] .fr-summary-value,
    [data-bs-theme="dark"] .fr-map summary { color: #f5f5f5; }
    [data-bs-theme="dark"] .fr-card,
    [data-bs-theme="dark"] .fr-stage {
        background: #1e1e2d;
        border-color: #2b2b40;
    }
    [data-bs-theme="dark"] .fr-summary-item + .fr-summary-item { border-left-color: #2b2b40; }
    [data-bs-theme="dark"] .fr-btn:disabled { background: #2b2b40; color: #6d6d80; }
    [data-bs-theme="dark"] .fr-loc[data-type="info"] { color: #cbd5e1; }
    @media (max-width: 767.98px) {
        [data-bs-theme="dark"] .fr-actions { background: rgba(30, 30, 45, .92); }
    }

    @media (prefers-reduced-motion: reduce) {
        .fr-oval-track, .fr-spinner, .fr-mini-spinner, .fr-alert,
        .fr-camera[data-state="lost"]::after { animation: none !important; }
        .fr-oval-progress, .fr-check { transition: none; }
    }
</style>
@endpush

@section('content')
<div class="container fr-page">

    <!-- Header -->
    <header class="fr-header">
        <div class="fr-hello">
            <small>Absensi hari ini</small>
            <h1>Halo, {{ explode(' ', trim(Auth::user()->name))[0] }}</h1>
        </div>
        <div class="fr-clock">
            <span id="fr-clock-time">--:--</span>
            <small id="fr-clock-date"></small>
        </div>
    </header>

    <div class="row g-4 align-items-start">

        <!-- Kamera: full di HP, 7/12 kolom di laptop -->
        <div class="col-12 col-md-7">
        <section class="fr-stage">
            <div class="fr-notice" role="note">
                <i class="ki-outline ki-information"></i>
                <div>
                    <strong>Absen otomatis, tanpa tombol</strong>
                    Hadapkan wajah ke dalam bingkai oval dan tahan sampai bingkai terisi penuh.
                    Sistem langsung mencatat check-in atau check-out sesuai status absen Anda.
                    <br>
                    <button type="button" class="fr-notice-link" id="fr-show-examples">
                        <i class="ki-outline ki-picture"></i>
                        Lihat contoh yang benar
                    </button>
                </div>
            </div>

            <div class="fr-camera" id="fr-camera" data-state="loading">
                <video id="video" autoplay muted playsinline></video>

                <!-- Overlay gelap dengan lubang oval + bingkai progress -->
                <svg class="fr-mask" viewBox="0 0 300 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                    <defs>
                        <mask id="fr-hole">
                            <rect width="300" height="400" fill="white" />
                            <ellipse cx="150" cy="205" rx="105" ry="135" fill="black" />
                        </mask>
                    </defs>
                    <rect width="300" height="400" fill="rgba(9, 12, 20, 0.68)" mask="url(#fr-hole)" />
                    <!-- Path oval dimulai dari atas, searah jarum jam -->
                    <path class="fr-oval-track"
                          d="M150 70 A105 135 0 0 1 150 340 A105 135 0 0 1 150 70"
                          pathLength="100" />
                    <path id="fr-oval-progress" class="fr-oval-progress"
                          d="M150 70 A105 135 0 0 1 150 340 A105 135 0 0 1 150 70"
                          pathLength="100" />
                </svg>

                <div class="fr-instruction" aria-live="polite">
                    <h2 id="fr-title">Memuat...</h2>
                    <p id="fr-hint"></p>
                </div>

                <div class="fr-spinner" aria-hidden="true"></div>

                <div class="fr-check" aria-hidden="true">
                    <i class="ki-outline ki-check"></i>
                </div>

            </div>

            <div class="fr-camera-footer">
                <button type="button" id="unlock-btn" class="fr-link" hidden>
                    <i class="ki-outline ki-arrows-circle"></i>
                    Scan lagi
                </button>
            </div>
        </section>
        </div>

        <!-- Panel: di bawah kamera di HP, 5/12 kolom di laptop -->
        <div class="col-12 col-md-5">
        <aside class="fr-panel">
            <div class="fr-checkin-status" id="fr-checkin-status" role="status" aria-live="polite" hidden>
                <i class="ki-outline ki-time" id="fr-checkin-status-icon"></i>
                <div>
                    <strong id="fr-checkin-status-title"></strong>
                    <span id="fr-checkin-status-text"></span>
                </div>
            </div>

            <div class="fr-mode" id="fr-mode" data-mode="in" aria-live="polite">
                <div class="fr-mode-icon">
                    <i class="ki-outline ki-entrance-right" id="fr-mode-icon"></i>
                </div>
                <div class="fr-mode-body">
                    <div class="fr-mode-label">Absen berikutnya</div>
                    <div class="fr-mode-title" id="fr-mode-title">Check-In</div>
                    <div class="fr-mode-hint" id="fr-mode-hint"></div>
                </div>
            </div>

            <div class="fr-card fr-summary">
                <div class="fr-summary-item">
                    <div class="fr-card-label">Masuk</div>
                    @if ($lastAttendance)
                        <div class="fr-summary-value">
                            {{ \Carbon\Carbon::parse($lastAttendance->time_in)->format('H:i') }}
                        </div>
                    @else
                        <div class="fr-summary-value is-empty">--:--</div>
                    @endif
                    @if (!empty($checkinWindow) && (!$lastAttendance || $lastAttendance->time_out))
                        <div class="fr-summary-note">Check-in: {{ $checkinWindow }}</div>
                    @endif
                </div>
                <div class="fr-summary-item">
                    <div class="fr-card-label">Pulang</div>
                    @if ($lastAttendance && $lastAttendance->time_out)
                        <div class="fr-summary-value is-done">
                            {{ \Carbon\Carbon::parse($lastAttendance->time_out)->format('H:i') }}
                        </div>
                    @elseif ($predictedTimeOut)
                        <div class="fr-summary-value is-predicted">{{ $predictedTimeOut }}</div>
                        <div class="fr-summary-note">{{ $checkoutNote ?? 'Minimal ' . ($requiredHours ?? 9) . ' jam' }}</div>
                    @else
                        <div class="fr-summary-value is-empty">--:--</div>
                    @endif
                </div>
            </div>

            <div class="fr-card">
                <div class="fr-card-label">Lokasi</div>
                <div id="location-status" class="fr-loc" data-type="info">
                    <span class="fr-mini-spinner"></span>
                    <span>Mendeteksi lokasi...</span>
                </div>
            </div>

            <details class="fr-card fr-map" id="map-details">
                <summary>
                    <i class="ki-outline ki-map"></i>
                    Lihat zona absen
                    <i class="ki-outline ki-down fr-chevron"></i>
                </summary>
                <div id="map"></div>
            </details>
        </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $frCheckinWindows = $checkinWindows ?? null;
    $frServerNow = $serverNow ?? null;
    $frHasOpenAttendance = (bool) ($lastAttendance && !$lastAttendance->time_out);
    $frMaxGpsAccuracy = $maxGpsAccuracy ?? 300;
    $frNextAction = $nextAction ?? (($lastAttendance && !$lastAttendance->time_out) ? 'out' : 'in');
    $frMissedDate = $missedDate ?? null;
@endphp
{{-- <script defer src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" /> --}}

<script>
// 🔙 Halaman dipulihkan dari back/forward cache → state basi, reload penuh
window.addEventListener('pageshow', (e) => {
    if (e.persisted) window.location.reload();
});

document.addEventListener("DOMContentLoaded", function () {
    // ================== CONFIG ==================
    const MATCH_THRESHOLD = 0.45;      // jarak euclidean maksimal untuk dianggap cocok
    const REQUIRED_CONSECUTIVE = 4;    // frame berturut-turut (≈1 detik di 4 FPS)
    const DETECTION_FPS = 4;
    const TOKEN_URL = "{{ route('attendance.token') }}";
    const SUBMIT_URL = "{{ $submitUrl ?? '/attendance' }}";
    const REPORT_URL = "{{ route('attendancereport.index') }}";
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    // Geometri oval (harus sama dengan SVG di atas)
    const OVAL = { cx: 150, cy: 205, rx: 105, ry: 135, vbW: 300, vbH: 400 };
    // Batas ukuran wajah relatif tinggi oval
    const FACE_MIN_RATIO = 0.35;
    const FACE_MAX_RATIO = 0.92;
    // Seberapa jauh pusat wajah boleh dari pusat oval (0 = harus tepat di tengah)
    const FACE_CENTER_TOLERANCE = 0.15;

    // Jeda setelah absen berhasil sebelum pindah ke halaman laporan
    const SUCCESS_REDIRECT_MS = 1800;

    const FEEDBACK = {
        searching: { state: 'searching', title: 'Posisikan wajah di dalam bingkai', hint: 'Pastikan wajah terlihat jelas dan cahaya cukup' },
        far:       { state: 'adjust',    title: 'Dekatkan wajah Anda',               hint: 'Wajah terlalu jauh dari kamera' },
        close:     { state: 'adjust',    title: 'Jauhkan sedikit',                   hint: 'Wajah terlalu dekat dengan kamera' },
        offcenter: { state: 'adjust',    title: 'Posisikan wajah di tengah',         hint: 'Arahkan wajah ke dalam bingkai oval' },
        mismatch:  { state: 'mismatch',  title: 'Wajah tidak dikenali',              hint: 'Wajah tidak cocok dengan akun yang sedang login' },
        verifying: { state: 'verifying', title: 'Tahan sebentar...',                 hint: 'Jangan bergerak' },
        multi:     { state: 'adjust',    title: 'Hanya satu wajah',                  hint: 'Pastikan hanya wajah Anda yang ada di depan kamera' },
        outside:   { state: 'adjust',    title: 'Di luar area absen',                hint: 'Absen hanya bisa dilakukan di dalam zona yang diizinkan' },
        noLocation:{ state: 'adjust',    title: 'Menunggu lokasi...',                hint: 'Pastikan GPS/WiFi aktif dan izin lokasi diberikan' },
    };

    // ================== STATE ==================
    let userLocation = null;
    let isInGeozone = false;
    let authenticatedUser = null;
    let canAttendAnywhere = false;

    let isUserLocked = false;
    let lockedUserName = null;
    let currentDetectedUser = null;
    let faceRecognitionInterval = null;
    let consecutiveDetections = 0;
    let isProcessing = false;
    let isSubmitting = false;
    let faceMatcher = null;
    let modelsLoaded = false;
    let videoStarted = false;

    let bootMessage = { title: 'Memuat...', hint: '' };
    let bootFailed = false;
    let faceNotRegistered = false;
    let faceFeedback = FEEDBACK.searching;

    // 🔐 Token sekali pakai & sesi scan
    let attendanceToken = null;
    let lockSession = 0;

    // ▶️ Aksi berikutnya ditentukan server: 'in' | 'out' | 'missed_out' | 'done'
    let nextAction = @json($frNextAction);
    const MISSED_DATE = @json($frMissedDate);

    // Setelah absen gagal, scan dijeda supaya tidak terus-menerus mengirim absen otomatis
    let scanPaused = false;
    let pausedMessage = null;

    // 🗺️ Map
    let map = null;
    let userMarker = null;
    let mapInitialized = false;
    let geozonesData = null;
    let geoWatchId = null;

    // ================== DOM ==================
    const video = document.getElementById('video');
    const cameraEl = document.getElementById('fr-camera');
    const ovalProgress = document.getElementById('fr-oval-progress');
    const titleEl = document.getElementById('fr-title');
    const hintEl = document.getElementById('fr-hint');
    const unlockBtn = document.getElementById('unlock-btn');
    const modeEl = document.getElementById('fr-mode');
    const modeIconEl = document.getElementById('fr-mode-icon');
    const modeTitleEl = document.getElementById('fr-mode-title');
    const modeHintEl = document.getElementById('fr-mode-hint');

    const MODES = {
        in: {
            title: 'Check-In',
            icon: 'ki-entrance-right',
            hint: 'Hadapkan wajah ke kamera, check-in tercatat otomatis.'
        },
        out: {
            title: 'Check-Out',
            icon: 'ki-entrance-left',
            hint: 'Hadapkan wajah ke kamera, check-out tercatat otomatis.'
        },
        missed_out: {
            title: 'Tutup absen sebelumnya',
            icon: 'ki-time',
            hint: `Anda belum check-out${MISSED_DATE ? ' tanggal ' + MISSED_DATE : ''}. `
                + 'Scan pertama menutup absen itu, lalu scan sekali lagi untuk check-in hari ini.'
        },
        done: {
            title: 'Absen hari ini selesai',
            icon: 'ki-check-circle',
            hint: 'Check-in dan check-out hari ini sudah tercatat.'
        }
    };
    const locationStatus = document.getElementById('location-status');
    const mapDetails = document.getElementById('map-details');
    const clockTimeEl = document.getElementById('fr-clock-time');
    const clockDateEl = document.getElementById('fr-clock-date');

    // ================== JENDELA CHECK-IN ==================
    // null = user bebas waktu (tanpa jadwal / can_anytime)
    const CHECKIN_WINDOWS = @json($frCheckinWindows);
    // Pakai jam server, bukan jam HP (jam HP bisa diubah user)
    const SERVER_OFFSET_MS = (() => {
        const serverNow = @json($frServerNow);
        return serverNow ? (new Date(serverNow).getTime() - Date.now()) : 0;
    })();

    const checkinStatusEl = document.getElementById('fr-checkin-status');
    const checkinStatusIcon = document.getElementById('fr-checkin-status-icon');
    const checkinStatusTitle = document.getElementById('fr-checkin-status-title');
    const checkinStatusText = document.getElementById('fr-checkin-status-text');

    function serverNowMs() {
        return Date.now() + SERVER_OFFSET_MS;
    }

    function hhmm(ms) {
        return new Date(ms).toLocaleTimeString('id-ID', {
            hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta'
        });
    }

    function humanDuration(ms) {
        const totalMin = Math.max(0, Math.ceil(ms / 60000));
        const h = Math.floor(totalMin / 60);
        const m = totalMin % 60;
        if (h && m) return `${h} jam ${m} menit`;
        if (h) return `${h} jam`;
        return `${m} menit`;
    }

    function getCheckinState() {
        if (!CHECKIN_WINDOWS) return { open: true, free: true };

        const now = serverNowMs();
        for (const w of CHECKIN_WINDOWS) {
            const open = new Date(w.open).getTime();
            const close = new Date(w.close).getTime();
            if (now >= open && now <= close) {
                return { open: true, start: new Date(w.start).getTime(), close };
            }
        }

        const today = CHECKIN_WINDOWS[0];
        const open = new Date(today.open).getTime();
        if (now < open) {
            return {
                open: false,
                reason: 'not_open',
                opensAt: open,
                start: new Date(today.start).getTime(),
                remaining: open - now
            };
        }
        return { open: false, reason: 'closed', closedAt: new Date(today.close).getTime() };
    }

    function renderCheckinStatus() {
        if (!checkinStatusEl) return;

        const st = getCheckinState();

        // Info jendela check-in hanya relevan kalau aksi berikutnya check-in
        if (st.free || nextAction !== 'in') {
            checkinStatusEl.hidden = true;
            return;
        }

        checkinStatusEl.hidden = false;
        checkinStatusEl.dataset.type = st.open ? 'open' : st.reason;

        if (st.open) {
            const now = serverNowMs();
            checkinStatusIcon.className = 'ki-outline ki-check-circle';
            checkinStatusTitle.textContent = 'Check-in sedang dibuka';
            checkinStatusText.textContent = now < st.start
                ? `Jam masuk ${hhmm(st.start)}. Check-in sekarang tercatat pukul ${hhmm(st.start)}.`
                : `Jam masuk ${hhmm(st.start)}. Ditutup pukul ${hhmm(st.close)}.`;
        } else if (st.reason === 'not_open') {
            checkinStatusIcon.className = 'ki-outline ki-time';
            checkinStatusTitle.textContent = 'Check-in belum dibuka';
            checkinStatusText.textContent =
                `Dibuka pukul ${hhmm(st.opensAt)} (${humanDuration(st.remaining)} lagi). Jam masuk ${hhmm(st.start)}.`;
        } else {
            checkinStatusIcon.className = 'ki-outline ki-cross-circle';
            checkinStatusTitle.textContent = 'Check-in hari ini sudah ditutup';
            checkinStatusText.textContent =
                `Batas check-in pukul ${hhmm(st.closedAt)}. Silakan hubungi atasan/HR.`;
        }
    }

    // ================== UI HELPERS ==================
    function updateTime() {
        const now = new Date();
        clockTimeEl.textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        clockDateEl.textContent = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short' });
    }
    setInterval(updateTime, 1000);
    updateTime();

    // Status check-in diperbarui tiap detik; tombol ikut berubah saat jendela buka/tutup
    let lastCheckinOpen = getCheckinState().open;
    renderCheckinStatus();
    setInterval(() => {
        renderCheckinStatus();
        const nowOpen = getCheckinState().open;
        if (nowOpen !== lastCheckinOpen) {
            lastCheckinOpen = nowOpen;
            // Jendela check-in baru dibuka → mulai scan otomatis
            if (nowOpen) startFaceRecognition();
            updateButtonState();
        }
    }, 1000);

    function setFaceUI(state, title, hint, progress) {
        const p = Math.max(0, Math.min(100, progress || 0));
        requestAnimationFrame(() => {
            cameraEl.dataset.state = state;
            if (titleEl.textContent !== title) titleEl.textContent = title;
            if (hintEl.textContent !== (hint || '')) hintEl.textContent = hint || '';
            ovalProgress.style.strokeDashoffset = String(100 - p);
            // Ujung garis membulat tetap tampil sebagai titik saat 0% → sembunyikan
            ovalProgress.style.opacity = p > 0 ? '1' : '0';
        });
    }

    function updateLocationStatus(type, html) {
        requestAnimationFrame(() => {
            locationStatus.dataset.type = type;
            locationStatus.innerHTML = html;
        });
    }

    // ================== GEO ==================
    function haversineDistance(lat1, lon1, lat2, lon2) {
        const R = 6371e3;
        const φ1 = lat1 * Math.PI / 180;
        const φ2 = lat2 * Math.PI / 180;
        const Δφ = (lat2 - lat1) * Math.PI / 180;
        const Δλ = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(Δφ / 2) ** 2 + Math.cos(φ1) * Math.cos(φ2) * Math.sin(Δλ / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function checkGeozone(lat, lon, geozones) {
        return geozones.some(z => haversineDistance(lat, lon, z.latitude, z.longitude) <= z.radius);
    }

    // Lokasi terakhir dari watchPosition (dipakai sebagai cadangan kalau masih baru)
    let lastWatchedPos = null;
    const WATCHED_POS_MAX_AGE_MS = 30000; // maks 30 detik

    function requestPosition(options) {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                return reject({ code: 'UNSUPPORTED', message: 'Geolocation not supported' });
            }
            navigator.geolocation.getCurrentPosition(resolve, reject, options);
        });
    }

    /**
     * Ambil lokasi terbaru secara bertahap, supaya tetap jalan di laptop (tanpa GPS):
     *   1. Akurasi tinggi (GPS)           → ideal untuk HP
     *   2. Akurasi normal (WiFi/jaringan) → cara laptop menentukan lokasi
     *   3. Lokasi watchPosition ≤ 30 detik terakhir → kalau dua cara di atas timeout
     * Izin lokasi ditolak → langsung gagal, tidak dicoba lagi.
     */
    async function getFreshPosition() {
        const attempts = [
            { enableHighAccuracy: true,  timeout: 8000,  maximumAge: 0 },
            { enableHighAccuracy: false, timeout: 10000, maximumAge: 0 },
        ];

        let lastError = null;

        for (const options of attempts) {
            try {
                return await requestPosition(options);
            } catch (err) {
                lastError = err;
                // 1 = PERMISSION_DENIED → percuma dicoba lagi
                if (err && (err.code === 1 || err.code === 'UNSUPPORTED')) throw err;
            }
        }

        if (lastWatchedPos && (Date.now() - lastWatchedPos.timestamp) <= WATCHED_POS_MAX_AGE_MS) {
            return lastWatchedPos;
        }

        throw lastError || { code: 2, message: 'Position unavailable' };
    }

    // Harus sama dengan MAX_GPS_ACCURACY_METERS di AttendanceController
    const MAX_ACCURACY_M = @json($frMaxGpsAccuracy);
    const GOOD_ACCURACY_M = 50;          // sudah sebagus ini → berhenti lebih cepat
    const SAMPLING_DURATION_MS = 6000;   // maksimal 6 detik mengumpulkan lokasi

    /**
     * Kumpulkan beberapa pembacaan lokasi selama maks. 6 detik, lalu ambil yang PALING AKURAT.
     * Lokasi laptop (WiFi) naik-turun 100–200 m; satu kali baca sering kebetulan jelek.
     * Pembacaan dari watchPosition ≤ 30 detik terakhir ikut jadi kandidat.
     */
    function getBestPosition(onProgress, durationMs = SAMPLING_DURATION_MS) {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                return reject({ code: 'UNSUPPORTED' });
            }

            let best = null;
            let lastError = null;
            let finished = false;

            const consider = (pos) => {
                if (!best || pos.coords.accuracy < best.coords.accuracy) {
                    best = pos;
                    if (onProgress) onProgress(Math.round(best.coords.accuracy));
                }
            };

            if (lastWatchedPos && (Date.now() - lastWatchedPos.timestamp) <= WATCHED_POS_MAX_AGE_MS) {
                consider(lastWatchedPos);
            }

            const finish = () => {
                if (finished) return;
                finished = true;
                navigator.geolocation.clearWatch(watchId);
                clearTimeout(timer);

                if (best) return resolve(best);

                // Tidak ada pembacaan sama sekali → coba cara bertahap biasa
                getFreshPosition().then(resolve).catch(err => reject(err || lastError));
            };

            const watchId = navigator.geolocation.watchPosition(
                pos => {
                    lastWatchedPos = pos;
                    consider(pos);
                    if (pos.coords.accuracy <= GOOD_ACCURACY_M) finish();
                },
                err => {
                    lastError = err;
                    if (err && err.code === 1) { // izin ditolak → langsung gagal
                        finished = true;
                        navigator.geolocation.clearWatch(watchId);
                        clearTimeout(timer);
                        reject(err);
                    }
                },
                { enableHighAccuracy: true, maximumAge: 0, timeout: durationMs }
            );

            const timer = setTimeout(finish, durationMs);
        });
    }

    function locationErrorMessage(err) {
        if (err && err.code === 1) {
            return 'Izin lokasi ditolak. Klik ikon gembok di samping alamat situs, izinkan "Lokasi", lalu muat ulang halaman.';
        }
        if (err && err.code === 'UNSUPPORTED') {
            return 'Browser ini tidak mendukung lokasi. Gunakan Chrome, Edge, atau Safari versi terbaru.';
        }
        if (err && err.code === 3) {
            return 'Pengambilan lokasi terlalu lama. Pastikan WiFi/GPS aktif, lalu coba lagi.';
        }
        return 'Lokasi tidak bisa ditentukan. Pastikan WiFi/GPS aktif (di laptop: aktifkan WiFi & Location Services), lalu coba lagi.';
    }

    function applyLocation(pos) {
        userLocation = {
            lat: pos.coords.latitude,
            lon: pos.coords.longitude,
            accuracy: pos.coords.accuracy
        };

        const acc = `<small>±${Math.round(userLocation.accuracy)} m</small>`;

        if (canAttendAnywhere) {
            isInGeozone = true;
            updateLocationStatus('success', '<i class="ki-outline ki-check-circle"></i><span>Bisa absen dari mana saja</span>');
        } else {
            isInGeozone = checkGeozone(userLocation.lat, userLocation.lon, geozonesData?.geozones || []);
            if (isInGeozone) {
                updateLocationStatus('success', `<i class="ki-outline ki-geolocation"></i><span>Di dalam area absen ${acc}</span>`);
            } else {
                updateLocationStatus('warning', `<i class="ki-outline ki-cross-circle"></i><span>Di luar area absen ${acc}</span>`);
            }
        }

        updateUserMarker();
        updateButtonState();
    }

    function applyLocationError() {
        if (canAttendAnywhere) {
            isInGeozone = true;
            updateLocationStatus('success', '<i class="ki-outline ki-check-circle"></i><span>Bisa absen dari mana saja</span>');
        } else {
            isInGeozone = false;
            userLocation = null;
            updateLocationStatus('danger', '<i class="ki-outline ki-cross-circle"></i><span>GPS wajib diaktifkan</span>');
        }
        updateButtonState();
    }

    async function refreshLocation() {
        if (!geozonesData) return;
        updateLocationStatus('info', '<span class="fr-mini-spinner"></span><span>Memperbarui lokasi...</span>');
        try {
            applyLocation(await getFreshPosition());
        } catch (e) {
            applyLocationError();
        }
    }

    // 📍 Pantau lokasi terus-menerus selama halaman terbuka
    function startLocationWatch() {
        if (!navigator.geolocation || geoWatchId !== null) return;
        geoWatchId = navigator.geolocation.watchPosition(
            pos => {
                lastWatchedPos = pos;
                if (!isSubmitting) applyLocation(pos);
            },
            () => {},
            { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 }
        );
    }

    // ================== MAP (dimuat saat dibuka) ==================
    function initMap() {
        if (mapInitialized || !geozonesData || !mapDetails.open || typeof L === 'undefined') return;

        try {
            const zones = geozonesData.geozones;
            const center = userLocation
                ? [userLocation.lat, userLocation.lon]
                : zones.length ? [zones[0].latitude, zones[0].longitude] : [-6.2, 106.816666];

            map = L.map("map", {
                preferCanvas: true,
                zoomControl: true,
                attributionControl: false
            }).setView(center, 16);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                updateWhenIdle: true,
                updateWhenZooming: false,
                keepBuffer: 2
            }).addTo(map);

            zones.forEach(zone => {
                L.circle([zone.latitude, zone.longitude], {
                    color: "#3b82f6",
                    fillColor: "#3b82f6",
                    fillOpacity: 0.2,
                    radius: zone.radius,
                    weight: 2
                }).addTo(map).bindPopup(`<b>${zone.name}</b><br>Radius: ${zone.radius}m`);
            });

            mapInitialized = true;
            updateUserMarker();
            setTimeout(() => map.invalidateSize(), 150);
        } catch (error) {
            console.error('Map initialization error:', error);
        }
    }

    function updateUserMarker() {
        if (!map || !userLocation) return;
        const latLng = [userLocation.lat, userLocation.lon];
        if (userMarker) {
            userMarker.setLatLng(latLng);
        } else {
            userMarker = L.marker(latLng, {
                icon: L.divIcon({
                    className: 'custom-user-marker',
                    html: '<div style="background:#ef4444;width:16px;height:16px;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,.3);"></div>',
                    iconSize: [16, 16],
                    iconAnchor: [8, 8]
                })
            }).addTo(map);
        }
    }

    mapDetails.addEventListener('toggle', () => {
        initMap();
        if (map && mapDetails.open) setTimeout(() => map.invalidateSize(), 150);
    });

    // ================== PROFILE + LOCATION ==================
    async function loadUserGeozones() {
        try {
            const res = await fetch("/me", { headers: { "Accept": "application/json" } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();

            authenticatedUser = {
                id: data.id,
                name: data.name,
                email: data.email,
                face_descriptor: data.face_descriptor
            };
            canAttendAnywhere = {{ !empty($forceAnywhere) ? 'true' : 'false' }} || !!data.can_attend_anywhere;
            geozonesData = { geozones: data.geozones || [] };
        } catch (error) {
            console.error('Profile error:', error);
            bootFailed = true;
            bootMessage = { title: 'Gagal memuat profil', hint: 'Periksa koneksi lalu muat ulang halaman' };
            updateLocationStatus('danger', '<i class="ki-outline ki-cross-circle"></i><span>Gagal memuat profil</span>');
            updateButtonState();
            return;
        }

        // GPS jalan di background supaya tidak menahan loading model
        getFreshPosition()
            .then(pos => {
                lastWatchedPos = pos;
                applyLocation(pos);
                startLocationWatch();
            })
            .catch(() => applyLocationError())
            .finally(() => initMap());
    }

    // ================== ALUR ABSEN OTOMATIS ==================
    /**
     * Scan wajah hanya berjalan kalau memang ada yang bisa diabsenkan:
     *  - tidak sedang dijeda karena error / sedang mengirim
     *  - absen hari ini belum lengkap
     *  - kalau aksinya check-in, jendela check-in sedang dibuka
     */
    function canScanNow() {
        if (scanPaused || isSubmitting || nextAction === 'done') return false;
        if (nextAction === 'in' && !getCheckinState().open) return false;
        return true;
    }

    async function lockUser(userName) {
        if (isUserLocked) return;

        isUserLocked = true;
        lockedUserName = userName;
        currentDetectedUser = userName;
        stopFaceRecognition();

        // 📸 Foto diambil TEPAT saat wajah terverifikasi → ini bukti absennya
        const photo = capturePhoto(video);
        const session = ++lockSession;
        updateButtonState();

        try {
            const res = await fetch(TOKEN_URL, {
                method: "POST",
                headers: { "X-CSRF-TOKEN": CSRF, "Accept": "application/json" }
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();

            if (session !== lockSession || !isUserLocked) return;
            attendanceToken = data.token;
        } catch (e) {
            console.error('Token error:', e);
            if (session === lockSession) {
                unlockUser();
                faceFeedback = { state: 'mismatch', title: 'Gagal verifikasi sesi', hint: 'Mencoba lagi...' };
                updateButtonState();
            }
            return;
        }

        if (navigator.vibrate) navigator.vibrate(60);

        // ✅ Langsung kirim, tanpa tombol dan tanpa verifikasi ulang
        autoSubmit(photo, attendanceToken);
    }

    function unlockUser() {
        attendanceToken = null;
        lockSession++;

        isUserLocked = false;
        lockedUserName = null;
        currentDetectedUser = null;
        consecutiveDetections = 0;
        faceFeedback = FEEDBACK.searching;

        if (!document.hidden) startFaceRecognition();
        updateButtonState();
    }

    // ================== RENDER ==================
    function renderMode() {
        const mode = MODES[nextAction] || MODES.in;
        modeEl.dataset.mode = nextAction;
        modeIconEl.className = 'ki-outline ' + mode.icon;
        modeTitleEl.textContent = mode.title;
        modeHintEl.textContent = mode.hint;
    }

    // Nama lama dipertahankan karena dipanggil dari banyak tempat (lokasi, model, kamera, dll.)
    function updateButtonState() {
        renderMode();

        requestAnimationFrame(() => {
            unlockBtn.hidden = !(scanPaused && !isSubmitting && nextAction !== 'done');
        });

        // Selama mengirim absen, tampilan kamera dikendalikan langsung oleh autoSubmit()
        if (isSubmitting) return;

        if (bootFailed) {
            return setFaceUI('error', bootMessage.title, bootMessage.hint, 0);
        }
        if (faceNotRegistered) {
            return setFaceUI('error', 'Wajah belum terdaftar', 'Hubungi admin untuk mendaftarkan wajah Anda', 0);
        }
        if (nextAction === 'done') {
            return setFaceUI('success', 'Absen hari ini sudah lengkap', 'Check-in dan check-out hari ini sudah tercatat', 100);
        }
        if (scanPaused && pausedMessage) {
            return setFaceUI('error', pausedMessage.title, pausedMessage.hint, 0);
        }
        if (nextAction === 'in') {
            const st = getCheckinState();
            if (!st.open) {
                return st.reason === 'not_open'
                    ? setFaceUI('error', 'Check-in belum dibuka',
                        `Dibuka pukul ${hhmm(st.opensAt)} (${humanDuration(st.remaining)} lagi)`, 0)
                    : setFaceUI('error', 'Check-in hari ini sudah ditutup',
                        `Batas check-in pukul ${hhmm(st.closedAt)}. Hubungi atasan/HR.`, 0);
            }
        }
        if (!authenticatedUser || !modelsLoaded || !videoStarted) {
            return setFaceUI('loading', bootMessage.title, bootMessage.hint, 0);
        }
        if (isUserLocked) {
            return setFaceUI('verifying', 'Wajah terverifikasi', 'Menyiapkan absen...', 100);
        }

        const progress = faceFeedback.state === 'verifying'
            ? (consecutiveDetections / REQUIRED_CONSECUTIVE) * 100
            : 0;

        setFaceUI(faceFeedback.state, faceFeedback.title, faceFeedback.hint, progress);
    }

    // ================== CAMERA & MODELS ==================
    // Semua foto absen disimpan dengan ukuran yang sama: 480×640 (portrait 3:4),
    // sama seperti bingkai kamera di layar, dari HP maupun laptop.
    const PHOTO_WIDTH = 480;
    const PHOTO_HEIGHT = 640;

    function capturePhoto(vid) {
        const canvas = document.createElement("canvas");
        canvas.width = PHOTO_WIDTH;
        canvas.height = PHOTO_HEIGHT;
        const ctx = canvas.getContext("2d", { alpha: false });

        const vw = vid.videoWidth;
        const vh = vid.videoHeight;
        const targetRatio = PHOTO_WIDTH / PHOTO_HEIGHT;

        // Potong bagian tengah video sesuai rasio 3:4 (seperti object-fit: cover), tanpa distorsi
        let sw = vw;
        let sh = vh;
        if (vw && vh) {
            if (vw / vh > targetRatio) {
                sw = vh * targetRatio; // video lebih lebar (webcam laptop) → potong kiri-kanan
            } else {
                sh = vw / targetRatio; // video lebih tinggi (kamera HP) → potong atas-bawah
            }
        }
        const sx = (vw - sw) / 2;
        const sy = (vh - sh) / 2;

            // Mirror horizontal supaya foto sama seperti yang terlihat di layar (kamera selfie)
        ctx.translate(PHOTO_WIDTH, 0);
        ctx.scale(-1, 1);

        ctx.drawImage(vid, sx, sy, sw, sh, 0, 0, PHOTO_WIDTH, PHOTO_HEIGHT);
        return canvas.toDataURL("image/jpeg", 0.85);
    }
    async function loadModels() {
        if (modelsLoaded || bootFailed) return;

        bootMessage = { title: 'Menyiapkan pengenal wajah...', hint: 'Hanya sebentar' };
        updateButtonState();

        try {
            const modelPath = "/models";
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(modelPath),
                faceapi.nets.faceLandmark68Net.loadFromUri(modelPath),
                faceapi.nets.faceRecognitionNet.loadFromUri(modelPath)
            ]);
            modelsLoaded = true;
        } catch (error) {
            console.error('Model loading error:', error);
            bootFailed = true;
            bootMessage = { title: 'Gagal memuat model', hint: 'Periksa koneksi lalu muat ulang halaman' };
        }
        updateButtonState();
    }

    function startVideo() {
        if (videoStarted || bootFailed) return;

        bootMessage = { title: 'Membuka kamera...', hint: '' };
        updateButtonState();

        navigator.mediaDevices.getUserMedia({
            video: {
                width: { ideal: 640 },
                height: { ideal: 480 },
                facingMode: 'user',
                frameRate: { ideal: 20, max: 30 }
            }
        })
        .then(stream => {
            video.srcObject = stream;
            video.onloadedmetadata = () => {
                video.play().then(() => {
                    videoStarted = true;
                    updateButtonState();
                    startFaceRecognition();
                });
            };
        })
        .catch(err => {
            console.error('Camera error:', err);
            bootFailed = true;
            bootMessage = { title: 'Kamera tidak bisa diakses', hint: 'Izinkan akses kamera di pengaturan browser' };
            updateButtonState();
        });
    }

    function getOwnLabeledDescriptor() {
        if (!authenticatedUser || !authenticatedUser.face_descriptor) return null;

        let raw = authenticatedUser.face_descriptor;
        try {
            if (typeof raw === 'string') raw = JSON.parse(raw);
        } catch {
            return null;
        }
        if (!Array.isArray(raw) || raw.length !== 128) return null;

        return { label: authenticatedUser.name, descriptor: new Float32Array(raw) };
    }

    // Deteksi SEMUA wajah di frame (bukan cuma satu), lengkap dengan descriptor
    function detectFaces(inputSize) {
        return faceapi
            .detectAllFaces(video, new faceapi.TinyFaceDetectorOptions({
                inputSize: inputSize,
                scoreThreshold: 0.4
            }))
            .withFaceLandmarks()
            .withFaceDescriptors();
    }

    /**
     * Pilih wajah yang relevan dari semua wajah yang terdeteksi.
     * Wajah kecil di kejauhan (orang lewat di belakang) diabaikan,
     * tapi kalau ada 2+ wajah yang cukup dekat → 'multi'.
     */
    function pickFace(dets, centerTolerance) {
        const near = dets.filter(d => analyzeFacePosition(d.detection.box, centerTolerance) !== 'far');

        if (near.length > 1) return { status: 'multi', det: null };
        if (near.length === 1) {
            return { status: analyzeFacePosition(near[0].detection.box, centerTolerance), det: near[0] };
        }
        if (dets.length) {
            const biggest = dets.reduce((a, b) =>
                a.detection.box.width * a.detection.box.height >= b.detection.box.width * b.detection.box.height ? a : b
            );
            return { status: 'far', det: biggest };
        }
        return { status: 'none', det: null };
    }

    function createFaceMatcher(own, threshold = MATCH_THRESHOLD) {
        return {
            distanceTo(queryDescriptor) {
                return faceapi.euclideanDistance(queryDescriptor, own.descriptor);
            },
            findBestMatch(queryDescriptor) {
                const distance = faceapi.euclideanDistance(queryDescriptor, own.descriptor);
                return distance < threshold
                    ? { label: own.label, distance }
                    : { label: 'unknown', distance };
            }
        };
    }

    /**
     * Cek apakah wajah berada di dalam oval dengan ukuran yang pas.
     * Koordinat box dari face-api (resolusi asli video) dikonversi ke
     * koordinat viewBox SVG, dengan memperhitungkan object-fit: cover dan mirror.
     */
    function analyzeFacePosition(box, centerTolerance = FACE_CENTER_TOLERANCE) {
        const vw = video.videoWidth;
        const vh = video.videoHeight;
        const cw = cameraEl.clientWidth;
        const ch = cameraEl.clientHeight;
        if (!vw || !vh || !cw || !ch) return 'ok';

        const scale = Math.max(cw / vw, ch / vh);
        const offX = (cw - vw * scale) / 2;
        const offY = (ch - vh * scale) / 2;

        const centerX = cw - ((box.x + box.width / 2) * scale + offX); // mirror
        const centerY = (box.y + box.height / 2) * scale + offY;

        // Konversi piksel container → koordinat viewBox SVG (preserveAspectRatio "slice")
        const vbScale = Math.max(cw / OVAL.vbW, ch / OVAL.vbH);
        const vbOffX = (cw - OVAL.vbW * vbScale) / 2;
        const vbOffY = (ch - OVAL.vbH * vbScale) / 2;
        const fx = (centerX - vbOffX) / vbScale;
        const fy = (centerY - vbOffY) / vbScale;
        const fh = (box.height * scale) / vbScale;

        const sizeRatio = fh / (OVAL.ry * 2);
        if (sizeRatio < FACE_MIN_RATIO) return 'far';
        if (sizeRatio > FACE_MAX_RATIO) return 'close';

        const dx = (fx - OVAL.cx) / OVAL.rx;
        const dy = (fy - OVAL.cy) / OVAL.ry;
        if (dx * dx + dy * dy > centerTolerance) return 'offcenter';

        return 'ok';
    }

    function stopFaceRecognition() {
        if (faceRecognitionInterval) {
            clearInterval(faceRecognitionInterval);
            faceRecognitionInterval = null;
        }
    }

    function startFaceRecognition() {
        if (isUserLocked || faceRecognitionInterval || !modelsLoaded || !videoStarted || !authenticatedUser) return;
        if (!canScanNow()) { updateButtonState(); return; }

        if (!faceMatcher) {
            const own = getOwnLabeledDescriptor();
            if (!own) {
                faceNotRegistered = true;
                updateButtonState();
                return;
            }
            faceMatcher = createFaceMatcher(own);
        }

        faceFeedback = FEEDBACK.searching;
        updateButtonState();

        faceRecognitionInterval = setInterval(async () => {
            if (isUserLocked || isProcessing || document.hidden) return;
            if (!canScanNow()) {
                stopFaceRecognition();
                updateButtonState();
                return;
            }
            isProcessing = true;

            try {
                const dets = await detectFaces(160);
                if (isUserLocked) return;

                const { status: position, det } = pickFace(dets, FACE_CENTER_TOLERANCE);

                if (position === 'none') {
                    consecutiveDetections = 0;
                    currentDetectedUser = null;
                    faceFeedback = FEEDBACK.searching;
                } else {
                    if (position !== 'ok') { // 'far' | 'close' | 'offcenter' | 'multi'
                        consecutiveDetections = 0;
                        currentDetectedUser = null;
                        faceFeedback = FEEDBACK[position];
                    } else {
                        const result = faceMatcher.findBestMatch(det.descriptor);

                        if (result.label === 'unknown') {
                            consecutiveDetections = 0;
                            currentDetectedUser = 'unknown';
                            faceFeedback = FEEDBACK.mismatch;
                        } else {
                            consecutiveDetections++;
                            currentDetectedUser = result.label;
                            faceFeedback = FEEDBACK.verifying;

                            if (consecutiveDetections >= REQUIRED_CONSECUTIVE) {
                                // Cegah absen otomatis terkirim kalau lokasi jelas di luar zona
                                if (!canAttendAnywhere && !isInGeozone) {
                                    consecutiveDetections = 0;
                                    faceFeedback = userLocation ? FEEDBACK.outside : FEEDBACK.noLocation;
                                } else {
                                    updateButtonState(); // tampilkan progress penuh sebelum lock
                                    lockUser(result.label);
                                    return;
                                }
                            }
                        }
                    }
                }

                updateButtonState();
            } catch (error) {
                console.error('Detection error:', error);
            } finally {
                isProcessing = false;
            }
        }, 1000 / DETECTION_FPS);
    }

    // ================== KIRIM ABSEN OTOMATIS ==================
    const ERROR_TITLES = {
        CHECKIN_NOT_OPEN: 'Check-in Belum Dibuka',
        CHECKIN_CLOSED: 'Check-in Sudah Ditutup',
        CHECKOUT_TOO_EARLY: 'Belum Waktunya Check-Out',
        ALREADY_CHECKED_IN: 'Absen Hari Ini Sudah Lengkap',
        TOKEN_EXPIRED: 'Sesi Habis',
        OUTSIDE_GEOZONE: 'Di Luar Area',
        GPS_REQUIRED: 'Lokasi Wajib Aktif',
        GPS_INACCURATE: 'Lokasi Kurang Akurat',
    };

    async function autoSubmit(photo, token) {
        if (isSubmitting) return;
        isSubmitting = true;

        const actionLabel = nextAction === 'in' ? 'Check-In' : 'Check-Out';
        const setStep = (hint) => setFaceUI('processing', `Memproses ${actionLabel}...`, hint, 100);
        setStep('Mengambil lokasi terbaik...');

        try {
            // 1️⃣ Lokasi TERBARU (paling akurat dalam beberapa detik)
            let freshPos = null;
            try {
                freshPos = await getBestPosition(acc => setStep(`Mengambil lokasi terbaik... (±${acc} m)`));
                applyLocation(freshPos);
            } catch (gpsErr) {
                console.warn('Location error:', gpsErr);
                if (!canAttendAnywhere) {
                    throw { title: 'Lokasi Tidak Terbaca', userMessage: locationErrorMessage(gpsErr) };
                }
            }

            if (!canAttendAnywhere && freshPos && MAX_ACCURACY_M && freshPos.coords.accuracy > MAX_ACCURACY_M) {
                throw {
                    title: 'Lokasi Kurang Akurat',
                    userMessage: `Akurasi lokasi saat ini ±${Math.round(freshPos.coords.accuracy)} m (batas ${MAX_ACCURACY_M} m). `
                        + 'Di laptop: pastikan WiFi menyala dan Location Services aktif. Di HP: aktifkan GPS & mode akurasi tinggi. Lalu coba lagi.'
                };
            }

            if (!canAttendAnywhere && !isInGeozone) {
                throw { title: 'Di Luar Area', userMessage: 'Anda berada di luar area absen yang diizinkan.' };
            }

            // 2️⃣ Kirim — server yang menentukan check-in atau check-out
            setStep('Menyimpan absen...');

            const res = await fetch(SUBMIT_URL, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": CSRF
                },
                body: JSON.stringify({
                    name: authenticatedUser.name,
                    photo: photo,
                    latitude: userLocation?.lat,
                    longitude: userLocation?.lon,
                    accuracy: freshPos?.coords.accuracy,
                    attendance_token: token
                })
            });

            const data = await res.json().catch(() => ({ message: 'Respon server tidak valid.' }));
            attendanceToken = null;

            if (res.ok) {
                if (navigator.vibrate) navigator.vibrate([40, 60, 40]);

                // 🌙 Lupa check-out → absen lama sudah ditutup, minta scan sekali lagi untuk check-in
                if (data.missed_checkout) {
                    nextAction = data.next_action || 'in';
                    isSubmitting = false;
                    setFaceUI('success', 'Check-out sebelumnya tercatat', 'Scan sekali lagi untuk check-in', 100);
                    renderMode();
                    renderCheckinStatus();

                    await Swal.fire({
                        icon: 'info',
                        title: 'Check-out Sebelumnya Tercatat',
                        text: data.message,
                        confirmButtonText: 'Scan untuk Check-In',
                        allowOutsideClick: false
                    });

                    unlockUser(); // mulai scan lagi untuk check-in hari ini
                    return;
                }

                // ✅ Check-in / check-out biasa → tampilkan hasil, lalu ke halaman laporan
                const title = data.action === 'in' ? 'Check-In Berhasil' : 'Check-Out Berhasil';
                const hint = `Tercatat pukul ${data.recorded_time}` + (data.note ? ` · ${data.note}` : '');
                setFaceUI('success', title, hint, 100);
                nextAction = data.next_action || nextAction;
                renderMode();

                setTimeout(() => {
                    window.location.href = REPORT_URL + "?success=" + encodeURIComponent(data.message);
                }, SUCCESS_REDIRECT_MS);
                return;
            }

            if (data.next_action) nextAction = data.next_action;

            throw {
                title: ERROR_TITLES[data.error_code] || 'Absen Gagal',
                userMessage: data.message || 'Gagal menyimpan absen.'
            };
        } catch (err) {
            console.error('Submission error:', err);

            const title = err.title || 'Koneksi Bermasalah';
            const message = err.userMessage || 'Gagal mengirim absen. Periksa koneksi Anda.';

            // ⏸️ Jeda scan supaya tidak terus-menerus mengirim absen otomatis
            isSubmitting = false;
            scanPaused = true;
            pausedMessage = { title, hint: 'Tekan "Scan lagi" di bawah kamera untuk mencoba kembali' };
            unlockUser();
            renderCheckinStatus();

            Swal.fire({ title, text: message, icon: 'error', confirmButtonText: 'Mengerti' });
        }
    }

    // ================== EVENTS ==================
    unlockBtn.addEventListener('click', () => {
        if (isSubmitting) return;
        scanPaused = false;
        pausedMessage = null;
        unlockUser();
    });

    // 👋 Tab di-background / layar mati → hentikan scan & buang lokasi lama
    document.addEventListener('visibilitychange', () => {
        if (isSubmitting) return;

        if (document.hidden) {
            unlockUser();
            stopFaceRecognition();
            if (!canAttendAnywhere) {
                isInGeozone = false;
                userLocation = null;
                updateLocationStatus('info', '<i class="ki-outline ki-information"></i><span>Lokasi akan diperbarui...</span>');
            }
            updateButtonState();
        } else {
            if (authenticatedUser) refreshLocation();
            startFaceRecognition();
        }
    });

    // ================== ILUSTRASI CONTOH BENAR / SALAH ==================
    let exampleUid = 0;

    // Gambar orang sederhana (kepala + bahu), pusat kepala di (cx, cy)
    function personSVG(cx, cy, s) {
        return `
            <g transform="translate(${cx} ${cy}) scale(${s})">
                <path d="M-50 95 C-50 54 -27 43 0 43 C27 43 50 54 50 95 Z" fill="#2563eb"/>
                <rect x="-9" y="22" width="18" height="24" rx="6" fill="#e8b48f"/>
                <ellipse cx="0" cy="0" rx="25" ry="31" fill="#f2c7a5"/>
                <path d="M-26 -3 C-28 -30 -12 -36 0 -36 C14 -36 28 -30 26 -3 C20 -18 8 -22 -6 -20 C-14 -19 -22 -14 -26 -3 Z" fill="#3f2a1d"/>
                <circle cx="-9" cy="2" r="2.6" fill="#1f2937"/>
                <circle cx="9" cy="2" r="2.6" fill="#1f2937"/>
                <path d="M-7 15 Q0 21 7 15" stroke="#9a4a3a" stroke-width="2.2" fill="none" stroke-linecap="round"/>
            </g>`;
    }

    // Satu ilustrasi layar kamera dengan bingkai oval
    function exampleSVG(type) {
        const uid = 'frex' + (++exampleUid);
        const ok = type === 'ok';
        const ring = ok ? '#22c55e' : '#ef4444';

        let scene = '';
        if (type === 'ok')   scene = personSVG(60, 76, 1);          // pas di tengah bingkai
        if (type === 'out')  scene = personSVG(104, 66, 1);         // keluar ke samping
        if (type === 'far')  scene = personSVG(60, 88, 0.42);       // terlalu jauh / kecil
        if (type === 'away') scene = `
            <rect x="0" y="108" width="120" height="52" fill="#8b6b4a"/>
            <rect x="18" y="80" width="50" height="32" rx="3" fill="#cbd5e1"/>
            <rect x="22" y="84" width="42" height="24" rx="2" fill="#64748b"/>
            <rect x="12" y="110" width="62" height="5" rx="2" fill="#94a3b8"/>
            <rect x="80" y="92" width="16" height="20" rx="3" fill="#f8fafc"/>
            <path d="M96 97 q7 0 7 6 q0 6 -7 6" stroke="#f8fafc" stroke-width="2.5" fill="none"/>`; // meja, laptop, gelas

        const badge = ok
            ? `<path d="M94.5 20 l4 4 l7 -8" stroke="#fff" stroke-width="2.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/>`
            : `<path d="M96 16 l8 8 M104 16 l-8 8" stroke="#fff" stroke-width="2.8" stroke-linecap="round"/>`;

        return `
            <svg viewBox="0 0 120 160" role="img" aria-hidden="true">
                <defs>
                    <clipPath id="${uid}c"><rect width="120" height="160" rx="14"/></clipPath>
                    <mask id="${uid}m">
                        <rect width="120" height="160" fill="white"/>
                        <ellipse cx="60" cy="76" rx="36" ry="48" fill="black"/>
                    </mask>
                </defs>
                <g clip-path="url(#${uid}c)">
                    <rect width="120" height="160" fill="#6b7280"/>
                    ${scene}
                    <rect width="120" height="160" fill="rgba(9,12,20,.62)" mask="url(#${uid}m)"/>
                    <ellipse cx="60" cy="76" rx="36" ry="48" fill="none" stroke="${ring}" stroke-width="3"
                             ${ok ? '' : 'stroke-dasharray="5 4"'}/>
                </g>
                <circle cx="100" cy="20" r="12" fill="${ring}"/>
                ${badge}
            </svg>`;
    }

    const EXAMPLES = {
        ok:   { ok: true,  title: 'Benar', text: 'Wajah di tengah bingkai, menghadap kamera' },
        out:  { ok: false, title: 'Salah', text: 'Wajah keluar dari bingkai' },
        far:  { ok: false, title: 'Salah', text: 'Terlalu jauh dari kamera' },
        away: { ok: false, title: 'Salah', text: 'Kamera diarahkan ke tempat lain' },
    };

    function examplesHTML(types) {
        const cards = types.map(type => {
            const ex = EXAMPLES[type];
            return `
                <div class="fr-ex ${ex.ok ? 'is-ok' : 'is-bad'}">
                    ${exampleSVG(type)}
                    <div class="fr-ex-title">${ex.ok ? '✓' : '✕'} ${ex.title}</div>
                    <div class="fr-ex-text">${ex.text}</div>
                </div>`;
        }).join('');
        return `<div class="fr-ex-grid ${types.length === 4 ? 'is-4' : ''}">${cards}</div>`;
    }

    // ================== POPUP ATURAN BARU ==================
    // Otomatis sekali per hari; bisa dibuka lagi lewat tombol "Lihat contoh"
    function showRulesNotice(force = false) {
        const today = new Date().toLocaleDateString('en-CA'); // YYYY-MM-DD lokal
        const key = 'fr_rules_v2_seen_' + today; // v2 = aturan absen otomatis

        if (!force) {
            try {
                if (localStorage.getItem(key)) return Promise.resolve();
            } catch (e) { /* storage diblokir → tetap tampilkan */ }
        }

        return Swal.fire({
            title: 'Cara Absen yang Benar',
            width: 640,
            html: `
                <div style="text-align:left;font-size:14px;line-height:1.55">
                    <p style="margin:0 0 12px">
                        Absen sekarang <b>otomatis tanpa tombol</b>. Hadapkan wajah ke dalam
                        <b>bingkai oval</b> dan tahan sampai bingkai terisi penuh.
                    </p>
                    ${examplesHTML(['ok', 'out', 'far', 'away'])}
                    <ul style="padding-left:18px;margin:14px 0 0">
                        <li>Sistem otomatis menentukan <b>check-in</b> atau <b>check-out</b>.</li>
                        <li>Lupa check-out kemarin? Scan pertama menutup absen kemarin,
                            lalu <b>scan sekali lagi</b> untuk check-in hari ini.</li>
                        <li>Hanya <b>satu wajah</b> (wajah Anda sendiri) yang boleh ada di depan kamera.</li>
                    </ul>
                </div>`,
            confirmButtonText: 'Saya Mengerti',
            allowOutsideClick: force,
            allowEscapeKey: force
        }).then(() => {
            try { localStorage.setItem(key, '1'); } catch (e) { /* abaikan */ }
        });
    }

    document.getElementById('fr-show-examples').addEventListener('click', () => showRulesNotice(true));

    // ================== INIT ==================
    (async () => {
        bootMessage = { title: 'Memuat profil...', hint: '' };
        updateButtonState();
        await loadUserGeozones();

        // Popup tampil sambil model dimuat; scan baru mulai setelah user menekan "Saya Mengerti"
        const rulesAcknowledged = showRulesNotice();
        await loadModels();
        await rulesAcknowledged;

        startVideo();
    })();
});
</script>
@endpush
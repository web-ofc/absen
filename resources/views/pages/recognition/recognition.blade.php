@extends('layouts.master')
@section('butuh-faceapi', '1')
@section('butuh-peta', '1')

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
    .fr-camera[data-state="loading"] .fr-spinner { opacity: 1; }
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
                    <strong>Wajah harus tetap di dalam bingkai</strong>
                    Setelah wajah terverifikasi, jangan arahkan kamera ke tempat lain sampai absen selesai.
                    Jika wajah keluar dari bingkai, tombol absen dikunci dan Anda harus scan ulang.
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

                <div class="fr-pill" id="fr-pill" hidden>
                    <i class="ki-outline ki-time"></i>
                    <span id="fr-pill-text"></span>
                </div>

                <div class="fr-alert" id="fr-alert" role="alert" hidden>
                    <i class="ki-outline ki-shield-cross"></i>
                    <div>
                        <strong id="fr-alert-title">Wajah keluar dari bingkai!</strong>
                        <span id="fr-alert-text">Kembalikan wajah ke dalam bingkai.</span>
                    </div>
                </div>
            </div>

            <div class="fr-camera-footer">
                <button type="button" id="unlock-btn" class="fr-link" hidden>
                    <i class="ki-outline ki-arrows-circle"></i>
                    Scan ulang wajah
                </button>
            </div>
        </section>
        </div>

        <!-- Panel: di bawah kamera di HP, 5/12 kolom di laptop -->
        <div class="col-12 col-md-5">
        <aside class="fr-panel">
            <div class="fr-actions">
                <button id="absenMasukBtn" class="fr-btn fr-btn-in" disabled>
                    <i class="ki-outline ki-entrance-right"></i>
                    Check In
                </button>
                <button id="absenPulangBtn" class="fr-btn fr-btn-out" disabled>
                    <i class="ki-outline ki-entrance-left"></i>
                    Check Out
                </button>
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
    const LOCK_DURATION = 55;          // detik, di bawah TTL token server (60)
    const MATCH_THRESHOLD = 0.45;      // jarak euclidean maksimal untuk dianggap cocok
    // iPhone/iPad: Safari menjalankan deteksi wajah di thread utama dan lebih berat,
    // jadi frekuensinya diturunkan supaya halaman tetap bisa disentuh.
    const IS_IOS = /iP(hone|ad|od)/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const DETECTION_FPS = IS_IOS ? 2 : 4;
    // Frame cocok yang dibutuhkan sebelum terkunci (≈1-1,5 detik). Frame gagal sesekali hanya
    // mengurangi progres, tidak mengulang dari nol (dulu di iPhone lingkaran hijau jarang penuh).
    const REQUIRED_CONSECUTIVE = IS_IOS ? 3 : 4;
    // iPhone: frame kamera diperkecil dulu sebelum dideteksi supaya GPU Safari tidak macet.
    const IOS_DETECT_MAX_SIDE = 512;
    const TOKEN_URL = "{{ route('attendance.token') }}";
    const SUBMIT_URL = "/attendance";
    const REPORT_URL = "{{ route('attendancereport.index') }}";
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    // Geometri oval (harus sama dengan SVG di atas)
    const OVAL = { cx: 150, cy: 205, rx: 105, ry: 135, vbW: 300, vbH: 400 };
    // Batas ukuran wajah relatif tinggi oval
    const FACE_MIN_RATIO = 0.35;
    const FACE_MAX_RATIO = 0.92;
    // Seberapa jauh pusat wajah boleh dari pusat oval (0 = harus tepat di tengah)
    const FACE_CENTER_TOLERANCE = 0.15;

    // 🛡️ Penjaga wajah selama lock
    const GUARD_INTERVAL_MS = IS_IOS ? 900 : 500;        // cek posisi wajah tiap 0,5 detik
    const GUARD_CENTER_TOLERANCE = 0.30;  // lebih longgar dari saat scan, supaya tidak gampang berkedip
    const FACE_LOST_GRACE_SEC = 15;       // wajah keluar lebih dari ini → verifikasi dibatalkan
    const GUARD_MATCH_THRESHOLD = 0.55;   // jarak di atas ini = bukan pemilik akun (lebih longgar dari 0.45 saat scan)
    const GUARD_MISMATCH_FRAMES = 2;      // 2x berturut-turut wajah berbeda → langsung dibatalkan (≈1 detik)

    const FEEDBACK = {
        searching: { state: 'searching', title: 'Posisikan wajah di dalam bingkai', hint: 'Pastikan wajah terlihat jelas dan cahaya cukup' },
        far:       { state: 'adjust',    title: 'Dekatkan wajah Anda',               hint: 'Wajah terlalu jauh dari kamera' },
        close:     { state: 'adjust',    title: 'Jauhkan sedikit',                   hint: 'Wajah terlalu dekat dengan kamera' },
        offcenter: { state: 'adjust',    title: 'Posisikan wajah di tengah',         hint: 'Arahkan wajah ke dalam bingkai oval' },
        mismatch:  { state: 'mismatch',  title: 'Wajah tidak dikenali',              hint: 'Wajah tidak cocok dengan akun yang sedang login' },
        verifying: { state: 'verifying', title: 'Tahan sebentar...',                 hint: 'Jangan bergerak' },
        multi:     { state: 'adjust',    title: 'Hanya satu wajah',                  hint: 'Pastikan hanya wajah Anda yang ada di depan kamera' },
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
    let cameraOpening = false;
    let videoStarted = false;

    let bootMessage = { title: 'Memuat...', hint: '' };
    let bootFailed = false;
    let faceNotRegistered = false;
    let faceFeedback = FEEDBACK.searching;

    // 🔐 Token & timer lock
    let attendanceToken = null;
    let lockCountdownInterval = null;
    let lockRemaining = 0;
    let lockTotal = 0;
    let lockSession = 0;

    // 🛡️ Penjaga wajah
    let faceInFrame = true;
    let faceLostAt = null;
    let guardInterval = null;
    let guardBusy = false;
    let guardReason = null;        // 'lost' | 'multi' | 'mismatch'
    let guardMismatchCount = 0;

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
    const pillEl = document.getElementById('fr-pill');
    const pillTextEl = document.getElementById('fr-pill-text');
    const alertEl = document.getElementById('fr-alert');
    const alertTextEl = document.getElementById('fr-alert-text');
    const alertTitleEl = document.getElementById('fr-alert-title');

    const GUARD_MESSAGES = {
        lost: {
            title: 'Wajah keluar dari bingkai!',
            hint: 'Arahkan kembali wajah ke dalam bingkai oval',
            text: (s) => `Kembalikan dalam ${s} detik, atau verifikasi dibatalkan.`
        },
        multi: {
            title: 'Terdeteksi lebih dari satu wajah!',
            hint: 'Hanya wajah Anda yang boleh di depan kamera',
            text: (s) => `Pastikan hanya wajah Anda di depan kamera (${s} detik).`
        },
        mismatch: {
            title: 'Wajah tidak cocok!',
            hint: 'Hanya pemilik akun yang boleh di depan kamera',
            text: () => 'Wajah berbeda terdeteksi. Verifikasi akan dibatalkan.'
        }
    };
    const unlockBtn = document.getElementById('unlock-btn');
    const absenMasukBtn = document.getElementById('absenMasukBtn');
    const absenPulangBtn = document.getElementById('absenPulangBtn');
    const locationStatus = document.getElementById('location-status');
    const mapDetails = document.getElementById('map-details');
    const clockTimeEl = document.getElementById('fr-clock-time');
    const clockDateEl = document.getElementById('fr-clock-date');

    // ================== UI HELPERS ==================
    function updateTime() {
        const now = new Date();
        clockTimeEl.textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        clockDateEl.textContent = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short' });
    }
    setInterval(updateTime, 1000);
    updateTime();

    function setFaceUI(state, title, hint, progress) {
        const p = Math.max(0, Math.min(100, progress || 0));
        requestAnimationFrame(() => {
            cameraEl.dataset.state = state;
            if (titleEl.textContent !== title) titleEl.textContent = title;
            if (hintEl.textContent !== (hint || '')) hintEl.textContent = hint || '';
            ovalProgress.style.strokeDashoffset = String(100 - p);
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

    // Akurasi lokasi ikut dihitung: laptop tanpa GPS menebak lokasi dari WiFi dan bisa
    // meleset walau sudah di dalam kantor. Toleransi maks 100 m (sama dengan server).
    const GEO_TOLERANCE_MAX = 100;
    function checkGeozone(lat, lon, geozones, accuracy) {
        const tol = Math.min(Math.max(Number(accuracy) || 0, 0), GEO_TOLERANCE_MAX);
        return geozones.some(z => haversineDistance(lat, lon, z.latitude, z.longitude) - tol <= z.radius);
    }

    // Jarak ke tepi area terdekat (meter), untuk keterangan saat di luar area.
    function nearestZoneGap(lat, lon, geozones) {
        let best = null;
        for (const z of geozones) {
            const gap = haversineDistance(lat, lon, z.latitude, z.longitude) - z.radius;
            if (best === null || gap < best.gap) best = { gap, name: z.name };
        }
        return best;
    }

    function getFreshPosition() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) return reject(new Error('Geolocation not supported'));
            navigator.geolocation.getCurrentPosition(resolve, reject, {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            });
        });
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
            const zones = geozonesData?.geozones || [];
            isInGeozone = checkGeozone(userLocation.lat, userLocation.lon, zones, userLocation.accuracy);
            if (isInGeozone) {
                updateLocationStatus('success', `<i class="ki-outline ki-geolocation"></i><span>Di dalam area absen ${acc}</span>`);
            } else {
                const near = nearestZoneGap(userLocation.lat, userLocation.lon, zones);
                const gap = near ? ` · ${Math.round(near.gap)} m dari ${near.name}` : '';
                updateLocationStatus('warning', `<i class="ki-outline ki-cross-circle"></i><span>Di luar area absen${gap} ${acc}</span>`);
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
            pos => { if (!isSubmitting) applyLocation(pos); },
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
            canAttendAnywhere = !!data.can_attend_anywhere;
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
                applyLocation(pos);
                startLocationWatch();
            })
            .catch(() => applyLocationError())
            .finally(() => initMap());
    }

    // ================== LOCK / UNLOCK ==================
    function clearLockTimers() {
        if (lockCountdownInterval) {
            clearInterval(lockCountdownInterval);
            lockCountdownInterval = null;
        }
    }

    async function lockUser(userName) {
        if (isUserLocked) return;

        isUserLocked = true;
        lockedUserName = userName;
        currentDetectedUser = userName;
        stopFaceRecognition();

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
            lockTotal = Math.min(LOCK_DURATION, (data.expires_in ?? 60) - 5);
            lockRemaining = lockTotal;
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

        startFaceGuard();
        clearLockTimers();
        lockCountdownInterval = setInterval(() => {
            lockRemaining--;
            if (lockRemaining <= 0) {
                unlockUser();
            } else {
                updateButtonState();
            }
        }, 1000);

        updateButtonState();
    }

    // ================== PENJAGA WAJAH (selama lock) ==================
    function lostSecondsLeft() {
        if (faceInFrame || !faceLostAt) return FACE_LOST_GRACE_SEC;
        return Math.max(0, Math.ceil(FACE_LOST_GRACE_SEC - (Date.now() - faceLostAt) / 1000));
    }

    function stopFaceGuard() {
        if (guardInterval) {
            clearInterval(guardInterval);
            guardInterval = null;
        }
        faceInFrame = true;
        faceLostAt = null;
        guardReason = null;
        guardMismatchCount = 0;
    }

    /**
     * Penjaga selama lock. Setiap 0,5 detik dicek:
     *   1. Ada wajah di dalam bingkai?                  → kalau tidak: 'lost' (ada waktu tenggang)
     *   2. Hanya satu wajah?                            → kalau tidak: 'multi' (ada waktu tenggang)
     *   3. Wajah itu MASIH pemilik akun yang login?     → kalau tidak: verifikasi LANGSUNG dibatalkan
     */
    function startFaceGuard() {
        stopFaceGuard();

        guardInterval = setInterval(async () => {
            if (!isUserLocked || isSubmitting || guardBusy || document.hidden) return;
            guardBusy = true;

            try {
                const dets = await detectFaces(160);
                if (!isUserLocked || isSubmitting) return;

                const { status, det } = pickFace(dets, GUARD_CENTER_TOLERANCE);
                let reason = null;

                if (status === 'multi') {
                    reason = 'multi';
                } else if (!det || (status !== 'ok' && status !== 'close')) {
                    reason = 'lost';
                } else {
                    // 🔐 Cek identitas: wajah di bingkai harus tetap pemilik akun
                    const distance = faceMatcher.distanceTo(det.descriptor);

                    if (distance >= GUARD_MATCH_THRESHOLD) {
                        guardMismatchCount++;
                        if (guardMismatchCount >= GUARD_MISMATCH_FRAMES) {
                            cancelLockIdentity(distance);
                            return;
                        }
                        reason = 'mismatch';
                    } else {
                        guardMismatchCount = 0;
                    }
                }

                if (!reason) {
                    faceInFrame = true;
                    faceLostAt = null;
                    guardReason = null;
                } else {
                    if (faceInFrame) {
                        faceInFrame = false;
                        faceLostAt = Date.now();
                        if (navigator.vibrate) navigator.vibrate([80, 60, 80]);
                    }
                    guardReason = reason;

                    if (lostSecondsLeft() <= 0) {
                        cancelLockFaceLost();
                        return;
                    }
                }

                updateButtonState();
            } catch (e) {
                console.error('Face guard error:', e);
            } finally {
                guardBusy = false;
            }
        }, GUARD_INTERVAL_MS);
    }

    function cancelLockIdentity(distance) {
        console.warn('Face guard: different face detected during lock', { distance });
        unlockUser();
        faceFeedback = {
            state: 'mismatch',
            title: 'Verifikasi dibatalkan',
            hint: 'Wajah berbeda terdeteksi. Scan ulang dengan wajah Anda sendiri.'
        };
        updateButtonState();

        Swal.fire({
            icon: 'error',
            title: 'Wajah Berbeda Terdeteksi',
            width: 480,
            html: `
                <p style="margin:0">
                    Kamera mendeteksi wajah yang <b>bukan pemilik akun ini</b>.
                    Verifikasi dibatalkan.
                </p>
                <p style="margin:10px 0 0">
                    Absen hanya bisa dilakukan dengan <b>wajah Anda sendiri</b>, dan hanya
                    <b>satu wajah</b> yang boleh berada di depan kamera.
                </p>`,
            confirmButtonText: 'Scan Ulang'
        });
    }

    function cancelLockFaceLost() {
        unlockUser();
        faceFeedback = {
            state: 'mismatch',
            title: 'Verifikasi dibatalkan',
            hint: 'Wajah keluar dari bingkai. Silakan scan ulang.'
        };
        updateButtonState();

        Swal.fire({
            icon: 'warning',
            title: 'Verifikasi Dibatalkan',
            width: 480,
            html: `
                <p style="margin:0 0 12px">
                    Wajah Anda keluar dari bingkai lebih dari <b>${FACE_LOST_GRACE_SEC} detik</b>.
                    Silakan scan ulang dan <b>tetap di dalam bingkai</b> sampai absen selesai.
                </p>
                ${examplesHTML(['ok', 'out'])}`,
            confirmButtonText: 'Scan Ulang'
        });
    }

    function unlockUser() {
        stopFaceGuard();
        clearLockTimers();
        attendanceToken = null;
        lockRemaining = 0;
        lockTotal = 0;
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
    function updateButtonState() {
        const detectedUser = isUserLocked ? lockedUserName : currentDetectedUser;
        const isAuthorizedUser = !!authenticatedUser && detectedUser === authenticatedUser.name;
        const canAbsen = isUserLocked && !!attendanceToken && isAuthorizedUser && isInGeozone && faceInFrame && !isSubmitting;
        const showPill = isUserLocked && !!attendanceToken && !isSubmitting;
        const showAlert = isUserLocked && !!attendanceToken && !faceInFrame && !isSubmitting;
        const secondsLeft = lostSecondsLeft();

        requestAnimationFrame(() => {
            absenMasukBtn.disabled = !canAbsen;
            absenPulangBtn.disabled = !canAbsen;
            unlockBtn.hidden = !(isUserLocked && !isSubmitting);
            pillEl.hidden = !showPill || showAlert;
            if (showPill) pillTextEl.textContent = `Berlaku ${lockRemaining} detik`;
            alertEl.hidden = !showAlert;
            if (showAlert) {
                const msg = GUARD_MESSAGES[guardReason] || GUARD_MESSAGES.lost;
                alertTitleEl.textContent = msg.title;
                alertTextEl.textContent = msg.text(secondsLeft);
            }
        });

        if (isSubmitting) return;

        if (bootFailed) {
            return setFaceUI('error', bootMessage.title, bootMessage.hint, 0);
        }
        if (faceNotRegistered) {
            return setFaceUI('error', 'Wajah belum terdaftar', 'Hubungi admin untuk mendaftarkan wajah Anda', 0);
        }
        if (!authenticatedUser || !modelsLoaded || !videoStarted) {
            return setFaceUI('loading', bootMessage.title, bootMessage.hint, 0);
        }

        if (isUserLocked) {
            const remainingPct = lockTotal ? (lockRemaining / lockTotal) * 100 : 100;
            if (!attendanceToken) {
                return setFaceUI('verifying', 'Memverifikasi...', 'Mohon tunggu sebentar', 100);
            }
            if (!faceInFrame) {
                const msg = GUARD_MESSAGES[guardReason] || GUARD_MESSAGES.lost;
                return setFaceUI('lost', msg.title, msg.hint, remainingPct);
            }
            if (!isInGeozone) {
                return setFaceUI('outside', 'Di luar area absen', 'Wajah terverifikasi, tapi lokasi Anda di luar zona', remainingPct);
            }
            return setFaceUI('locked', 'Wajah terverifikasi', 'Tetap di dalam bingkai, lalu pilih Check In / Check Out', remainingPct);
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

    /**
     * Deteksi pertama TensorFlow (WebGL) lambat 1-3 detik karena menyusun shader GPU.
     * Jalankan sekali pada gambar kosong saat popup aturan masih dibaca, supaya begitu
     * kamera menyala wajah langsung terdeteksi. Ukuran 160 & 224 = ukuran yang dipakai scan.
     */
    async function warmUpModels() {
        try {
            const blank = document.createElement('canvas');
            blank.width = blank.height = 224;
            const ctx = blank.getContext('2d');
            ctx.fillStyle = '#808080';
            ctx.fillRect(0, 0, 224, 224);
            for (const inputSize of [160, 224]) {
                await faceapi.detectAllFaces(blank, new faceapi.TinyFaceDetectorOptions({ inputSize, scoreThreshold: 0.4 }));
            }
            const face = document.createElement('canvas');
            face.width = face.height = 150;
            face.getContext('2d').drawImage(blank, 0, 0, 150, 150);
            await faceapi.nets.faceLandmark68Net.detectLandmarks(face);
            await faceapi.computeFaceDescriptor(face);
        } catch (e) {
            console.warn('Warm-up model dilewati:', e);
        }
    }

    // Status persiapan pengenal wajah yang jujur: tahap + detik berjalan (pertama kali bisa ±10 detik).
    let modelPhase = '';
    let modelStartedAt = 0;
    function refreshModelStatus() {
        if (modelsLoaded || bootFailed) return;
        const secs = Math.max(0, Math.round((Date.now() - modelStartedAt) / 1000));
        if (videoStarted) {
            bootMessage = { title: 'Kamera siap', hint: `Menyelesaikan pengenal wajah... ${secs} dtk` };
        } else if (!cameraOpening) {
            bootMessage = { title: 'Menyiapkan pengenal wajah...', hint: `${modelPhase} · ${secs} dtk (pertama kali bisa ±10 dtk)` };
        }
        updateButtonState();
    }

    async function loadModels() {
        if (modelsLoaded || bootFailed) return;

        modelPhase = 'Mengunduh data wajah';
        modelStartedAt = Date.now();
        refreshModelStatus();
        const ticker = setInterval(() => {
            if (modelsLoaded || bootFailed) return clearInterval(ticker);
            refreshModelStatus();
        }, 1000);

        // iPhone/iPad: matikan "packing" WebGL TensorFlow (versi lama face-api) yang dikenal
        // bikin Safari iOS macet/hasil kacau. Sedikit lebih lambat, tapi stabil.
        if (IS_IOS) {
            try { faceapi.tf.ENV.set('WEBGL_PACK', false); } catch (e) { console.warn('WEBGL_PACK', e); }
        }

        try {
            const modelPath = "/models";
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(modelPath),
                faceapi.nets.faceLandmark68Net.loadFromUri(modelPath),
                faceapi.nets.faceRecognitionNet.loadFromUri(modelPath)
            ]);
            modelPhase = 'Memanaskan pengenal wajah';
            refreshModelStatus();
            await warmUpModels();
            modelsLoaded = true;
            if (videoStarted) startFaceRecognition();
        } catch (error) {
            console.error('Model loading error:', error);
            bootFailed = true;
            bootMessage = { title: 'Gagal memuat model', hint: 'Periksa koneksi lalu muat ulang halaman' };
        }
        updateButtonState();
    }

    function startVideo() {
        if (videoStarted || bootFailed) return;

        cameraOpening = true;
        bootMessage = { title: 'Membuka kamera...', hint: '' };
        updateButtonState();

        navigator.mediaDevices.getUserMedia({
            // iPhone/iPad: kamera depan aslinya 4:3. Format 16:9 (1280x720) adalah potongan sensor
            // sehingga terlihat nge-zoom; minta 4:3 supaya bidang pandang penuh.
            video: IS_IOS ? {
                width: { ideal: 1280 },
                height: { ideal: 960 },
                aspectRatio: { ideal: 4 / 3 },
                facingMode: 'user',
                frameRate: { ideal: 15, max: 30 }
            } : {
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
                    cameraOpening = false;
                    refreshModelStatus();
                    updateButtonState();
                    startFaceRecognition();
                });
            };
        })
        .catch(err => {
            cameraOpening = false;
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
    // Ukuran sumber deteksi terakhir (video asli, atau kanvas kecil di iPhone) untuk hitung posisi wajah.
    let detectSrcW = 0;
    let detectSrcH = 0;
    let detectCanvas = null;

    function detectionInput() {
        const vw = video.videoWidth;
        const vh = video.videoHeight;
        if (!IS_IOS || !vw || !vh || Math.max(vw, vh) <= IOS_DETECT_MAX_SIDE) {
            detectSrcW = vw;
            detectSrcH = vh;
            return video;
        }
        const scale = IOS_DETECT_MAX_SIDE / Math.max(vw, vh);
        const w = Math.round(vw * scale);
        const h = Math.round(vh * scale);
        if (!detectCanvas) detectCanvas = document.createElement('canvas');
        if (detectCanvas.width !== w || detectCanvas.height !== h) {
            detectCanvas.width = w;
            detectCanvas.height = h;
        }
        detectCanvas.getContext('2d').drawImage(video, 0, 0, w, h);
        detectSrcW = w;
        detectSrcH = h;
        return detectCanvas;
    }

    function detectFaces(inputSize) {
        return faceapi
            .detectAllFaces(detectionInput(), new faceapi.TinyFaceDetectorOptions({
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
        const vw = detectSrcW || video.videoWidth;
        const vh = detectSrcH || video.videoHeight;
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
            isProcessing = true;

            try {
                const dets = await detectFaces(160);
                if (isUserLocked) return;

                const { status: position, det } = pickFace(dets, FACE_CENTER_TOLERANCE);

                if (position === 'none') {
                    consecutiveDetections = Math.max(0, consecutiveDetections - 1);
                    currentDetectedUser = null;
                    faceFeedback = FEEDBACK.searching;
                } else {
                    if (position !== 'ok') { // 'far' | 'close' | 'offcenter' | 'multi'
                        consecutiveDetections = position === 'multi' ? 0 : Math.max(0, consecutiveDetections - 1);
                        currentDetectedUser = null;
                        faceFeedback = FEEDBACK[position];
                    } else {
                        const result = faceMatcher.findBestMatch(det.descriptor);

                        if (result.label === 'unknown') {
                            consecutiveDetections = Math.max(0, consecutiveDetections - 2);
                            currentDetectedUser = 'unknown';
                            faceFeedback = FEEDBACK.mismatch;
                        } else {
                            consecutiveDetections++;
                            currentDetectedUser = result.label;
                            faceFeedback = FEEDBACK.verifying;

                            if (consecutiveDetections >= REQUIRED_CONSECUTIVE) {
                                updateButtonState(); // tampilkan progress penuh sebelum lock
                                lockUser(result.label);
                                return;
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

    // 👤 Cek ulang wajah saat tombol dipencet
    async function verifyFaceNow() {
        if (!faceMatcher || !authenticatedUser) return false;
        try {
            const dets = await detectFaces(224);
            const { status, det } = pickFace(dets, GUARD_CENTER_TOLERANCE);

            // Harus tepat satu wajah, di dalam bingkai, dan wajah pemilik akun (threshold ketat)
            if (!det || (status !== 'ok' && status !== 'close')) return false;
            return faceMatcher.findBestMatch(det.descriptor).label === authenticatedUser.name;
        } catch (e) {
            console.error('Re-verify error:', e);
            return false;
        }
    }

    // ================== SUBMIT ==================
    async function submitAttendance(type) {
        if (isSubmitting) return;

        if (!authenticatedUser) {
            Swal.fire({ title: 'Error', text: 'Sesi tidak valid. Muat ulang halaman.', icon: 'error' });
            return;
        }

        if (!isUserLocked || !attendanceToken) {
            Swal.fire({ title: 'Sesi Habis', text: 'Silakan scan wajah ulang.', icon: 'warning' });
            unlockUser();
            return;
        }

        if (lockedUserName !== authenticatedUser.name) {
            Swal.fire({ title: 'Unauthorized', text: 'Wajah tidak cocok dengan akun Anda.', icon: 'error' });
            unlockUser();
            return;
        }

        if (!faceInFrame) {
            Swal.fire({
                icon: 'warning',
                title: 'Wajah di Luar Bingkai',
                width: 480,
                html: `
                    <p style="margin:0 0 12px">Arahkan wajah Anda kembali ke dalam bingkai oval, lalu tekan tombol lagi.</p>
                    ${examplesHTML(['ok', 'out'])}`,
                confirmButtonText: 'Mengerti'
            });
            return;
        }

        const token = attendanceToken;
        isSubmitting = true;
        clearLockTimers();
        updateButtonState();

        Swal.fire({
            title: type === 'in' ? 'Check In' : 'Check Out',
            html: '<div class="spinner-border text-primary mb-3"></div><p id="swal-step">Memverifikasi wajah...</p>',
            allowOutsideClick: false,
            showConfirmButton: false
        });

        const setStep = (text) => {
            const el = document.getElementById('swal-step');
            if (el) el.textContent = text;
        };

        try {
            // 1️⃣ Wajah masih di depan kamera?
            const faceOk = await verifyFaceNow();
            if (!faceOk) {
                throw {
                    title: 'Verifikasi Wajah Gagal',
                    userMessage: 'Saat tombol ditekan, wajah Anda tidak terverifikasi. Pastikan hanya wajah Anda yang ada di dalam bingkai, lalu scan ulang.'
                };
            }

            // 2️⃣ Lokasi TERBARU
            setStep('Mengambil lokasi terbaru...');
            let freshPos = null;
            try {
                freshPos = await getFreshPosition();
                applyLocation(freshPos);
            } catch (gpsErr) {
                if (!canAttendAnywhere) {
                    throw {
                        title: 'GPS Error',
                        userMessage: 'Gagal mengambil lokasi terbaru. Pastikan GPS aktif dan izin lokasi diberikan.'
                    };
                }
            }

            if (!canAttendAnywhere && !isInGeozone) {
                throw {
                    title: 'Di Luar Area',
                    userMessage: 'Anda berada di luar area absen yang diizinkan.'
                };
            }

            // 3️⃣ Kirim
            setStep(type === 'in' ? 'Menyimpan Check In...' : 'Menyimpan Check Out...');
            const photo = capturePhoto(video);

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
                    type: type,
                    latitude: userLocation?.lat,
                    longitude: userLocation?.lon,
                    accuracy: freshPos?.coords.accuracy ?? userLocation?.accuracy,
                    attendance_token: token
                })
            });

            const data = await res.json().catch(() => ({ message: 'Respon server tidak valid.' }));
            attendanceToken = null;

            if (res.ok) {
                if (navigator.vibrate) navigator.vibrate([40, 60, 40]);
                await new Promise(resolve => setTimeout(resolve, 500));
                window.location.href = REPORT_URL + "?success=" + encodeURIComponent(data.message);
                return;
            }

            throw { title: 'Gagal', userMessage: data.message || 'Gagal menyimpan absen.' };

        } catch (err) {
            console.error('Submission error:', err);
            Swal.fire({
                title: err.title || 'Koneksi Bermasalah',
                text: err.userMessage || 'Gagal mengirim absen. Periksa koneksi Anda.',
                icon: 'error'
            });
            isSubmitting = false;
            unlockUser();
        }
    }

    // ================== EVENTS ==================
    absenMasukBtn.addEventListener('click', () => submitAttendance('in'));
    absenPulangBtn.addEventListener('click', () => submitAttendance('out'));

    unlockBtn.addEventListener('click', () => {
        if (!isSubmitting) unlockUser();
    });

    // 👋 Tab di-background / layar mati → buang lock & lokasi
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
        const key = 'fr_rules_seen_' + today;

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
                        Wajah harus <b>tetap berada di dalam bingkai oval</b>
                        dari saat scan sampai tombol absen ditekan.
                    </p>
                    ${examplesHTML(['ok', 'out', 'far', 'away'])}
                    <ul style="padding-left:18px;margin:14px 0 0">
                        <li>Tombol absen <b>terkunci</b> saat wajah keluar dari bingkai.</li>
                        <li>Keluar lebih dari <b>${FACE_LOST_GRACE_SEC} detik</b> → verifikasi dibatalkan, harus scan ulang.</li>
                        <li>Wajah <b>diperiksa ulang</b> tepat saat tombol ditekan.</li>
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

        // Profil, model wajah, dan popup aturan berjalan bersamaan (dulu berurutan).
        // Scan tetap baru mulai setelah user menekan "Saya Mengerti" dan model siap.
        const rulesAcknowledged = showRulesNotice();
        const modelsReady = loadModels();
        await loadUserGeozones();
        await rulesAcknowledged;

        // Kamera langsung dibuka (karyawan sudah melihat wajahnya) sementara pengenal wajah selesai disiapkan.
        startVideo();
        await modelsReady;
        startFaceRecognition();
    })();
});
</script>
@endpush
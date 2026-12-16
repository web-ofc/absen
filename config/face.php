<?php

return [
    /*
    | Verifikasi wajah mobile (MobileFaceNet di HP, dihitung ulang di server).
    | Kedua vektor dinormalisasi L2 lalu dihitung jarak Euclidean (0 = identik, 2 = berlawanan).
    | Nilai awal 1.0 setara cosine similarity 0.5; kalibrasi bersama tim mobile dengan data uji nyata.
    */
    // Kalibrasi 15-12-2026 dari data prod: 39% pasangan orang berbeda berjarak <= 1.0, jadi 1.0 terlalu longgar.
    'mobile_max_distance' => (float) env('FACE_MOBILE_MAX_DISTANCE', 0.85),

    // Tolak bila wajah lebih mirip karyawan lain yang terdaftar (selisih > margin) daripada pemilik akun.
    'mobile_identity_check' => (bool) env('FACE_MOBILE_IDENTITY_CHECK', true),
    'mobile_identity_margin' => (float) env('FACE_MOBILE_IDENTITY_MARGIN', 0.05),

    // Jarak di bawah ini hampir mustahil dari kamera sungguhan: dianggap vektor yang diputar ulang.
    'mobile_replay_distance' => (float) env('FACE_MOBILE_REPLAY_DISTANCE', 0.01),

    /*
    | Verifikasi pakai model WEB (face-api, sama dengan absen web) lewat face-service lokal (folder face-service/).
    | Foto absen dari HP dihitung vektornya di server lalu dibandingkan dengan users.face_descriptor (wajah web).
    | Kalibrasi 15-12-2026 (foto absen nyata): wajah sendiri 0.28–0.44, orang lain paling mirip 0.43–0.56.
    | Bila face-service mati / karyawan belum punya wajah web: otomatis pakai verifikasi mobile di atas.
    */
    'web_model_enabled' => (bool) env('FACE_WEB_MODEL_ENABLED', false),
    'web_model_url' => env('FACE_WEB_MODEL_URL', 'http://127.0.0.1:3910'),
    'web_model_max_distance' => (float) env('FACE_WEB_MODEL_MAX_DISTANCE', 0.5),
    'web_model_identity_margin' => (float) env('FACE_WEB_MODEL_IDENTITY_MARGIN', 0.02),
    'web_model_timeout' => (int) env('FACE_WEB_MODEL_TIMEOUT', 8),

    'mobile_min_dimensions' => 128,
    'mobile_max_dimensions' => 512,
];

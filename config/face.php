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

    'mobile_min_dimensions' => 128,
    'mobile_max_dimensions' => 512,
];

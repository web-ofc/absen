<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Haadhir Realtime Configuration (Soketi / Pusher v7 Protocol)
    |--------------------------------------------------------------------------
    | Server WebSocket: Soketi (127.0.0.1:6001) di balik Nginx (/ws/app/<KEY>).
    | Backend Laravel : BROADCAST_DRIVER=pusher → http://127.0.0.1:6001
    | Queue           : QUEUE_CONNECTION=database (tabel jobs)
    */
    'enabled' => (bool) env('REALTIME_ENABLED', false),

    'app_key' => env('PUSHER_APP_KEY', ''),

    // Path reverse proxy Nginx menuju Soketi (wss://<host>/ws/app/<KEY>)
    'ws_path' => env('REALTIME_WS_PATH', '/ws'),

    // Override opsional untuk dev lokal (mis. ws://127.0.0.1:6001)
    'ws_url' => env('REALTIME_WS_URL', null),

    // Metode HTTP yang otomatis memicu sinyal realtime oleh middleware EmitRealtime
    'mutating_methods' => ['POST', 'PUT', 'PATCH', 'DELETE'],

    // Path yang diabaikan oleh middleware EmitRealtime (auth, broadcasting, bacaan saja)
    'ignore_paths' => [
        'broadcasting/auth',
        'api/v1/broadcasting/auth',
        'api/v1/auth/*',
        'login',
        'logout',
        'register',
        'sanctum/*',
        'attendance/token',
        // POST yang hanya membaca data tabel: kalau ikut mengirim sinyal, tabel refresh terus-menerus
        'apimypayroll',
        '*datatables*',
        '',
        'api/payrolls/clear-cache',
        'api/v1/mobile/attendance/token',
        'api/v1/mobile/devices/*',
        'api/v1/mobile/notifications*',
        'api/v1/mobile/profile/password',
        '*/export*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pemetaan Prefix URL → Domain Event & Target Channel
    |--------------------------------------------------------------------------
    | Channel target yang didukung:
    | - 'user'   : private-user.{user_id} (aktor saat ini)
    | - 'atasan' : private-atasan.{atasan_id} (atasan langsung karyawan)
    | - 'admin'  : private-admin.attendance (dashboard HR/Admin)
    | - 'global' : public-haadhir.announcements (pengumuman untuk semua user)
    */
    // Segmen URL pertama => tabel pengajuan, supaya pemilik data ikut menerima sinyal
    'owner_tables' => [
        'manage-pengajuancuti' => 'pengajuan_cutis',
        'approval-cuti' => 'pengajuan_cutis',
        'manage-pengajuansakit' => 'pengajuan_sakits',
        'terima-fisik-sakits' => 'pengajuan_sakits',
        'manage-izinpulcep' => 'izin_pulang_cepats',
        'manage-outsidezones' => 'outside_zones',
        'manage-pengajuanwfh' => 'pengajuan_work_from_homes',
        'manage-plannerwfh' => 'pengajuan_work_from_home_planners',
    ],

    'routes' => [
        // URL web yang sebenarnya (lihat routes/web.php)
        'store-anywhere' => [
            'domain' => 'attendance',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-attendanceadmin*' => [
            'domain' => 'attendance',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-lupacheckout*' => [
            'domain' => 'attendance',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-dailylog*' => [
            'domain' => 'attendance',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-pengajuancuti*' => [
            'domain' => 'leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'approval-cuti*' => [
            'domain' => 'leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'absensicutisetengahhari*' => [
            'domain' => 'leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-saldocuti*' => [
            'domain' => 'leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-balancecuti*' => [
            'domain' => 'leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'balancecuti/*' => [
            'domain' => 'leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-pengajuansakit*' => [
            'domain' => 'sick_leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'terima-fisik-sakits*' => [
            'domain' => 'sick_leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-izinpulcep*' => [
            'domain' => 'early_leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'absenizinpulcep*' => [
            'domain' => 'early_leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-outsidezones*' => [
            'domain' => 'outside_zone',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-pengajuanwfh*' => [
            'domain' => 'wfh',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'manage-plannerwfh*' => [
            'domain' => 'wfh',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'createwfh*' => [
            'domain' => 'wfh',
            'targets' => ['user', 'atasan', 'admin'],
        ],

        // Absensi (web & mobile)
        'api/v1/mobile/attendance*' => [
            'domain' => 'attendance',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'absensi*' => [
            'domain' => 'attendance',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'attendance*' => [
            'domain' => 'attendance',
            'targets' => ['user', 'atasan', 'admin'],
        ],

        // Cuti & Approval Cuti
        'api/v1/mobile/leave*' => [
            'domain' => 'leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'pengajuan-cuti*' => [
            'domain' => 'leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        'dashboard-admin/pengajuan-cuti*' => [
            'domain' => 'leave',
            'targets' => ['user', 'admin'],
        ],
        'dashboard-user/pengajuan-cuti*' => [
            'domain' => 'leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],

        // Sakit
        'api/v1/mobile/sick-leaves*' => [
            'domain' => 'sick_leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        '*pengajuan-sakit*' => [
            'domain' => 'sick_leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],

        // Izin Pulang Cepat (IPC)
        'api/v1/mobile/early-leaves*' => [
            'domain' => 'early_leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        '*izin-pulang-cepat*' => [
            'domain' => 'early_leave',
            'targets' => ['user', 'atasan', 'admin'],
        ],

        // Outside Zone
        'api/v1/mobile/outside-zones*' => [
            'domain' => 'outside_zone',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        '*outside-zone*' => [
            'domain' => 'outside_zone',
            'targets' => ['user', 'atasan', 'admin'],
        ],

        // WFH
        'api/v1/mobile/wfh*' => [
            'domain' => 'wfh',
            'targets' => ['user', 'atasan', 'admin'],
        ],
        '*work-from-home*' => [
            'domain' => 'wfh',
            'targets' => ['user', 'atasan', 'admin'],
        ],

        // Approval Atasan
        'api/v1/mobile/approvals*' => [
            'domain' => 'approval',
            'targets' => ['user', 'admin'],
        ],

        // Pengumuman
        '*announcement*' => [
            'domain' => 'announcement',
            'targets' => ['admin', 'global'],
        ],

        // Sisanya (master data dll). Harus paling bawah: pola pertama yang cocok dipakai.
        '*' => [
            'domain' => 'data',
            'targets' => ['user', 'atasan', 'admin'],
        ],
    ],
];

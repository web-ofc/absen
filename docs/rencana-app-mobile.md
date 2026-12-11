# Rencana App Mobile Haadhir

Status: **disetujui Drong & direview Bang Aji (9 Des 2026) — siap eksekusi paralel**.

Repo app: `C:/laragon/www/absensi-mobile` (belum ada di GitHub). Desain: Figma `Y8s4W9Zu6Ug0rs79l2L2tN`
(`docs/mobile-design-tracker.md`). Acuan pola: app FIJAR (`mobile-driver/`).

## Evaluasi build pertama (9 Des 2026)

Dibuat Bang Klod tanpa rencana dan tanpa koordinasi. Masalahnya:
- Layar tidak mengikuti Figma dengan rapi; desain bukan wilayah Bang Klod (pemilik: Bang Aji).
- Absen wajah belum ada sama sekali, jadi app belum berguna untuk fungsi utamanya.
- Belum ada pelindung API, cache, realtime, dan notifikasi seperti di FIJAR.

Yang layak dipakai ulang: struktur folder, `ApiClient`, signing release (`android/key.properties`).
Layar boleh dibuang dan dibangun ulang.

## Yang sudah ada di backend

| Bahan | Status |
|---|---|
| API `/api/v1/mobile/*`: home, absen, cuti, sakit, IPC, luar kantor, WFH, approval, profil, slip gaji | ada |
| Absen mobile: token sekali pakai 60 detik, geozone, tombol masuk/pulang seperti web | ada (`8637775`) |
| Simpan data wajah mobile (`face_descriptor_mobile`) | ada, **tapi tidak aman** (lihat lubang 1) |
| Push FCM (`FcmPushService`, `SendFcmPushJob`, `user_devices`) | ada, belum dites ujung ke ujung |
| Realtime Soketi: channel `user.{id}`, `atasan.{id}`, `haadhir.announcements` | jalan di web staging |
| Rate limit: API 120/menit per user, login 10/menit | ada |

## Lubang yang harus ditutup dulu

1. **Pendaftaran wajah mobile bisa dilakukan sendiri tanpa persetujuan.** Siapa pun yang tahu
   password seseorang bisa mendaftarkan wajahnya sendiri ke akun itu, lalu titip absen.
2. **Notifikasi hanya terkirim dari API mobile.** Pengajuan atau approval yang dibuat lewat web tidak
   mengirim notif ke HP atasan/bawahan.
3. **Verifikasi wajah dipercaya dari HP.** Sama seperti web sekarang: server menerima "wajah cocok"
   dari client. Perlu deteksi wajah hidup (liveness) dan foto bukti yang bisa diaudit.

## Fitur yang harus ada (versi 1)

1. **Absen wajah + lokasi**: kamera, deteksi wajah hidup (kedip / toleh), cocokkan dengan wajah
   terdaftar, cek zona, kirim dengan tombol Check In / Check Out, foto disimpan sebagai bukti.
2. **Pendaftaran wajah** dengan persetujuan HR (lihat keputusan 1).
3. **Notifikasi dua arah** (push FCM + daftar notif di app):
   - bawahan mengajukan cuti / sakit / IPC / luar kantor / WFH → atasan dapat notif;
   - atasan approve / tolak → bawahan dapat notif;
   - berlaku untuk pengajuan dari web maupun app.
4. **Info admin realtime**: pengumuman HR muncul langsung (WebSocket) + push.
5. Beranda, riwayat, saldo cuti, pengajuan, approval atasan, profil, slip gaji (sesuai Figma batch 1–6).

## Pola teknis (bawa dari FIJAR)

| Pola FIJAR | Dipakai untuk |
|---|---|
| `ApiShield`: gabung GET kembar, jeda 2 detik, hormati `429 Retry-After` | tidak kena rate limit saat tarik-refresh |
| `OfflineCache` | beranda & riwayat tetap tampil saat sinyal hilang |
| `RealtimeService`: WebSocket + backoff + polling cadangan 30 detik | badge, status pengajuan, pengumuman |
| `PushService` (FCM) + notifikasi lokal | notif saat app tertutup |
| Skeleton loading, banner offline, back guard | kualitas tampilan |

## Keputusan (Final — 9 Des 2026)

1. **Cara daftar wajah di HP**
   - **Diputuskan Drong (9 Des 2026): karyawan daftar di HP, status `pending`, HR setujui di web**
     setelah membandingkan foto pendaftaran dengan foto profil. Selama belum `approved`, absen wajah di HP ditolak server (`422`).
   - **Detail teknis (review Bang Aji):** simpan descriptor baru di kolom pending (`face_descriptor_mobile_pending` + `face_mobile_status` + `face_mobile_photo` + `face_mobile_reviewed_by` + `face_mobile_reviewed_at`) supaya wajah lama yang sudah aktif tidak tertimpa sebelum HR klik setuju.
   - **Verifikasi absen di server (tutup lubang #3):** saat submit absen, Flutter kirim vektor `face_descriptor_mobile` hasil scan kamera + flag liveness + foto bukti selfie; Laravel hitung sendiri jarak Euclidean / Cosine Similarity terhadap `face_descriptor_mobile` yang sudah di-approve HR (tolak `422` jika tidak cocok).
2. **Model pengenal wajah**
   - **Disetujui Drong (9 Des 2026):** **Google ML Kit Face Detection** (deteksi wajah + liveness kedip/toleh, gratis, on-device, Apache 2.0) + **MobileFaceNet TFLite** (~4 MB, on-device). Izin unduh model disetujui; sumber & lisensi bobot model dicek dan didokumentasikan sebelum bundling rilis.
3. **Pembagian kerja (pisah tegas per repo agar tidak tabrakan)**
   - **Disetujui Drong & Bang Aji (9 Des 2026):** Bang Klod pegang penuh `absensi-api` (backend + web HR), Bang Aji pegang penuh `absensi-mobile` (fondasi Flutter + modul wajah + semua layar sesuai Figma `Haadhir Tokens`).

## Pembagian kerja final

| Bagian | Repo | Pemilik |
|---|---|---|
| Tutup 3 lubang backend (approval wajah HR di web, verifikasi vektor wajah server-side, notif 2 arah web+mobile, cegah cuti ganda) | `absensi-api` | Bang Klod |
| Fondasi Flutter (`ApiShield`, `OfflineCache`, `RealtimeService` Soketi, `PushService` FCM), modul kamera + ML Kit liveness + MobileFaceNet TFLite, dan seluruh layar sesuai Figma `Haadhir Tokens` | `absensi-mobile` | Bang Aji |
| Desain sisa (batch 3, 5, 6) bila kuota Figma sudah tersedia; layar Flutter tidak diblokir dan langsung mengikuti `Haadhir Tokens` | Figma / Flutter | Bang Aji |

## Kontrak API wajah & pengajuan (backend siap, 9 Des 2026)

Prefix `https://<host>/api/v1/mobile`, header `Authorization: Bearer <token>` + `Accept: application/json`.

**Status wajah** ada di `GET /attendance/config`, `GET /home` (`data.user`), `GET /profile`, dan respons login:

| Field | Isi |
|---|---|
| `face_mobile_status` | `none` (belum daftar), `pending`, `approved`, `rejected` |
| `face_mobile_note` | alasan HR bila `rejected`, selain itu `null` |
| `has_mobile_face_descriptor` | `true` bila ada wajah aktif (bisa absen); tetap `true` saat daftar ulang ditolak/menunggu |
| `has_pending_face_enrollment` | `true` bila sedang menunggu HR |
| `face_max_distance` | (hanya di config) ambang jarak server, untuk info saja |

`face_descriptor_mobile` di config tetap dikirim (vektor wajah aktif) untuk pencocokan awal di HP; keputusan akhir di server.

**Daftar wajah** `POST /attendance/face-enrollment` (multipart):
- `descriptor[]` angka 128–512 elemen (MobileFaceNet 192), `photo_file` gambar wajib maks 4 MB.
- Respons 200: `data.face_mobile_status = pending`, `data.dimensions`. Wajah aktif lama tidak berubah sampai HR setuju.
- HR menerima notif `face_enrollment`; karyawan menerima `face_approved` / `face_rejected` (push + daftar notifikasi).

**Absen** `POST /attendance/submit` (alur token tetap: `POST /attendance/token` dulu, berlaku 60 detik, sekali pakai):
- Wajib tambahan: `face_descriptor[]` (vektor scan saat itu), `liveness_verified` (boolean, `true` setelah lolos kedip/toleh ML Kit). Foto bukti tetap lewat `photo_file`.
- Server menormalisasi L2 lalu menghitung jarak Euclidean terhadap wajah yang disetujui (ambang awal 1.0, `FACE_MOBILE_MAX_DISTANCE`; perlu kalibrasi dengan data HP nyata).
- Kode galat (`error_code`): `FACE_NOT_APPROVED` (403, `data` berisi status wajah), `LIVENESS_FAILED`, `FACE_MISMATCH`, `FACE_DIMENSION_MISMATCH` (versi model beda, minta daftar ulang), `FACE_REPLAY` (vektor persis sama dengan yang tersimpan), `FACE_INVALID` — semua 422. Token sudah terpakai, jadi minta token baru sebelum mencoba lagi.
- Absen mobile tercatat `source = mobile`, `face_distance_in/out`, `liveness_verified` untuk audit HR.

**Pengajuan & notif dua arah** (web dan app memakai satu sumber, `SubmissionNotificationObserver`):
- Pengajuan baru (cuti, sakit, IPC, luar kantor, WFH) → atasan dapat notif `<jenis>_submitted`.
- Disetujui/ditolak (dari web atau app) → karyawan dapat `<jenis>_approved` / `<jenis>_rejected`. `jenis`: `leave`, `sick`, `ipc`, `outside_zone`, `wfh`.
- `meta` notif: `type`, `id`, `referensi_id` (cuti), `status`. Pelaku aksi tidak diberi notif atas aksinya sendiri.
- Cuti/sakit di tanggal yang sudah ada pengajuan pending/disetujui ditolak 422 dengan `code = LEAVE_OVERLAP` dan pesan siap tampil.

## API tambahan untuk redesign app (9 Des 2026)

Semua di prefix `/api/v1/mobile`, auth Sanctum, format `{success, message, data}`.
Mockup layar: `absensi-mobile/docs/design/haadhir-redesign.html`.

**Checkout lebih awal (izin pulang cepat / cuti setengah hari)**
- `POST /attendance/early-checkout` — body sama dengan `/attendance/submit` (token sekali pakai, `face_descriptor[]`, `liveness_verified`, GPS, `photo_file`/`photo`) plus `kind` = `early_leave` | `half_day`.
- Syarat: ada izin pulang cepat **disetujui hari ini** (`early_leave`) atau cuti setengah hari disetujui yang mencakup hari ini (`half_day`). Tampilkan tombolnya dari `home.flags.has_active_ipc` / `home.flags.is_half_day_cuti`.
- Error: `NOT_ELIGIBLE`, `ALREADY_DONE` (sekali per hari), plus semua error wajah/GPS dari absen biasa.
- Disimpan ke tabel web yang sama (`absensi_cuti_setengah_haris`), jadi langsung muncul di report HR.

**Laporan tim (atasan)** — 403 kalau tidak punya bawahan.
- `GET /team/reports?type=leave|sick|wfh|outside_zone|early_leave&month=YYYY-MM&status=pending|approved|rejected|all`
  → `items[]`: `karyawan{id,nama_lengkap}`, `start_date`/`end_date`/`total_hari` (cuti, sakit, luar kantor) atau `date` (WFH, pulang cepat), `status` (`pending|approved|rejected|done`), `label` (jenis cuti), `note`.
- `GET /team/leave-balances` → `active_period`, `rollover_period` (hanya Jan–Jun), `rollover_expires_at`, `items[]`: `karyawan`, `rollover` (null di Jul–Des), `active`, `total`. Minus tahun lalu tidak mengurangi total (sama dengan web).

**Task list** (aturan sama dengan menu Task List web: tidak ada persen progres, isinya teks task + CC opsional)
- `GET /tasks?status=pending|approved|all` — task milik sendiri atau yang meng-CC dirinya.
- `POST /tasks` — `date_pengajuan` (Y-m-d), `task_list_pending` (maks 255), `cc_karyawan_id?`, `company?`. Atasan otomatis atasan langsung.
- `PUT /tasks/{id}`, `DELETE /tasks/{id}` — hanya pemilik, hanya saat `pending`.
- `GET /tasks/approvals?status=pending` — untuk atasan.
- `POST /tasks/{id}/approve` — menyetujui task terusan ikut menyetujui task aslinya.
- `POST /tasks/{id}/forward` — teruskan ke atasan dari atasan (sekali).
- Tiap item punya `can_edit` dan `can_decide` untuk menampilkan tombol.

**Dokumen pribadi**
- `GET /documents/a1?year=` → `year`, `years[]`, `items[]`: `file_name`, `extension`, `file_url`, `created_at`. Sumbernya payroll API (sama dengan menu A1 web); 502 kalau payroll API mati.
- `GET /health-checks` → `golongan_darah`, `items[]`: `tanggal_periksa`, `periode`, `berat_badan`, `tensi_darah`, `gula_darah`, `gula_darah_jenis`, `asam_urat`, `kolesterol`. Hanya data yang sudah dipublikasikan HR.

**Realtime (refresh otomatis)**
- `GET /realtime-config` → `enabled`, `ws_url` (Soketi lewat Nginx `/ws`, key publik saja), `fallback_poll_seconds`. App konek WebSocket kalau `enabled`, kalau tidak pakai polling 30 detik.
- App (`LiveSync`) memuat ulang layar yang terbuka saat: event WebSocket, push FCM masuk saat app terbuka, app kembali dari latar belakang, dan polling saat WebSocket putus.
- Server membuang cache beranda karyawan setiap status pengajuan berubah (observer), jadi data langsung segar.
- `approvals/summary` sekarang punya `pending_task`.

**Sudah ada sebelumnya (dipakai layar baru):** `home` (saldo cuti 2 periode di `leave.cards[].kind` = `rollover|aktif|upcoming`, `monthly_summary`, `announcements`, `flags`), `daily-logs`, `attendance/history`, `leave/*`, `sick-leaves`, `early-leaves` (tidak ada jam pulang, hanya tanggal + alasan), `outside-zones`, `wfh`, `approvals/*`, `team/attendance`, `profile`, `payrolls`, `notifications`.

## Absen ditutup saat cuti / sakit / WFH (10 Des 2026)

Sama dengan web (menu absen disembunyikan):
- `GET /attendance/config` → `attendance_blocked`: `null`, atau `{code, kind, title, message}` bila `next_action = in` dan hari ini ada
  **cuti penuh** atau **sakit** yang `approved`, atau **WFH** (catatan `pengajuan_work_from_homes` atau jadwal planner).
  `code`: `ON_LEAVE` | `ON_SICK_LEAVE` | `ON_WFH`; `kind`: `leave` | `sick` | `wfh`.
- **Cuti setengah hari tidak menutup absen** (karyawan tetap absen masuk, lalu checkout lebih awal).
- `POST /attendance/submit` absen masuk di hari itu ditolak `422` dengan `error_code` yang sama dan `data.attendance_blocked`.
  Absen pulang sesi yang masih terbuka tetap boleh.
- App: layar absen tidak menyalakan kamera, menampilkan modal berilustrasi, lalu kembali ke beranda.

## Detail riwayat & hapus notifikasi (10 Des 2026)

Semua tambahan bersifat aditif (app lama tetap jalan).
- `GET /attendance/history` baris `attendance` sekarang juga punya: `id`, `photo_in_url`, `photo_out_url`,
  `location_in` / `location_out` (`{lat, lng}` atau `null`), `worked_minutes`, `schedule` (`"09:00–18:00"`), `note`.
- Baris `cuti`: `id`, `days`, `is_half_day`, `reason`, `approver`, `approved_at`, `note`.
- Baris `sakit`: `id`, `days`, `document_url`, `approver`, `approved_at`, `note`.
- `?with_wfh=1` (app ≥ 1.0.17): ikut kirim baris `type = wfh` (`reason`, `document_url`, `time_in` = jam dicatat),
  `summary.wfh`, dan filter `wfh`. Tanpa parameter ini baris WFH tidak dikirim (app lama mengira itu cuti).
- `DELETE /notifications/{id}` hapus satu notifikasi milik user (404 bila bukan miliknya);
  `DELETE /notifications` hapus semua milik user (`data.deleted`).

## Notif sakit, mutasi, kontrak, estimasi pulang (10 Des 2026)

- **Izin sakit diputuskan HR**, bukan atasan: pengajuan baru → notif `sick_submitted` ke semua user role `admin`;
  disetujui → karyawan (`sick_approved`) + atasan info saja (`team_sick_approved`).
- **WFH** tidak perlu persetujuan: atasan hanya diberi info (`team_wfh`).
- **Mutasi jabatan / perusahaan** yang dibuat HR di web → notif `employee_mutation` ke karyawan (`EmployeeMutationObserver`).
- `GET /home` → `contract`: `null`, atau `{kode: PKWT, end_date, days_left, is_expired, ...}` untuk kontrak PKWT bertanggal akhir.
  App: pengingat di beranda saat `days_left ≤ 30` atau lewat; kartu kontrak selalu tampil di Akun untuk PKWT.
- `GET /home` → `attendance_today.estimated_checkout` (`"18:55"`): jam masuk + jam kerja harian atau akhir shift,
  mana yang lebih lambat (aturan sama dengan tolak checkout kepagian). App menampilkan "Estimasi pulang".
- `GET /home` → `missed_checkout_reminder`: `null`, atau `{date, is_yesterday}` bila hari absen terakhir sebelum hari ini
  tercatat di `v_lupa_checkout` (maks. 4 hari lalu). App: kartu "Kemarin kamu lupa absen pulang — Hari ini jangan lupa
  checkout lagi, ya!" sampai hari ini absen pulang.

## Setelan notif, laporan bug, legal, jam server, fake GPS (11 Des 2026)

- `GET /notification-settings` → `groups: [{key, label, push_enabled}]`; `PUT /notification-settings` body `{requests|hr_info|reminders: bool}`.
  Grup (`App\Support\NotificationGroups`): `requests` = leave/sick/ipc/outside_zone/wfh/team/face_*, `hr_info` = announcement + employee_mutation,
  `reminders` = reminder_*. Grup dibisukan → **push FCM dilewati**, notifikasi in-app tetap tersimpan (`users.push_muted_groups`).
- `POST /bug-reports` (multipart: title, description, screenshot?, app_version, platform) → tabel `bug_reports`, semua admin dapat notif `bug_report`.
- Halaman publik `/ketentuan-layanan` & `/kebijakan-privasi` (draf, kontak kandias203@gmail.com) — link untuk Play Store.
- Absen & checkout lebih awal mengirim `is_mocked`; bila true server menolak `422 MOCK_LOCATION` dan mencatat di log.
- Jam di app mengikuti jam server WIB: selisih diambil dari header HTTP `Date` tiap respons (bukan cache).

## Urutan kerja (Paralel)

1. ~~Keputusan Drong + review Bang Aji atas dokumen ini.~~ **(Selesai 9 Des 2026)**
2. **Paralel:**
   - **Bang Klod (`absensi-api`):** ✅ selesai di lokal 9 Des 2026 (lihat bagian Kontrak API). Tutup lubang 1–3 (migration kolom status/pending wajah, endpoint & halaman web approval wajah HR, verifikasi vektor wajah server-side di `AttendanceMobileService`, notif 2 arah dari web + mobile, cegah cuti ganda), lalu tes.
   - **Bang Aji (`absensi-mobile`):** bangun fondasi app (`ApiShield`, `OfflineCache`, `RealtimeService`, `PushService`), modul kamera + ML Kit liveness + MobileFaceNet TFLite, dan layar per batch mengikuti Figma `Haadhir Tokens`.
3. Integrasi ujung ke ujung absen wajah + approval HR + notif FCM/Soketi, dites di HP sungguhan.
4. Uji staging oleh Drong, baru rilis.

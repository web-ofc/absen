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

## Urutan kerja (Paralel)

1. ~~Keputusan Drong + review Bang Aji atas dokumen ini.~~ **(Selesai 9 Des 2026)**
2. **Paralel:**
   - **Bang Klod (`absensi-api`):** tutup lubang 1–3 (migration kolom status/pending wajah, endpoint & halaman web approval wajah HR, verifikasi vektor wajah server-side di `AttendanceMobileService`, notif 2 arah dari web + mobile, cegah cuti ganda), lalu tes.
   - **Bang Aji (`absensi-mobile`):** bangun fondasi app (`ApiShield`, `OfflineCache`, `RealtimeService`, `PushService`), modul kamera + ML Kit liveness + MobileFaceNet TFLite, dan layar per batch mengikuti Figma `Haadhir Tokens`.
3. Integrasi ujung ke ujung absen wajah + approval HR + notif FCM/Soketi, dites di HP sungguhan.
4. Uji staging oleh Drong, baru rilis.

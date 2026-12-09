# Rencana App Mobile Haadhir

Status: **draft; keputusan 1 sudah, keputusan 2–3 dan review Bang Aji menunggu**. Belum ada fase yang boleh dikerjakan
sebelum bagian "Keputusan" terisi.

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

## Keputusan yang dibutuhkan dari Drong

1. **Cara daftar wajah di HP**
   - **Diputuskan Drong (9 Des 2026): karyawan daftar di HP, status "menunggu", HR setujui di web**
     setelah membandingkan dengan foto profil. Selama belum disetujui, absen wajah di HP ditolak server.
2. **Model pengenal wajah**: Google ML Kit (deteksi + liveness, gratis, di HP) dan MobileFaceNet
   (TFLite, lisensi perlu dicek sebelum dipakai). Butuh izin untuk mengunduh modelnya.
3. **Pembagian kerja**: usulan di bawah.

## Usulan pembagian kerja

| Bagian | Pemilik |
|---|---|
| Desain sisa (batch 3, 5, 6) + review layar app terhadap Figma | Bang Aji |
| Layar Flutter mengikuti Figma | Bang Aji (mobile engineering) |
| Backend: tutup 3 lubang, notif dari web, endpoint persetujuan wajah | Bang Klod |
| Fondasi app: ApiShield, cache, realtime, push, modul absen wajah | Bang Klod, dikoordinasikan dengan Bang Aji |

## Urutan kerja

1. Keputusan Drong + review Bang Aji atas dokumen ini.
2. Backend: tutup lubang 1–3, notif dari web, tes.
3. Fondasi app (tanpa layar baru): ApiShield, cache, realtime, push.
4. Absen wajah ujung ke ujung, dites di HP sungguhan.
5. Layar per batch mengikuti Figma, direview Bang Aji per batch.
6. Uji staging oleh Drong, baru rilis.

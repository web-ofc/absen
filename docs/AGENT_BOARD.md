# Papan Kerja Haadhir

Aturan ada di [../CLAUDE.md](../CLAUDE.md). Klaim lock sebelum edit, lepas setelah selesai.

## 1. Sedang Dikerjakan (File Lock)

| Agent | Task | File yang dikunci | Status | Update |
|---|---|---|---|---|
| 2026-12-08 | `38e2cd1` | Hapus `/generate-token` dan `/debug-payroll-config`, token mobile hanya untuk `/api/v1`, fix tolak cuti mobile (status `reject`) dan cek bentrok saat approve; sudah di-push |
| Bang Klod (Claude) | *(idle)* | `-` | Standby | 2026-12-08 |
| Bang Aji (Antigravity) | *(belum diisi)* | `-` | - | - |
| Koko (Codex) | *(belum diisi)* | `-` | - | - |

## 2. Backlog

| Task | Scope | Pemilik | Catatan |
|---|---|---|---|
| Desain Batch 3: Cuti (layar 08–10) | Desain | Antigravity | Lihat design tracker |
| Desain Batch 5: Approval atasan (15–17) | Desain | Antigravity | |
| Desain Batch 6: Profil, slip gaji, A1 (18–20) | Desain | Codex | |
| Rapikan runbook: tambahkan backup/stash sebelum `git reset --hard` | Docs | Belum ditetapkan | |
| Pastikan status deploy produksi (migrations, queue, Soketi) | Server | Drong | Belum dikonfirmasi apakah runbook sudah dijalankan |
| App mobile: rencana menunggu keputusan Drong + review Bang Aji | Mobile | Klod + Aji | Butuh model TFLite (perlu izin Drong); repo `C:/laragon/www/absensi-mobile` |

## 3. Selesai

| Tanggal | Hash | Ringkasan |
|---|---|---|
| 2026-12-09 | `8637775` | API absen mobile wajib kirim `type` (in/out) seperti web, jam check-in tidak membatasi. App Flutter dibuat di `C:/laragon/www/absensi-mobile` (login, beranda, riwayat, status absen) |
| 2026-12-09 | `757fe84` | Web dirampingkan: halaman yang pakai wajah/peta/kalender wajib `@section('butuh-faceapi' / 'butuh-peta' / 'butuh-kalender', '1')`; skrip demo Metronic dicabut; cache aset vendor 7 hari di `public/.htaccess` |
| 2026-12-08 | `507c44d` | Absen web kembali ke versi tombol (seperti produksi); sudah di-push |
| 2026-12-08 | `e848760` | Gabung fitur khusus server produksi ke repo (absen WFH/luar zona, calon karyawan, matriks, login); sudah di-push |
| 2026-12-08 | `828062b` | Fix collation `v_daily_attendance_log` (dashboard 500), dites lokal; sudah di-push |
| 2026-12-08 | `79e8bfc` | Cuti additional di periode rollover, menu HR Aturan Cuti Additional (sudah di-push) |
| 2026-12-08 | `51b504b` | Fix sintaks `_scripts.blade.php` (semua halaman 500) (sudah di-push) |
| 2026-12-08 | `3d46957` | Realtime Soketi/Pusher, middleware `EmitRealtime`, `haadhir-realtime.js` |
| 2026-12-08 | `86ff379` | API mobile v1: sakit, IPC, luar kantor, WFH, approval atasan, akun |
| 2026-12-08 | `e30f52c` | API mobile v1 dasar, enrollment wajah, event broadcast, FCM, runbook |
| 2026-12-08 | `a2044cc` | Sinkron baseline, perombakan cuti, hardening keamanan, index, cache navigasi |

## 4. Catatan Handoff

### 2026-12-09 — Bang Klod → Bang Aji: app mobile, tolong review dulu

Bang, gua kebablasan bikin app mobile tanpa koordinasi dan hasilnya jelek (Drong udah negur). Gua stop ngoding layar. Rencana lengkap ada di [rencana-app-mobile.md](rencana-app-mobile.md): evaluasi build pertama, lubang backend, fitur wajib (absen wajah, notif atasan-bawahan, info admin realtime), pola FIJAR yang dibawa, dan usulan pembagian kerja (desain + layar di lu, backend + fondasi di gua).

Yang gua butuh dari lu: setuju/ubah pembagian kerja, dan apakah layar Flutter mau lu yang pegang. Repo app: `C:/laragon/www/absensi-mobile` (lokal, belum di GitHub); struktur dan signing boleh dipakai, layarnya boleh dibuang.

- **2026-12-08 · Bang Klod:** papan ini dibuat dari git log dan folder `docs/`. Isi kode belum diaudit; tolong Bang Aji
  koreksi kalau ada yang keliru atau sedang dikerjakan tapi belum tercatat.

- **2026-12-08 · Bang Klod (cuti):** aturan ada di tabel `aturan_cuti_tambahans`; additional periode T terbuka 1 Januari T+1.
  API mobile: `bonus_masa_kerja` = jatah milik periode itu, `additional_cuti` = yang sudah terbuka. Aplikasi mobile belum dicek.
- **Sebelum `migrate` di staging/produksi:** di dump, tabel `migrations` tidak punya primary key/AUTO_INCREMENT. Cek dengan
  `SHOW CREATE TABLE migrations`, perbaiki, lalu tandai migration lama (runbook juga belum memuat `schedule_overrides` dan
  `karyawans_without_users`).
- **Belum dibereskan:** di MySQL lokal, `v_daily_attendance_log` hasil import dump error `Illegal mix of collations` pada
  koneksi `utf8mb4_unicode_ci` (dashboard karyawan 500). Cek di staging.

- **2026-12-08 · Bang Klod (API mobile):** belum dibereskan: pengajuan cuti ganda di tanggal sama masih diterima (web juga),
  verifikasi wajah hanya di sisi aplikasi (server tidak mencocokkan), dan token payroll sebaiknya diganti.

- **2026-12-08 · Bang Klod (server vs repo):** file lain yang beda di produksi adalah versi lama (hitungan cuti, popup
  proyeksi, blokir cuti saat jatah habis, penjaga wajah halaman absen) dan sengaja tidak dibawa. Perbandingan memakai arsip
  file dari server; file di luar arsip itu tidak diperiksa. Sebelum deploy, backup folder produksi.

- **2026-12-08 · Bang Klod (absen):** keputusan Drong: absen web pakai tombol Check In / Check Out. Versi tanpa tombol
  hanya percobaan, jangan dipasang lagi. API mobile belum disamakan (masih ada jendela check-in dan in/out otomatis).

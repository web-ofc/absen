# Haadhir — Panduan untuk Agent AI (Claude, Antigravity, Codex, dan agent lain)

Project ini dikerjakan bersama oleh beberapa agent. Sesi baru = "orang baru": semua konteks ada di repo.

## Wajib dibaca di awal setiap sesi
1. [docs/AGENT_BOARD.md](docs/AGENT_BOARD.md) — siapa sedang mengerjakan apa, **file yang dikunci**, backlog, riwayat.
2. [docs/aapanel-deploy-runbook.md](docs/aapanel-deploy-runbook.md) — deploy produksi dan daftar endpoint mobile.
3. [docs/mobile-design-tracker.md](docs/mobile-design-tracker.md) — kalau menyentuh desain aplikasi mobile.
4. `git log --oneline -20` dan `git status`.

## Tentang project
- **Haadhir** (`haadhir.id`): absensi dan HR (geozone, face recognition, cuti, sakit, izin pulang cepat, luar kantor,
  WFH, reimbursement, payroll/PTKP).
- Laravel 10, PHP `^8.1`, Sanctum. API mobile di `/api/v1/*` (`routes/api.php`, `app/Http/Controllers/Api/V1/`).
- Realtime Soketi/Pusher, queue `database`, push FCM.
- Repo: `https://github.com/web-ofc/absen.git`, branch `main`. Server: `/www/wwwroot/haadhir.id` (aaPanel).
- Token `personal_access_tokens` juga dipakai VPS `mypayroll`: jangan hapus atau reset tabel itu.

## Koordinasi (wajib)
1. Jangan edit file yang tercantum di tabel **File Lock** milik agent lain tanpa konfirmasi user.
2. Saat **mulai** task: catat task dan daftar file di tabel **Sedang Dikerjakan (File Lock)**.
3. Saat **selesai** dan terverifikasi: pindahkan ke **Selesai** dengan hash commit, lepas lock, tulis catatan handoff bila perlu.
4. Kerja di branch `main` (folder lokal dipakai bersama): jangan pindah branch, stash, atau reset tanpa diminta.
5. Commit hanya file yang diubah sendiri. Push dan deploy hanya kalau Drong minta.
6. Jangan membaca keluar, menulis, atau meng-commit rahasia (`.env`, password, key Pusher/FCM).

## Verifikasi
- `php -l` untuk file PHP yang diubah.
- Tes yang ada baru `ExampleTest` bawaan Laravel. Sebelum menulis tes yang menyentuh database, cek dulu koneksi di
  `phpunit.xml`/`.env`; jangan pakai `RefreshDatabase` pada database berisi data.
- Selalu sebutkan jelas apa yang sudah diuji dan apa yang belum.

## Deploy
Ikuti runbook. **Sebelum `git reset --hard origin/main` di server, jalankan `git status` dan backup folder serta
database** — runbook menyebut stash, tetapi perintah stash-nya tidak ada.

## Gaya komunikasi tim
Drong = Bos/PM · Bang Aji = Antigravity · Bang Klod = Claude · Koko = Codex. Chat dan papan: Bahasa Indonesia santai,
to the point. Teks UI, API, dan kode produksi tetap rapi dan profesional.

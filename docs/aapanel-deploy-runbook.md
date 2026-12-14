# Runbook Deploy & Sinkronisasi aaPanel (`haadhir.id` — `krono-srv1`)

Panduan aman menaikkan kode terbaru ke produksi `haadhir.id`, yang selama ini di-deploy lewat upload file manual
dan database-nya masih versi lama. Urutannya: **gladi di salinan DB → siapkan server → eksekusi malam hari →
aktifkan cron & queue → build app ke URL produksi**.

> [!WARNING]
> Jangan langsung `git pull` + `migrate` di produksi. Ada ±40 migrasi baru, sebagian **mengubah data** (bukan cuma
> menambah tabel): bikin ulang view `saldo_cutis_view`, hapus view-view lama (`testing`, `saldo_cutis_view_*`),
> isi `start_date_cuti`, reset status wajah mobile. Semua harus lolos gladi dulu.

Perintah di bawah memakai PHP 8.3 aaPanel: `PHP=/www/server/php/83/bin/php`.
Semua `artisan` yang dijalankan sebagai root wajib ditutup `chown -R www:www storage bootstrap/cache`,
kalau tidak scheduler/queue (user `www`) gagal menulis log & cache.

---

## 0. Gladi Resik di Salinan DB Produksi (WAJIB sebelum hari H)

### 0A. Dump DB produksi (di server prod)
```bash
mkdir -p /root/backup-haadhir
mysqldump --single-transaction --routines --triggers -u <user_db> -p <nama_db> \
  | gzip > /root/backup-haadhir/prod-$(date +%Y%m%d-%H%M).sql.gz
```

### 0B. Siapkan lingkungan gladi (di server staging `absen.finis.id`)
1. aaPanel → Databases → buat DB baru `haadhir_gladi`, lalu import dump 0A ke situ.
2. Salin folder staging ke folder terpisah (staging yang dipakai tester jangan diganggu):
   ```bash
   cp -a /www/wwwroot/absen.finis.id /root/gladi-haadhir && cd /root/gladi-haadhir
   ```
3. Edit `/root/gladi-haadhir/.env`: `DB_DATABASE=haadhir_gladi` (user/password DB sesuaikan), `QUEUE_CONNECTION=sync`,
   `FCM_ENABLED=false` supaya gladi tidak mengirim push ke HP karyawan.
4. Lihat status migrasi:
   ```bash
   PHP=/www/server/php/83/bin/php
   $PHP artisan config:clear && $PHP artisan migrate:status
   ```

### 0C. Perbaiki kunci tabel + tandai migrasi lama — `docs/sql/prod-prep-keys.sql`
**Hasil gladi lokal 14-12-2026 (dump prod `db_absen_testing`, 129 user, 28.807 absensi):**
- 4 tabel prod **tidak punya PRIMARY KEY / AUTO_INCREMENT**: `migrations`, `failed_jobs`, `hak_karyawans`,
  `password_reset_tokens`. Akibatnya `migrate` langsung gagal: `Field 'id' doesn't have a default value`.
- 13 migrasi `create_*` belum tercatat padahal tabelnya sudah ada (12 daftar lama + `schedule_overrides`).
  `karyawans_without_users` tidak perlu ditandai (migrasinya `CREATE OR REPLACE VIEW`).

Keduanya diperbaiki satu file SQL (jalankan **sekali**, sebelum `migrate`):
```bash
mysql -u <user_db> -p <nama_db> < docs/sql/prod-prep-keys.sql
$PHP artisan migrate:status    # yang Pending tinggal 14: karyawans_without_users + 13 migrasi 2026_12_*
```

Import dump ke DB gladi wajib **tanpa DEFINER** (user `db_absen_testing@localhost` tidak ada di server lain):
```bash
gunzip -c prod-XXXX.sql.gz | sed -E 's/ DEFINER=`[^`]+`@`[^`]+`//g' | mysql -u <user_gladi> -p haadhir_gladi
```
Di server prod sendiri tidak perlu (DB-nya tidak di-import ulang).

### 0D. Jalankan migrasi di gladi & cek hasil
```bash
$PHP artisan migrate --pretend      # lihat SQL yang akan jalan, cari yang mencurigakan
$PHP artisan migrate --force
$PHP artisan cuti:sync-periode
$PHP artisan attendance:remind && $PHP artisan prayer:remind
```
Cek manual di DB gladi: `SELECT * FROM saldo_cutis_view LIMIT 20;` (saldo masuk akal?), jumlah karyawan aktif,
absensi bulan berjalan.

Hasil gladi lokal 14-12-2026 setelah prep SQL: 14 migrasi **lolos semua**; tidak ada tabel/kolom yang hilang
dibanding skema kode (prod malah punya kolom `created_by_id`/`updated_by_id` ekstra yang memang dipakai model,
dan 4 view `v_history_*`, `v_karyawan_jabatan_and_perusahaan_new`, `v_proyeksi_potong_cuti` yang dipakai kode
tapi tidak ada migrasinya — jangan dihapus). 9 view bisa di-query. Smoke test 498 route GET (admin & user, web +
API mobile, DataTables via AJAX): 471 aman; sisanya bukan masalah DB (route `/create` yang memang tidak punya
method, dan payroll/reimbursement yang memanggil server mypayroll). `cuti:sync-periode` membuat periode 2027 - 2028
(perilaku normal: periode tahun depan dibuat lebih awal). Kalau ada error → perbaiki di kode, push, gladi ulang dari 0A sampai bersih.
Selesai gladi: hapus `/root/gladi-haadhir` dan DB `haadhir_gladi`.

---

## 1. Persiapan Server Produksi (sebelum hari H, tidak mengganggu user)

1. **PHP 8.3** untuk site `haadhir.id` (samakan dengan staging) + ekstensi yang sama dengan staging.
   PHP Configuration: `memory_limit = 512M`.
2. **Supervisor Manager** dari App Store aaPanel (untuk queue worker). Redis opsional.
3. **Cek perubahan yang hanya ada di server.** Produksi dulu di-deploy dengan upload manual, bisa jadi ada
   hotfix yang tidak pernah masuk repo. Sebelum `reset --hard`, bandingkan:
   ```bash
   cd /www/wwwroot/haadhir.id
   git config --global --add safe.directory /www/wwwroot/haadhir.id
   # kalau belum repo git: git init && git remote add origin https://github.com/web-ofc/absen.git
   git fetch origin main
   git diff --stat origin/main      # file yang beda dengan repo; pindahkan yang penting ke repo dulu
   ```
4. **`.env` produksi** (`/www/wwwroot/haadhir.id/.env`) — tambahkan, jangan hapus yang ada:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   QUEUE_CONNECTION=database
   FCM_ENABLED=true
   FCM_CREDENTIALS_PATH=storage/app/firebase-service-account.json
   ```
   Upload service account Firebase (lihat §4b). Realtime/Soketi (§4) opsional: tanpa itu app memakai polling 30 detik.
5. Siapkan (belum dinyalakan) daemon queue & cron dari §2 langkah 8.

---

## 2. Hari H — Eksekusi (malam, di luar jam absen, ±30 menit)

```bash
cd /www/wwwroot/haadhir.id
PHP=/www/server/php/83/bin/php

# 1. Maintenance mode
$PHP artisan down

# 2. Backup terbaru (folder + DB)
cp -a /www/wwwroot/haadhir.id /root/backup-haadhir/haadhir-$(date +%Y%m%d-%H%M)
mysqldump --single-transaction --routines --triggers -u <user_db> -p <nama_db> \
  | gzip > /root/backup-haadhir/prod-hariH-$(date +%Y%m%d-%H%M).sql.gz

# 3. Kode terbaru (.env dan storage/ diabaikan git, tidak tertimpa)
git fetch origin main && git reset --hard origin/main
COMPOSER_ALLOW_SUPERUSER=1 $PHP /usr/bin/composer install --no-dev --optimize-autoloader --no-interaction

# 4. Prep kunci tabel + tandai migrasi lama (SEKALI saja, lihat 0C), lalu migrasi
mysql -u <user_db> -p <nama_db> < docs/sql/prod-prep-keys.sql
$PHP artisan migrate:status
$PHP artisan migrate --force
$PHP artisan cuti:sync-periode

# 5. Link storage (foto profil) + cache
$PHP artisan storage:link
$PHP artisan optimize:clear
$PHP artisan config:cache && $PHP artisan route:cache && $PHP artisan view:cache
chown -R www:www storage bootstrap/cache

# 6. Buka lagi
$PHP artisan up
git log --oneline -1
```

7. **Smoke test:** login admin web, absen web, halaman saldo cuti, laporan absensi, login dari app versi produksi.
8. **Nyalakan queue & cron** (setelah migrasi, karena tabel `jobs` baru ada sesudahnya):
   - aaPanel → Supervisor Manager → Add Daemon: Name `haadhir-queue`, User `www`, Run Dir `/www/wwwroot/haadhir.id`,
     Command `/www/server/php/83/bin/php artisan queue:work database --sleep=2 --tries=3 --max-time=3600`.
   - aaPanel → Cron → Shell Script, **tiap 1 menit**, wajib sebagai `www`:
     ```bash
     cd /www/wwwroot/haadhir.id && sudo -u www /www/server/php/83/bin/php artisan schedule:run >> /dev/null 2>&1
     ```
     Scheduler menjalankan `cuti:sync-periode` (00:05), `prayer:remind` & `attendance:remind` (tiap menit).
   - Cek beberapa menit kemudian: `tail -n 50 storage/logs/laravel.log` bersih, dan pengingat absen masuk ke HP uji.

### Rollback (kalau langkah 3–7 gagal)
```bash
$PHP artisan down
rsync -a --delete /root/backup-haadhir/haadhir-<waktu>/ /www/wwwroot/haadhir.id/
gunzip < /root/backup-haadhir/prod-hariH-<waktu>.sql.gz | mysql -u <user_db> -p <nama_db>
chown -R www:www /www/wwwroot/haadhir.id/storage /www/wwwroot/haadhir.id/bootstrap/cache
$PHP artisan up
```

---

## 3. Aplikasi Mobile ke Produksi

- Default app mengarah ke staging (`absen.finis.id`). Build untuk produksi / Play Store:
  ```bash
  flutter build appbundle --release --dart-define=API_BASE_URL=https://haadhir.id/api/v1
  ```
  (tambah `--dart-define=WS_URL=...` kalau Soketi di §4 sudah aktif).
- DB staging terpisah dari produksi: **data wajah mobile & pengajuan yang dibuat di staging tidak ikut pindah**.
  Karyawan perlu daftar wajah ulang di app produksi lalu di-approve admin — umumkan dari awal.

---

## 4. Aktifkan Queue Worker (`database`) + Soketi WebSocket (Podman + systemd + Nginx)

### 4A. Install & Jalankan Soketi via Podman + systemd (`127.0.0.1:6001`)
```bash
apt-get update && apt-get install -y podman
podman pull quay.io/soketi/soketi:1.6-16-debian

# Buat credential acak (simpan untuk .env Laravel juga!)
SOKETI_KEY=$(openssl rand -hex 12)
SOKETI_SECRET=$(openssl rand -hex 20)
echo "PUSHER_APP_KEY=$SOKETI_KEY"
echo "PUSHER_APP_SECRET=$SOKETI_SECRET"

cat <<EOF > /etc/systemd/system/haadhir-soketi.service
[Unit]
Description=Haadhir Soketi WebSocket Server
After=network-online.target
Wants=network-online.target

[Service]
Restart=always
RestartSec=3
ExecStartPre=-/usr/bin/podman rm -f haadhir-soketi
ExecStart=/usr/bin/podman run --rm --name haadhir-soketi \
  -p 127.0.0.1:6001:6001 \
  -e SOKETI_DEFAULT_APP_ID=haadhir \
  -e SOKETI_DEFAULT_APP_KEY=${SOKETI_KEY} \
  -e SOKETI_DEFAULT_APP_SECRET=${SOKETI_SECRET} \
  -e SOKETI_DEBUG=0 \
  quay.io/soketi/soketi:1.6-16-debian
ExecStop=/usr/bin/podman stop -t 10 haadhir-soketi

[Install]
WantedBy=multi-user.target
EOF

systemctl daemon-reload
systemctl enable --now haadhir-soketi
systemctl status haadhir-soketi --no-pager
```

### 4B. Nginx Reverse Proxy (`Website → haadhir.id → Config`)
Tambahkan blok ini di dalam `server { ... }` domain `haadhir.id` (sebelum `location /`):
```nginx
location ^~ /ws/ {
    proxy_pass http://127.0.0.1:6001/;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_read_timeout 86400;
    proxy_send_timeout 86400;
}
```

### 4C. Update `.env` Produksi & Nyalakan Queue Worker (`database`)
Tambahkan / sesuaikan di `/www/wwwroot/haadhir.id/.env`:
```env
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=database

BROADCAST_DRIVER=pusher
REALTIME_ENABLED=true
REALTIME_WS_PATH=/ws
PUSHER_APP_ID=haadhir
PUSHER_APP_KEY=<ISI_SOKETI_KEY>
PUSHER_APP_SECRET=<ISI_SOKETI_SECRET>
PUSHER_APP_CLUSTER=mt1
PUSHER_HOST=127.0.0.1
PUSHER_PORT=6001
PUSHER_SCHEME=http
```
Lalu jalankan `php artisan config:cache` dan tambahkan daemon di **aaPanel → Supervisor Manager → Add Daemon**:
- **Name:** `haadhir-queue`
- **User:** `www`
- **Run Dir:** `/www/wwwroot/haadhir.id`
- **Command:** `/www/server/php/83/bin/php artisan queue:work database --sleep=2 --tries=3 --max-time=3600`

*(Sama dengan daemon di §2 langkah 8; cukup satu daemon.)*

---

## 4b. Push Notif HP (Firebase Cloud Messaging HTTP v1)

API lama FCM (`FCM_SERVER_KEY`) sudah dimatikan Google; backend memakai HTTP v1 dengan file service account.

1. Firebase Console → project Haadhir → Project settings → **Service accounts** → *Generate new private key*.
   File ini rahasia: jangan dikirim lewat chat, jangan di-commit.
2. Upload (sama seperti FIJAR) ke `storage/app/firebase-service-account.json` di folder Laravel server,
   mis. `/www/wwwroot/haadhir.id/storage/app/firebase-service-account.json`. Folder `storage/app` tidak bisa
   diakses dari web dan sudah diabaikan git. Lalu `chmod 640` dan samakan pemiliknya dengan folder `storage`.
3. Tambah di `.env` server:
   ```
   FCM_ENABLED=true
   FCM_CREDENTIALS_PATH=storage/app/firebase-service-account.json
   ```
   (`FCM_PROJECT_ID` opsional, otomatis dari file.) Hapus baris `FCM_SERVER_KEY` bila ada.
4. `php artisan config:cache` lalu restart queue worker (push dikirim lewat job `SendFcmPushJob`).
5. Cek: kirim pengajuan dari akun uji, lalu `grep FCM storage/logs/laravel.log` — tidak ada log berarti terkirim.

Android: channel notifikasi di app harus `haadhir_alerts` (`FcmPushService::ANDROID_CHANNEL`).

## 5. Daftar Endpoint Mobile REST API v1 (`/api/v1/*`) — 43 Routes Lengkap
- **Auth & Realtime:** `POST /api/v1/auth/login`, `GET /api/v1/auth/me`, `POST /api/v1/auth/logout`, `POST /api/v1/broadcasting/auth`, `POST /api/v1/mobile/devices/fcm-token`
- **Home & Daily Log:** `GET /api/v1/mobile/home` (1-call Home + Rekap + Sisa Cuti Reguler/Additional + Alert Minus + Badges), `GET /api/v1/mobile/daily-logs`
- **Absensi & Dual TFLite Face:** `GET .../attendance/config`, `POST .../attendance/face-enrollment`, `POST .../attendance/token`, `POST .../attendance/submit`, `GET .../attendance/history`
- **Cuti Date-Only:** `GET .../leave/balance`, `GET .../leave/types`, `GET .../leave/form-config` (jenis + aturan web, saldo, libur nasional), `GET/POST .../leave/requests`, `DELETE .../leave/requests/{referensi}`
- **Daftar berhalaman:** `leave/requests`, `sick-leaves`, `early-leaves`, `outside-zones` menerima `?page=&per_page=&status=pending|approved|reject` → `{items, meta:{page, per_page, has_more, counts}}`. Tanpa `page` bentuk lama tetap (app lama aman).
- **Pengajuan Lainnya:** `GET/POST/DELETE .../sick-leaves`, `.../early-leaves`, `.../outside-zones`, `GET/POST .../wfh`
- **Khusus Atasan:** `GET .../approvals/summary`, `GET/POST .../approvals/leave[/{referensi}/decision]`, `.../approvals/early-leaves[/{id}/decision]`, `.../approvals/outside-zones[/{id}/decision]`, `GET .../team/attendance`
- **Akun & Notifikasi:** `GET .../profile`, `PUT .../profile/password`, `GET .../payrolls`, `GET .../payrolls/{id}`, `GET .../notifications`, `POST .../notifications/read-all`, `POST .../notifications/{id}/read`

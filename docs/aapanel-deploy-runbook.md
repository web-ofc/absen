# Runbook Deploy & Sinkronisasi aaPanel (`haadhir.id` — `krono-srv1`)

Panduan aman memindahkan server produksi dari drop file manual ke **GitHub (`git pull`)**, menyinkronkan tabel `migrations` produksi tanpa crash, serta mengaktifkan **Queue Worker (`database`) + Realtime WebSocket (Soketi via Podman + Nginx `/ws/`)**.

---

## 1. Perbaikan Cepat di aaPanel (Zero Downtime)
1. **PHP Configuration (`App Store → PHP 8.1 / 8.3 → Configuration`):**
   - Ubah `memory_limit = 512` → `memory_limit = 512M` → Save & Restart PHP.
2. **Production `.env` (`/www/wwwroot/haadhir.id/.env`):**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   ```
   Jalankan: `php artisan config:clear`
3. **Install dari App Store aaPanel:**
   - **Supervisor Manager** (untuk `queue:work database`)
   - **Redis** + ekstensi PHP `redis` *(opsional untuk cache/session lebih cepat)*
   - **PHP 8.3** *(opsional; Soketi + `pusher-php-server` sudah jalan mulus di PHP 8.1 maupun 8.3)*

---

## 2. Backup & Sinkronisasi `migrations` Produksi (WAJIB 1x Sebelum `php artisan migrate`)

> [!IMPORTANT]
> Ke-12 tabel lama sudah ada di DB produksi, namun belum tercatat di tabel `migrations`. Jalankan blok ini **1 kali saja** agar `php artisan migrate` selanjutnya 100% sehat tanpa error `Table already exists`.

```bash
cd /www/wwwroot/haadhir.id

# 1. Backup folder aplikasi + DB terlebih dahulu (simpan di /root/backup-haadhir)
mkdir -p /root/backup-haadhir
cp -a /www/wwwroot/haadhir.id /root/backup-haadhir/haadhir-$(date +%Y%m%d-%H%M)

# 2. Tandai 12 migration lama (yang tabelnya sudah ADA) sebagai Ran
php artisan tinker --execute="
\$alreadyRan = [
    '2025_10_27_161212_create_jenis_kontraks_table',
    '2025_11_11_134619_create_absensi_cuti_setengah_haris_table',
    '2025_11_13_134648_create_izin_pulang_cepats_table',
    '2025_11_13_171051_create_task_list_progress_table',
    '2025_11_18_093603_create_kesehatans_table',
    '2025_11_19_141948_create_calon_karyawans_table',
    '2025_11_28_101239_create_balance_cutis_table',
    '2026_01_02_135221_create_list_ptkps_table',
    '2026_01_06_135627_create_karyawan_ptkp_histories_table',
    '2026_01_08_092423_create_jenis_ters_table',
    '2026_01_08_102049_create_range_brutos_table',
    '2026_03_10_193421_create_announcements_table',
];
\$batch = ((int) DB::table('migrations')->max('batch')) + 1;
foreach (\$alreadyRan as \$m) {
    if (!DB::table('migrations')->where('migration', \$m)->exists()) {
        DB::table('migrations')->insert(['migration' => \$m, 'batch' => \$batch]);
        echo 'Marked Ran: ' . \$m . PHP_EOL;
    }
}
"
```

---

## 3. Pindah ke Deploy GitHub (`git pull`) di Server
Setelah commit lokal di-push ke `origin main` (`https://github.com/web-ofc/absen.git`):

```bash
cd /www/wwwroot/haadhir.id
git config --global --add safe.directory /www/wwwroot/haadhir.id

# Simpan semua file lokal server ke stash backup agar tidak hilang, lalu samakan ke origin/main
git fetch origin main
git reset --hard origin/main

# Install dependency baru (termasuk pusher/pusher-php-server)
composer install --no-dev --optimize-autoloader --no-interaction

# Jalankan seluruh migration baru (cuti, indexes, face_descriptor_mobile, notifications, user_devices, jobs)
php artisan migrate --force
php artisan cuti:sync-periode

# Refresh cache produksi
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www:www storage bootstrap/cache
```

*(Catatan: `.env` dan `storage/` masuk `.gitignore`, sehingga tidak akan tertimpa oleh `git reset --hard origin/main`. Token `personal_access_tokens` untuk VPS `mypayroll` juga 100% aman di database.)*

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
- **Command:** `/www/server/php/81/bin/php artisan queue:work database --sleep=2 --tries=3 --max-time=3600`

*(Ganti `81` menjadi `83` bila site sudah dipindah ke PHP 8.3.)*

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

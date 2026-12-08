# Runbook Deploy & Sinkronisasi aaPanel (`haadhir.id` — `krono-srv1`)

Panduan aman memindahkan server produksi dari drop file manual ke **GitHub (`git pull`)**, menyinkronkan tabel `migrations` produksi tanpa crash, serta mengaktifkan **Redis + Queue Worker + Realtime WebSocket**.

---

## 1. Perbaikan Cepat di aaPanel (Zero Downtime)
1. **PHP Configuration (`App Store → PHP 8.1 → Configuration`):**
   - Ubah `memory_limit = 512` → `memory_limit = 512M` → Save & Restart PHP.
2. **Production `.env` (`/www/wwwroot/haadhir.id/.env`):**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   ```
   Jalankan: `php artisan config:clear`
3. **Install dari App Store aaPanel:**
   - **Redis** + ekstensi PHP `redis`
   - **Supervisor Manager**
   - **PHP 8.3** *(wajib bila memakai Laravel Reverb; setelah siap, switch PHP site `haadhir.id` ke 8.3)*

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

## 4. Aktifkan Redis + Queue Worker (Supervisor)
Setelah Redis & ekstensi `php-redis` aktif di aaPanel, ubah di `.env` produksi:
```env
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```
Lalu di **aaPanel → Supervisor Manager → Add Daemon**:
- **Name:** `haadhir-queue`
- **User:** `www`
- **Run Dir:** `/www/wwwroot/haadhir.id`
- **Command:** `/www/server/php/83/bin/php artisan queue:work redis --sleep=2 --tries=3 --max-time=3600`

*(Ganti `83` dengan `81` bila masih berjalan di PHP 8.1.)*

---

## 5. Daftar Endpoint Mobile REST API v1 (`/api/v1/*`) — 43 Routes Lengkap
- **Auth & Realtime:** `POST /api/v1/auth/login`, `GET /api/v1/auth/me`, `POST /api/v1/auth/logout`, `POST /api/v1/broadcasting/auth`, `POST /api/v1/mobile/devices/fcm-token`
- **Home & Daily Log:** `GET /api/v1/mobile/home` (1-call Home + Rekap + Sisa Cuti Reguler/Additional + Alert Minus + Badges), `GET /api/v1/mobile/daily-logs`
- **Absensi & Dual TFLite Face:** `GET .../attendance/config`, `POST .../attendance/face-enrollment`, `POST .../attendance/token`, `POST .../attendance/submit`, `GET .../attendance/history`
- **Cuti Date-Only:** `GET .../leave/balance`, `GET .../leave/types`, `GET/POST .../leave/requests`, `DELETE .../leave/requests/{referensi}`
- **Pengajuan Lainnya:** `GET/POST/DELETE .../sick-leaves`, `.../early-leaves`, `.../outside-zones`, `GET/POST .../wfh`
- **Khusus Atasan:** `GET .../approvals/summary`, `GET/POST .../approvals/leave[/{referensi}/decision]`, `.../approvals/early-leaves[/{id}/decision]`, `.../approvals/outside-zones[/{id}/decision]`, `GET .../team/attendance`
- **Akun & Notifikasi:** `GET .../profile`, `PUT .../profile/password`, `GET .../payrolls`, `GET .../payrolls/{id}`, `GET .../notifications`, `POST .../notifications/read-all`, `POST .../notifications/{id}/read`

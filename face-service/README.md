# face-service — cek wajah absen app pakai model web

Absen dari aplikasi mobile mengirim foto wajah. Laravel (`App\Services\WebFaceVerifier`) mengirim
path foto itu ke layanan Node ini, yang menghitung vektor wajah (128 angka) memakai model face-api
yang **sama dengan absen web** (`public/models`). Hasilnya dibandingkan dengan `users.face_descriptor`
(wajah web) — batas `FACE_WEB_MODEL_MAX_DISTANCE` (default 0.5) + tolak bila lebih mirip karyawan lain.

- Hanya mendengarkan `127.0.0.1`, tanpa modul native TensorFlow (backend WebAssembly), ±0,2–0,5 dtk/foto.
- Bila layanan mati atau karyawan belum punya wajah web, Laravel otomatis memakai verifikasi lama
  (MobileFaceNet dari HP). Jadi absen tidak pernah macet karena layanan ini.
- Kalibrasi 15-12-2026 (foto absen nyata): wajah sendiri 0.28–0.44, orang lain paling mirip 0.43–0.56.

## Pasang di server (aaPanel)

Butuh Node.js >= 18 (`node -v`). Contoh staging (`absen.finis.id`, port 3911):

```bash
cd /www/wwwroot/absen.finis.id/face-service && npm ci --omit=dev
cat > /etc/systemd/system/face-service-staging.service <<'EOF'
[Unit]
Description=Haadhir face-service (staging)
After=network.target

[Service]
User=www
Group=www
WorkingDirectory=/www/wwwroot/absen.finis.id/face-service
Environment=FACE_SERVICE_PORT=3911
ExecStart=/usr/bin/env node server.js
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload && systemctl enable --now face-service-staging
curl -s http://127.0.0.1:3911/health   # {"ok":true,"backend":"wasm"}
```

Lalu di `.env` Laravel:

```
FACE_WEB_MODEL_ENABLED=true
FACE_WEB_MODEL_URL=http://127.0.0.1:3911
```

`php artisan config:cache`. Produksi sama, folder `/www/wwwroot/haadhir.id`, port 3910, nama service
`face-service-prod`. Setelah `git pull` yang mengubah `face-service/`, jalankan ulang `npm ci --omit=dev`
dan `systemctl restart face-service-…`.

## Log

`storage/logs/laravel.log`: `Mobile attendance face verified` / `face rejected` mencatat `method`
(`web` atau `mobile`), `distance`, dan `nearest_user_id` bila ditolak karena lebih mirip karyawan lain.

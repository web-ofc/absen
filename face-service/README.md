# face-service — cek wajah absen app pakai model web

Absen dari aplikasi mobile mengirim foto wajah. Laravel (`App\Services\WebFaceVerifier`) mengirim
path foto itu ke layanan Node ini, yang menghitung vektor wajah (128 angka) memakai model face-api
yang **sama dengan absen web** (`public/models`). Hasilnya dibandingkan dengan `users.face_descriptor`
(wajah web) — batas `FACE_WEB_MODEL_MAX_DISTANCE` (default 0.5) + tolak bila lebih mirip karyawan lain.

- Hanya bisa diakses dari `127.0.0.1`, tanpa modul native TensorFlow (backend WebAssembly), ±0,2–0,5 dtk/foto.
- Bila layanan mati atau karyawan belum punya wajah web, Laravel otomatis memakai verifikasi lama
  (MobileFaceNet dari HP). Jadi absen tidak pernah macet karena layanan ini.
- Kalibrasi 15-12-2026 (foto absen nyata): wajah sendiri 0.28–0.44, orang lain paling mirip 0.43–0.56.

## Pasang di server (aaPanel) — lewat Docker, tidak perlu Node di host

Server `krono-srv1` tidak punya Node; Docker sudah ada (Soketi juga pakai Docker). Contoh staging
(`absen.finis.id`, port 3911). Folder aplikasi di-mount **read-only** dengan path yang sama, jadi path
foto dari Laravel (`storage/app/face-tmp/...`) langsung terbaca di container.

```bash
APP=/www/wwwroot/absen.finis.id
# 1) pasang library sekali (hasilnya di face-service/node_modules, versi Linux)
docker run --rm -v $APP/face-service:/app -w /app node:20-slim npm ci --omit=dev --no-audit --no-fund
# 2) jalankan permanen
docker rm -f face-service-staging 2>/dev/null
docker run -d --name face-service-staging --restart=always \
  -v $APP:$APP:ro -w $APP/face-service \
  -e FACE_SERVICE_HOST=0.0.0.0 -e FACE_SERVICE_PORT=3911 -p 127.0.0.1:3911:3911 \
  node:20-slim node server.js
curl -s http://127.0.0.1:3911/health   # {"ok":true,"backend":"wasm"}
```

Lalu di `.env` Laravel:

```
FACE_WEB_MODEL_ENABLED=true
FACE_WEB_MODEL_URL=http://127.0.0.1:3911
```

`php artisan config:cache`. Produksi sama: `APP=/www/wwwroot/haadhir.id`, port 3910, container
`face-service-prod`. Setelah `git pull` yang mengubah `face-service/`, ulangi langkah 1 lalu
`docker restart face-service-…`.

## Log

`storage/logs/laravel.log`: `Mobile attendance face verified` / `face rejected` mencatat `method`
(`web` atau `mobile`), `distance`, dan `nearest_user_id` bila ditolak karena lebih mirip karyawan lain.

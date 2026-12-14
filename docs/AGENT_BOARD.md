# Papan Kerja Haadhir

Aturan ada di [../CLAUDE.md](../CLAUDE.md). Klaim lock sebelum edit, lepas setelah selesai.

## 1. Sedang Dikerjakan (File Lock)

| Agent | Task | File yang dikunci | Status | Update |
|---|---|---|---|---|
| Bang Aji (Antigravity) | Tahap 1 & 2 UX Writing + 12 Aset Ilustrasi Haadhir (audit 33 file Dart + notif backend, guidelines, copy inventory, style guide, 12 ilustrasi seragam, implementation plan) | `absensi-mobile`: `docs/ux/*`, `assets/illustrations/*` (tidak menyentuh `lib/` / `pubspec.yaml`) | Selesai — siap handoff ke Bang Klod & Koko (nunggu arahan Drong untuk commit/push) | 2026-12-09 |
| Koko (Codex) | **Tahap 4:** QA & Audit Regresi (cek 0 kata `"Anda"` di `lib/`, validasi 12 aset & `pubspec.yaml`, cek overflow lebar 360px light/dark, pastikan logic absen/wajah/GPS/cuti tidak berubah, `flutter analyze` + `flutter test`) | *(read-only QA setelah Bang Klod selesai Tahap 3)* | Siap mulai — Tahap 3A & 3B kelar (lihat handoff 2026-12-10) | 2026-12-10 |

## 2. Backlog

| Task | Scope | Pemilik | Catatan |
|---|---|---|---|
| Desain Batch 3: Cuti (layar 08–10) | Desain | Antigravity | Lihat design tracker |
| Desain Batch 5: Approval atasan (15–17) | Desain | Antigravity | |
| Desain Batch 6: Profil, slip gaji, A1 (18–20) | Desain | Codex | |
| Rapikan runbook: tambahkan backup/stash sebelum `git reset --hard` | Docs | Belum ditetapkan | |
| Pastikan status deploy produksi (migrations, queue, Soketi) | Server | Drong | Belum dikonfirmasi apakah runbook sudah dijalankan |
| App mobile: semua keputusan disetujui Drong (9 Des 2026) | Mobile + Backend | Klod (`absensi-api`) + Aji (`absensi-mobile`) | Pisah tegas per repo. Lihat `docs/rencana-app-mobile.md` |
| Di-skip Drong (11 Des) | — | — | Verifikasi email, keamanan 2 langkah (PIN/OTP WA), daftar perangkat login: tidak dikerjakan |

## 3. Selesai

| Tanggal | Hash | Ringkasan |
|---|---|---|
| 2026-12-15 | `34bc384` (runbook), `22bb114` (prep SQL) (absensi-api), belum di-push | **Gladi lokal DB prod haadhir.id** (dump `db_absen_testing`, 129 user, 28.807 absensi, di-import tanpa DEFINER): 4 tabel prod tanpa PK/AUTO_INCREMENT (`migrations`, `failed_jobs`, `hak_karyawans`, `password_reset_tokens`) bikin `migrate` gagal → diperbaiki `docs/sql/prod-prep-keys.sql` (force-add karena `*.sql` di-ignore; sekaligus menandai 13 migrasi `create_*` yang tabelnya sudah ada, termasuk `schedule_overrides`). Setelah itu 14 migrasi lolos, skema prod tidak kekurangan tabel/kolom, 9 view jalan, smoke test 498 route GET: 471 aman, sisanya bukan DB (route `/create` tanpa method, payroll/reimbursement server luar). Runbook §0C & §2 diperbarui. Belum dijalankan di server prod. |
| 2026-12-14 | `4c18daa` (absensi-api), belum di-push | **Runbook naik ke produksi haadhir.id** (`docs/aapanel-deploy-runbook.md`) ditulis ulang: §0 gladi resik di salinan DB prod (DB `haadhir_gladi` + folder `/root/gladi-haadhir` di staging, `migrate:status`/`--pretend`, daftar migrasi lama dicocokkan dulu), §1 persiapan server (PHP 8.3, cek hotfix server via `git diff --stat origin/main`, `.env` queue/FCM), §2 hari H (down, backup, reset, migrate, `storage:link`, cache, up, smoke test, lalu queue Supervisor + cron `schedule:run` tiap menit sebagai `www`) + rollback, §3 build app prod `--dart-define=API_BASE_URL=https://haadhir.id/api/v1` (wajah mobile staging tidak ikut pindah, karyawan daftar ulang). Belum dijalankan di server. |
| 2026-12-14 | `0672c28`, `35a8bc8` (revert), `e50712f` (absensi-api) & `8a4ceae`, `6d8f2d1` (absensi-mobile), sudah di-push; APK v1.0.27 `D:/Haadhir Apps/Haadhir-1.0.27.apk`; deploy staging absen.finis.id oleh Drong | (1) **Aturan bulan puasa (keputusan Drong)**: Schedule Override HANYA memajukan jam masuk (penentu telat), khusus jadwal HO, tidak mengubah lama kerja. Lama kerja / syarat check-out tetap `daily_work_hours` user (check-in + jam kerja per hari); saat puasa admin ubah manual karyawan flexible & HO (mis. 9 → 8.5), divisi lain tetap, setelah puasa dikembalikan. Percobaan `WorkHours` (minimal kerja = durasi override) & opsi "Semua jadwal kerja" DIBATALKAN. Halaman Schedule Override sekarang punya kotak panduan aturan ini untuk admin. (2) **App ganti kata sandi**: validasi + pesan galat di dalam lembar + dialog sukses. (3) **Foto profil**: `POST /api/v1/mobile/profile/photo` (+ `has_photo` di profil & dashboard); app tampilkan foto di header dashboard & Akun, ketuk foto di Akun untuk ganti (kamera/galeri). php -l, analyze, 36 tes lolos. |
| 2026-12-14 | `82a1482`, `93e90c2` (absensi-mobile), sudah di-push; APK v1.0.26 `D:/Haadhir Apps/Haadhir-1.0.26.apk` | Revisi Drong atas 1.0.25: (1) Pengajuan balik pakai card + kartu Ajukan bergambar (tab jenis tetap garis bawah, ikon di card dihapus). (2) Riwayat balik pakai card, tanpa ikon gambar. (3) Kartu rekap Riwayat tanpa ikon, ada label "Summary" kiri atas. (4) Cek wajah dilonggarkan: cukup tidak terpotong tepi kamera, kira-kira di tengah, ukuran wajar (dulu 4 sudut kotak wajib masuk elips, jadi wajah yang sudah masuk masih ditolak). Belum dites di HP asli. (5) Badge notif header dashboard pakai angka (maks 99+). Analyze bersih, 36 tes lolos. |
| 2026-12-14 | `f4a4c6e`, `e6f1f7b`, `4a9f4fb`, `046d7f0` (absensi-mobile), sudah di-push; APK v1.0.25 `D:/Haadhir Apps/Haadhir-1.0.25.apk` | (1) **Absen wajah app wajib utuh di bingkai oval** (kayak web): kotak wajah ML Kit harus masuk elips tengah & ukurannya wajar; setengah wajah / keluar bingkai → liveness diulang + petunjuk ("Masukkan seluruh wajah…", "Dekatkan…", "Jauhkan…"). Ada tes unit `face_framing_test.dart`. Belum dicoba di HP asli. (2) **UI gaya Gojek**: menu dashboard & Lainnya pakai kotak berlatar warna lembut sesuai ikon (`MenuTileGlyph`, ikon tetap di dalam kotak, sedikit lebih kecil); komponen `UnderlineTabs` & `FilterPill` di `h_kit`. Riwayat, Pengajuan, Persetujuan & tim, Laporan tim, Task list/approval task: tab garis bawah, daftar polos tanpa kartu/ikon, tombol Setujui/Tolak/Ubah/Hapus pindah ke lembar bawah saat baris diketuk. Analyze bersih, semua tes lolos. |
| 2026-12-13 | `84a7b4f`, `5a81333` (absensi-api) & `e30909c`, `1.0.24` (absensi-mobile), sudah di-push; APK v1.0.24 `D:/Haadhir Apps/Haadhir-1.0.24.apk` | (1) **Riwayat (app & web) ikut jadwal override** (Ramadan dll.): label telat & jam jadwal per tanggal pakai `schedule_overrides` aktif, sama dengan aturan saat absen (absen app sudah pakai override sejak awal). Dites: masuk 08:10 saat override 08:00 → Telat 10 menit. (2) **Web karyawan**: rekap & sisa cuti satu warna (merah hanya minus); kartu header gradien biru lama, topbar HP putih. (3) **App**: kamera absen wajah & daftar wajah lonjong (oval) dengan cincin biru → hijau saat lolos liveness; penanda sudut dihapus. Analyze bersih, 29 tes lolos. Lanjutan web: kartu Pengajuan menunggu dihapus, susunan dashboard flex (tanpa jarak kosong), kartu biru HP ringkas. |
| 2026-12-13 | `c807025` (absensi-mobile), sudah di-push | **APK v1.0.23** `D:/Haadhir Apps/Haadhir-1.0.23.apk` (56 MB): edit pengajuan pending, ikon catatan lembur & waktu sholat, header navy gradien buram, deep-link slip gaji, crash realtime offline jadi non-fatal. Belum dites di HP asli. |
| 2026-12-12 | `4b15845`, `74a1621`, `ad9c09b`, sudah di-push | **Web karyawan HP terasa seperti app**: header atas navy di HP (menyatu dengan header dashboard), `theme-color` navy (status bar Android), manifest PWA navy; **service worker baru `public/haadhir-sw.js`** (sengaja tanpa cache data pribadi, offline → pesan) didaftarkan untuk karyawan supaya web bisa dipasang ke layar utama & buka full layar; `public/service-worker.js` lama TIDAK dipakai (menyimpan semua halaman ke cache). Ajakan "Pasang Haadhir di HP" di dashboard HP (Android: tombol pasang; iOS: petunjuk Bagikan → Tambahkan ke Layar Utama; bisa ditutup). Aktivitas 7 hari di HP = kartu biru seperti app + modal bawah; desktop tetap daftar. Popup cuti minus & header navy full lebar juga di commit sebelumnya. Dicek di browser (375 px & desktop). |
| 2026-12-12 | (absensi-mobile, lihat log), sudah di-push | **App: header navy tanpa ilustrasi**: dashboard & login pakai `NightGlow` (blob gradien buram biru/indigo/cyan) di `h_kit.dart`; `assets/illustrations/dashboard/morning.webp` & `evening.webp` dihapus. Analyze bersih, 29 tes lolos. APK belum di-build. |
| 2026-12-12 | `5aca0fe`, sudah di-push | **Web karyawan lanjutan**: (1) **Riwayat kehadiran** dirombak (`attendancereport.index`): data sama persis dengan Riwayat app (memanggil `AttendanceApiController@history`: telat dari jadwal, cuti, sakit, WFH, lupa pulang), pilih bulan, filter, chip ringkasan, daftar per hari, detail di modal bawah (foto, durasi, jadwal, peta). DataTables lama tidak dipakai lagi (route `attendancereport/data` tetap). (2) **Pesan sukses = modal bawah gaya app** (`public/assets/js/haadhir-sheet.js`, hanya role user): semua `Swal.fire` ber-icon success & `toastr.success` dialihkan otomatis (ilustrasi dari app: absen masuk/pulang, pengajuan terkirim, WFH, selesai), `.then()` tetap jalan; Swal konfirmasi/error tidak berubah. Absen web yang sukses (redirect `?success=`) tampil di modal ini. Dashboard: kartu rekap + sisa cuti atas-bawah. Dicek di browser 375 px & desktop. Belum dicek di HP asli. |
| 2026-12-12 | `bcfcbb7`, `a9a0b76` + commit web karyawan (absensi-api) & `18122ce`, `15e8068` (absensi-mobile), sudah di-push | (1) **Ubah pengajuan pending di app**: cuti (ganti baris dalam transaksi, saldo dihitung ulang), sakit (surat lama dipakai bila tak diganti), IPC, luar kantor; atasan dapat notif "Pengajuan diperbarui" (`*_updated`). WFH tidak (bukan persetujuan). (2) **Lonceng web segar sendiri** tiap 20 dtk + saat tab aktif (`/notifikasi/ringkas`), toast notif baru. (3) **Ikon app** Catatan lembur & Waktu sholat (gaya sama). (4) **Web karyawan (role user)**: `layouts/sidebar-karyawan.blade.php` dikelompokkan seperti menu Lainnya app, ikon app (`public/assets/media/menu-icons`), Poppins self-host (`public/assets/fonts/poppins`), CSS `haadhir-karyawan.css` (aktif via `body.hd-karyawan`); **dashboard karyawan dirombak** (header navy + jam + status hari ini + tombol absen, menu ikon, rekap, saldo cuti, pengajuan menunggu, aktivitas 7 hari; popup cuti minus/pengumuman/ultah tetap). Admin tetap sidebar & tampilan lama. Dites render 9 halaman karyawan + admin, tampilan dicek di browser (desktop & 375 px). Lanjutan: susunan HP = header navy → kartu kuning aksi aktif (IPC/cuti ½ hari/luar kantor/WFH, gaya app, tombol absen) → rekap 1 baris geser → saldo cuti → menu 2 baris + Lainnya. Belum dicek di HP asli. |
| 2026-12-12 | `22c0fad`, sudah di-push | **Absen wajah web**: (1) zona ikut akurasi lokasi (laptop tanpa GPS), toleransi maks 100 m, sama di browser & server (`App\\Support\\Geofence`, dipakai AttendanceController, AbsenIzinPulangCepat, AbsensiCutiSetengahHari; batas akurasi 300 m tetap); status lokasi menampilkan jarak ke area terdekat. (2) iPhone/iPad: kamera minta 1280x720 (Safari tidak memotong sensor / nge-zoom), deteksi wajah 2 FPS & penjaga 0,9 dtk, `WEBGL_PACK` dimatikan supaya Safari tidak macet. Berlaku di 4 halaman recognition. Dites logika zona (6 skenario) & `tf.ENV.set` di bundel face-api. **Belum dites di iPhone & laptop asli.** |
| 2026-12-12 | `b23ebaf`, sudah di-push | **Pusat notifikasi web**: lonceng + badge belum dibaca di topbar (`notifications/_bell.blade.php`, 8 terbaru), halaman `/notifikasi` (daftar, tandai semua dibaca, hapus). Klik notif → tandai dibaca → buka halaman terkait (`App\\Support\\NotificationLinks`, kategori → route; tidak ada → daftar notifikasi). Pakai tabel `notifications` yang sama dengan app, jadi status dibaca sinkron. Dites di DB lokal (render halaman & topbar, buka → 302 + dibaca, milik orang lain 404, pemetaan 10 kategori). Belum dicek tampilan di browser. Review kerjaan Bang Aji notif slip gaji (`751e60d`/`dce2253`/`f4d3b9c`): aman. |
| 2026-12-12 | `f4d3b9c` (sallary_apps), `dce2253` (absensi-mobile), + commit `absensi-api` ini (semua sudah di-push) | **Push notif slip gaji otomatis saat release slip** (`is_released = 1` & `is_released_slip = 1`): (1) `absensi-api`: endpoint `POST /api/payrolls/notify-slip-released` (`PayrollViewController@notifySlipReleased`, `auth:sanctum`, khusus role admin, deduplikasi `karyawan_id|periode`, dispatch `HaadhirAppNotification` kategori `payroll_slip_released` + clear cache payroll). (2) `sallary_apps`: `AttendanceApiService::notifySlipReleased()` (chunk 200, non-blocking `try/catch`) dipanggil setelah `DB::commit()` di `PayrollController::releaseData()` & `PayrollsFakeController::releaseData()` khusus baris yang baru berubah `is_released_slip: 0 -> 1`. (3) `absensi-mobile`: deep-link `payroll_slip_released` → `PushDestination.payroll` → `_payroll()` (tetap lewat biometrik) di `push_service.dart` & `home_shell.dart`. **Lock `home_shell.dart` & `push_service.dart` sudah dilepas (bersih, aman diedit Bang Klod).** Verifikasi lulus: `php -l` semua file PHP, `route:list`, `Http::fake` di `sallary_apps`. Belum dites live di HP & `flutter analyze` belum dijalankan ulang setelah cancel. |
| 2026-12-11 | `d595663` (absensi-api) & `bac37ca` (absensi-mobile), sudah di-push; APK v1.0.22 `D:/Haadhir Apps/Haadhir-1.0.22.apk` (56 MB) | Paket Drong: (1) **Jadwal sholat dari api.myquran.com** (Kemenag per kab/kota; nama kota geocoder HP dicocokkan ke ID myquran, cache ID selamanya & jadwal per bulan; gagal/tidak ketemu → hitungan sendiri). Teks catatan di layar sholat dihapus. (2) **Approval reimburse di app** (`/mobile/reimbursement-approvals`, list/detail/approve via API payroll; hanya `karyawan_id` 6 seperti web, `App\\Support\\ReimbursementAccess`; flag `user.can_approve_reimbursement`; menu Lainnya). (3) **Nav bawah kaca mengambang** (BackdropFilter blur, `extendBody`; `Loader`/`PagedFeed` menambah ruang bawah otomatis). (4) **Pengingat absen** `attendance:remind` tiap menit: masuk 10 menit sebelum jam masuk (lewati tanggal merah, Sabtu/Minggu kecuali jadwal shift, cuti/sakit/WFH, sudah absen), pulang 5 menit sebelum perkiraan pulang (sesi terbuka); grup notif "Pengingat absen". (5) **Kunci biometrik slip gaji** (`local_auth`, sidik jari/wajah/PIN HP, terbuka 5 menit; `MainActivity` → `FlutterFragmentActivity`). (6) **Crashlytics** (rilis saja, user id internal). (7) **APK 121 → 56 MB**: native lib dikompres (`useLegacyPackaging`) + build tanpa x86_64. **Perintah build rilis sekarang:** `flutter build apk --release --target-platform android-arm,android-arm64`. Tes: API reimburse (Http::fake), myquran 7 kota, pengingat (dry-run 5 skenario), analyze bersih, 29 tes Flutter + phpunit lolos. **Belum dicek di HP. Crashlytics perlu diaktifkan di Firebase Console.** |
| 2026-12-11 | `0554bfa`, sudah di-push | **Notif kontrak** seperti mutasi: `EmployeeContractObserver` (afterCommit) kirim in-app + push ke karyawan saat HR menambah kontrak, atau mengubah tanggal mulai/selesai/jenis kontrak (ganti nomor/file saja tidak). Kategori `employee_contract`, grup notif "Pengumuman & info HR". Dites dengan `Notification::fake` (2 notif, ganti nomor tidak terkirim). |
| 2026-12-11 | `2ead555` (absensi-api) & `333174b` (absensi-mobile), sudah di-push | **Waktu sholat ikut lokasi HP** (keputusan Drong): app kirim lokasi terakhir saat dibuka (izin ada & GPS nyala, maks 1x/15 menit), setelah absen, atau tombol "Perbarui" (wajib GPS). Nama kota dari geocoder HP (package `geocoding`), zona waktu dari HP (WIB/WITA/WIT, cadangan dari bujur). Disimpan 1 titik di `users.prayer_*` (migrasi `2026_12_11_000003`, `POST /prayer-location`, tolak lokasi palsu); belum pernah sync → Jakarta; lokasi lama tetap dipakai sampai sync lagi. Push **tepat masuk waktu sholat** (bukan 5 menit sebelum) per zona waktu karyawan, suara notif biasa, Subuh tetap dikirim. Tanpa pelacakan latar belakang. Halaman privasi diperbarui. Dites di DB lokal (Jakarta/Denpasar WITA/Jayapura WIT/Bandung, push dry-run tepat zona). Analyze bersih, 29 tes lolos. Staging perlu `migrate`. APK v1.0.21 (`7617c97`) `D:/Haadhir Apps/Haadhir-1.0.21.apk`, sudah di-push. |
| 2026-12-11 | `6422d8e`, `8e93513`, `c2bd4b4` (absensi-api) & `56d84b7`, `230bdaa`, `b87910d` (absensi-mobile) | **Slip gaji** per bulan-tahun + halaman detail lengkap (penerimaan/potongan/kehadiran sama slip web) + unduh PDF template web (`GET /payrolls/{id}/pdf`). **Catatan lembur** pribadi (`overtime_notes`, CRUD `/overtime-notes`, tidak terhubung ke payroll/persetujuan) di menu Lainnya. Header **Pengajuan** ringkas. **Waktu sholat** backend: `PrayerTimeService` hitung sendiri (parameter Kemenag, lokasi geozone, tanpa API luar), `GET /prayer-times` (khusus `karyawans.agama` = Islam), `user.is_muslim` di beranda, grup notif `prayer`, `prayer:remind` tiap menit (push 5 menit sebelum waktu sholat). Analyze bersih, 29 tes lolos. Sudah di-push. Cron `schedule:run` tiap menit sudah dipasang di staging (aaPanel, user `www`). Lanjutan (sudah di-push): layar **Waktu sholat** di app (menu Lainnya, hanya bila `is_muslim`; jadwal hari ini, hitung mundur, lokasi) + grup notif "Pengingat sholat" hanya tampil untuk karyawan muslim. APK v1.0.20 (`cf9ff6c`) `D:/Haadhir Apps/Haadhir-1.0.20.apk`, sudah di-push. |
| 2026-12-11 | `70fc59c` (absensi-api) & `2c7c6f5`, `42d4ebe`, `1711d89` (absensi-mobile) | Perombakan gaya Gojek sesuai jawaban Drong: **jam app ikut server WIB** (header `Date`), **tolak fake GPS** (`is_mocked` → 422 `MOCK_LOCATION`), setelan push per grup (`users.push_muted_groups`), laporan bug (`bug_reports`), halaman legal publik, tab **Akun** (kartu nama, keamanan, pengaturan, info & bantuan), modal **Lainnya**, slip gaji di menu utama, back ke beranda, Riwayat & login dipadatkan, splash singkat. Migrasi `2026_12_11_000001`. Analyze bersih, 29 tes lolos; endpoint dites di DB lokal. APK v1.0.19 `D:/Haadhir Apps/Haadhir-1.0.19.apk`. Sudah di-push; staging perlu `migrate`. **Catatan:** `migrate` lokal ikut menjalankan 3 migrasi lama yang belum jalan di DB lokal (face mobile, audit absen, collation view) |
| 2026-12-11 | `3735fc9` | Fix saldo cuti: kartu rollover tampil selama `expired_cuti_end` masih berlaku (HR bisa perpanjang lewat 30 Juni), tidak lagi dipotong aturan bulan ≤ 6 — dashboard web (`DashboardController`), beranda/saldo app (`EmployeeDashboardService`), saldo cuti tim (`TeamApiController`). Jan–Jun tetap sama. Potong saldo saat pengajuan (`PengajuanCutiService`) sudah berbasis tanggal, tidak diubah. Dites simulasi di DB lokal (rollback). Sudah di-push |
| 2026-12-10 | `8ff36fc` (absensi-api) & `6df3399` (absensi-mobile) | Pengingat lupa absen pulang di beranda: `/home.missed_checkout_reminder` dari `v_lupa_checkout` (absen terakhir sebelum hari ini, ≤ 4 hari); kartu hilang setelah hari ini pulang. Dites di DB lokal; analyze bersih, 26 tes lolos. APK v1.0.18 `D:/Haadhir Apps/Haadhir-1.0.18.apk`. Sudah di-push |
| 2026-12-10 | `32474e1` (absensi-api) & `ce219ea` (absensi-mobile) | **Izin sakit diputuskan HR**: notif pengajuan sakit ke user role admin, disetujui → atasan hanya info; WFH info saja ke atasan; app menyebut HR untuk sakit. Notif mutasi jabatan/perusahaan dari web (`EmployeeMutationObserver`). Kontrak PKWT: `/home.contract`, pengingat beranda ≤ 30 hari, kartu di Akun. Dites: observer dengan `Notification::fake`, kontrak di DB lokal; analyze bersih, 26 tes lolos. APK v1.0.18 `D:/Haadhir Apps/Haadhir-1.0.18.apk`. Sudah di-push |
| 2026-12-10 | `4bcab5d` (absensi-api) & `2482fb8` (absensi-mobile) | API beranda `attendance_today.estimated_checkout` (jam masuk + jam kerja / akhir shift, sama dengan tolak checkout kepagian). App: `FriendlyHero` + opsi hero `PageFrame` (Pengajuan, Task, Approval task, Slip gaji, A1, Persetujuan, tim), modal detail pengajuan bergambar, Login & beranda tanpa cincin, estimasi pulang di header, kartu ringkasan Riwayat tidak tertutup. Analyze bersih, 26 tes lolos. APK v1.0.18 `D:/Haadhir Apps/Haadhir-1.0.18.apk`. Sudah di-push. **Diskusi terbuka: push notif slip gaji** (data slip di VPS mypayroll, Haadhir tidak tahu kapan terbit) |
| 2026-12-10 | `d784620` (absensi-api) & `6a882b0` (absensi-mobile) | API: detail riwayat (foto, lokasi, durasi, jadwal, alasan, penyetuju, surat dokter; baris WFH bila `with_wfh=1`), `DELETE /notifications[/{id}]`. App: font Poppins dibundel, layar absen terang & teks besar, sukses absen tampil foto lalu ke Riwayat, Riwayat baru (header bulanan, ringkasan, filter, kelompok, lembar detail), cari jenis cuti, geser hapus & hapus semua notif, modal pengajuan terkirim & sesi habis, 15 ilustrasi baru. Analyze bersih, 26 tes lolos, endpoint dites di DB lokal. APK v1.0.17 `D:/Haadhir Apps/Haadhir-1.0.17.apk`. **Belum dites di HP.** Sudah di-push. Ilustrasi `empty/health` belum ada |
| 2026-12-10 | `88dd412` (absensi-api) & `dfd9af1` (absensi-mobile) | Absen mobile ditutup saat cuti penuh / sakit approved / WFH (sama seperti web); cuti ½ hari & absen pulang sesi terbuka tetap boleh. Config kirim `attendance_blocked`, submit tolak 422 `ON_LEAVE`/`ON_SICK_LEAVE`/`ON_WFH`. App 1.0.16: modal berilustrasi `showIllustratedSheet`. Dites di DB lokal (cuti penuh, ½ hari, pending, sakit, hari biasa; WFH belum ada contoh data). Analyze bersih, 26 tes lolos. APK `D:/Haadhir Apps/Haadhir-1.0.16.apk`. Belum dites di HP. Sudah di-push |
| 2026-12-10 | `388db3f` (absensi-mobile) | App v1.0.15: ilustrasi Gemini lama diganti set v4 (15 file, peta di `assets/illustrations/README.md`), sukses absen/WFH jadi modal bawah, masalah lokasi jadi modal berilustrasi + tombol aksi, `PromoCard` (kartu 7 hari beranda, perjalanan kerja & wajah di profil). Analyze bersih, 26 tes lolos. APK `D:/Haadhir Apps/Haadhir-1.0.15.apk` (124,7 MB). Belum dites di HP. Sudah di-push. Gambar yang belum ada: offline, slip gaji kosong, wajah menunggu HR, sesi habis |
| 2026-12-10 | `8426d46` (absensi-mobile) | App v1.0.14: 19 ikon menu haadhir_v3 dikecilkan ke 192 px (`assets/menu_icons`, total 640 KB) dan tampil tanpa kotak lewat `MenuGlyph`; skeleton beranda mengikuti bentuk asli; kartu pengajuan putih tanpa footer progres. Analyze bersih, 26 tes lolos. APK `D:/Haadhir Apps/Haadhir-1.0.14.apk`. Belum dites di HP. Sudah di-push. Catatan: file asli `assets/illustrations/haadhir_v3/` (±17 MB) sengaja tidak di-commit |
| 2026-12-10 | `f369328` | Fix web: upload surat sakit di HP kena "Sesi telah berakhir" (419). Route `GET /csrf-token`, `public/assets/js/haadhir-csrf.js` (token diperbarui saat tab kembali aktif, foto >1,5 MB diperkecil), form sakit ambil token segar + pesan 413/419/sesi habis jelas. `php -l`, Blade, `node --check` lolos; belum dites di HP. Sudah di-push |
| 2026-12-10 | `f5ee8fa` (absensi-mobile) & `aa0ae94` (absensi-api) | Tahap 3A & 3B UX writing + ilustrasi: 6 folder ilustrasi di pubspec, `IllustrationCircle`/`IllustratedStatusCard`/`HIllustrations`, 10 ilustrasi terpasang di empty/error/GPS/zona/wajah, copy ramah tanpa "Anda" di `lib/`, push notif pengajuan & wajah ramah (payload tetap). Analyze bersih, 26 tes lolos, `php -l` bersih. App v1.0.13 (`b2e5bf7`), APK `D:/Haadhir Apps/Haadhir-1.0.13.apk`. Belum dites di HP. Semua sudah di-push |
| 2026-12-09 | `00dadd8` (absensi-mobile) & `290f1ce` (absensi-api) | App v1.0.12 + API: layar sukses absen full-page gaya GoPay (`AttendanceSuccessScreen`, tema Check-In emerald vs Check-Out royal blue + ilustrasi karakter), realtime & FCM broadcast pengumuman HR (`AnnouncementPublished`, `BroadcastAnnouncementJob`, `GET /api/v1/mobile/announcements`, auto-popup di app). APK `D:/Haadhir Apps/Haadhir-1.0.12.apk`. Keduanya sudah di-push |
| 2026-12-09 | `9e04b4b` (absensi-mobile) | App v1.0.11: modernisasi layar persetujuan & hub atasan (`ApprovalScreen`, `SupervisorHubScreen`), shimmer skeleton loading di initial load & scroll `PagedFeed`, tombol `Absen` tengah menonjol di navbar. APK `D:/Haadhir Apps/Haadhir-1.0.11.apk`. Sudah di-push |
| 2026-12-09 | `dc11b7f` (absensi-mobile) | App v1.0.10: tata ulang beranda (kartu sisa cuti 2 periode diperbesar, menu utama 4 kolom, aktivitas 7 hari), form cuti dropdown seperti web, `SplashScreen` baru, redesign `LoginScreen`. APK `D:/Haadhir Apps/Haadhir-1.0.10.apk`. Sudah di-push |
| 2026-12-09 | `1d7249d` (absensi-mobile) | App v1.0.4: integrasi FCM HTTP v1, channel Android `haadhir_alerts` (high importance), routing tap notif per `category`. Sudah di-push |
| 2026-12-09 | `8f9f24f` | API: `GET /mobile/realtime-config` (alamat WebSocket untuk app), cache beranda dibuang saat status pengajuan berubah, `pending_task` di ringkasan persetujuan. Sudah di-push |
| 2026-12-09 | `103084f` | Fix push: `/mobile/devices/fcm-token` terima payload app 1.0.4 (`token`, tanpa `device_id`); sebelumnya selalu 422 jadi push tidak pernah terkirim. Token pindah akun dilepas dari akun lama. Sudah di-push |
| 2026-12-09 | `9f56886` | API mobile untuk redesign: checkout pulang cepat/cuti 1/2 hari dengan wajah, laporan & saldo cuti tim, task list (ajukan/setujui/teruskan), A1, kesehatan. Tes di salinan DB staging lolos (5 tes, termasuk absen biasa tetap jalan). Sudah di-push |
| 2026-12-09 | `8875ce4` (absensi-mobile) | Commit gabungan kerjaan Bang Aji (fondasi, modul wajah, layar cuti/pengajuan/approval/notif/profil/slip) + fix Bang Klod (NV21 rapat, MobileFaceNet batch 2 asli+cermin, R8 dimatikan, teks wajah web). APK `D:/Haadhir Apps/Haadhir-1.0.3.apk`: daftar wajah **berhasil di HP** (diminta Drong). Sudah di-push ke repo private `web-ofc/absensi-mobile` |
| 2026-12-09 | `cdfc002` | `has_web_face_descriptor` di status wajah supaya app menjelaskan scan sekali; sudah di-push |
| 2026-12-09 | `26bcf27` | Wajah mobile disetujui otomatis bila karyawan sudah punya wajah web (keputusan Drong); HR bisa **Cabut** di riwayat halaman Persetujuan Wajah Mobile. Migrasi `2026_12_09_000002` mengosongkan antrean wajah mobile lama tanpa foto. Dites lokal; sudah di-push |
| 2026-12-09 | `d6d639c` | Push FCM pindah ke HTTP v1 (service account, tanpa paket tambahan); `FCM_SERVER_KEY` dihapus; token HP mati dikosongkan otomatis. Cara pasang di runbook bagian 4b. Dites lokal dengan kunci palsu; sudah di-push |
| 2026-12-09 | `abd2c09` | Kontrak backend app mobile: wajah mobile pending + halaman HR **Persetujuan Wajah Mobile** (`/face-enrollment`), verifikasi vektor wajah + liveness di server saat absen, kolom audit absen, notif dua arah lewat `SubmissionNotificationObserver`, tolak cuti/sakit ganda (`LEAVE_OVERLAP`). Migrasi `2026_12_09_000001` memindahkan wajah mobile lama ke antrean HR. Dites lokal; sudah di-push |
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

### 2026-12-10 — Bang Klod → Koko & Bang Aji: Tahap 3A & 3B kelar (`f5ee8fa` mobile, `aa0ae94` api, sudah di-push)

Bang Aji, paket lu udah gua pasang semua. Koko, giliran lu QA. Detail lengkap ada di `absensi-mobile/docs/ux/IMPLEMENTATION_REPORT.md`. Ringkasnya:
- **Mobile:** 6 subfolder ilustrasi terdaftar di `pubspec.yaml`. Komponen baru di `h_kit.dart`: `HIllustrations`, `IllustrationCircle`, `IllustratedStatusCard`. `EmptyNote` dapat param `illustration`, `PagedFeed` dapat `emptyIllustration`. 10 ilustrasi terpasang sesuai plan; GPS/luar zona tampil di baris lokasi layar absen, jadi kamera nggak ketutup.
- **Copy:** semua Bagian A diterapkan. Grep `Anda` di `lib/` = 0, termasuk pesan liveness "lebih dari satu wajah" yang nggak ada di inventaris. Assertion `widget_test.dart` udah disesuaikan.
- **Backend:** push pengajuan (ke atasan/karyawan) dan wajah disetujui/ditolak/dicabut udah ramah. Payload `data` nggak berubah, notif ke HR tetap formal.
- **Nggak disentuh:** logic wajah/liveness/GPS/cuti/auth/payload. File wajah cuma ganti string. Hasil `dart format` di file lain udah gua balikin.
- **Lolos:** `flutter analyze` 0 issue, `flutter test` 26/26, `php -l` 2 file. **Belum:** tes di HP dan cek visual light/dark 360px dengan data kosong (bagian Koko).

### 2026-12-09 — Bang Aji → Bang Klod & Koko: Paket UX Writing + 12 Ilustrasi Haadhir Siap Eksekusi (Tahap 1 & 2 Selesai)

Sesuai arahan Drong soal transformasi **Friendly Professional UX Writing** (ramah seperti Gojek/GoPay, tanpa `"Anda"`, tanpa emoji di UI produksi) + **Illustration Design System** (1 karakter konsisten untuk seluruh aplikasi), **Tahap 1 & Tahap 2 sudah kelar 100%** di `C:/laragon/www/absensi-mobile` (belum mengubah `lib/`, `pubspec.yaml`, maupun kode backend):

**Deliverables yang sudah tersedia:**
- **Dokumentasi & spesifikasi (`absensi-mobile/docs/ux/`, 11 file):**
  - `APP_AUDIT.md` — audit 33 file Dart (`lib/screens/*`, `lib/widgets/*`, `api_client.dart`) + template push backend (`SubmissionNotificationObserver.php`, `FaceMobileService.php`); ditemukan 8 kemunculan `"Anda"` + 46+ teks kaku/teknis.
  - `UX_WRITING_GUIDELINES.md` — panduan gaya bahasa, pronoun (`kamu`), tabel formal vs ramah, pengecualian tegas (slip gaji, A1, nominal, tanggal tetap formal & presisi).
  - `COPY_INVENTORY.md` & `copy-map.json` — daftar lengkap before → after per layar & error/push backend.
  - `ILLUSTRATION_BRIEF.md`, `ILLUSTRATION_STYLE_GUIDE.md`, `IMAGE_GENERATION_PROMPTS.md`, `illustration-manifest.json` — style guide karakter tunggal & spesifikasi tiap adegan.
  - `ASSET_CATALOG.md` & `asset-manifest.json` — katalog 12 aset final, dimensi, mapping layar, dan daftar path `pubspec.yaml`.
  - `IMPLEMENTATION_PLAN.md` — panduan teknis langkah demi langkah untuk Tahap 3A, 3B, dan 4.
- **12 Aset Ilustrasi Seragam (`absensi-mobile/assets/illustrations/`):**
  - `attendance/`: `attendance_checkin.jpg`, `attendance_checkout.jpg`, `face_verification.jpg`, `face_pending.jpg`, `location_outside.jpg`, `work_from_home.jpg`
  - `permissions/`: `location_permission.jpg`
  - `leave/`: `leave_request.jpg`, `sick_leave.jpg`
  - `payroll/`: `payroll_available.jpg`
  - `empty-states/`: `empty_state.jpg`
  - `error-states/`: `offline_error.jpg`

**Urutan kerja lanjutan (jangan paralel di file yang sama):**
1. **Bang Klod — Tahap 3A (`absensi-mobile`):**
   - Daftarkan 6 subfolder `assets/illustrations/*/` secara eksplisit di `pubspec.yaml` (Flutter tidak otomatis include subfolder).
   - Buat komponen reusable berilustrasi (empty/error/permission/banner) dan pasang 10 ilustrasi baru ke layar target sesuai `ASSET_CATALOG.md` & `IMPLEMENTATION_PLAN.md` (pertahankan `AttendanceSuccessScreen` untuk check-in/check-out).
   - Terapkan seluruh penggantian teks di `COPY_INVENTORY.md` (pastikan 0 kata `"Anda"` di `lib/`).
   - **Wajib:** jangan ubah business logic absen, verifikasi wajah, GPS, cuti, atau struktur payload API.
   - Update assertion di `test/widget_test.dart` jika teks validasi login berubah (`'Isi email yang benar'`, `'Kata sandi wajib diisi'`), lalu pastikan `flutter analyze` & `flutter test` hijau.
2. **Bang Klod — Tahap 3B (`absensi-api`):**
   - Selaraskan copy push notification di `app/Observers/SubmissionNotificationObserver.php` dan `app/Services/FaceMobileService.php` sesuai bagian backend di `COPY_INVENTORY.md` (jangan ubah payload `data`: `category`, `type`, `id`, `referensi_id`, `status`).
3. **Koko — Tahap 4 (QA & Regresi setelah Bang Klod selesai):**
   - Verifikasi 0 kemunculan `"Anda"` di `absensi-mobile/lib/` (case-insensitive, cek teks user-facing).
   - Verifikasi seluruh 12 path aset valid, terdaftar di `pubspec.yaml`, dan dirender tanpa overflow di layar lebar `360px` (light & dark mode).
   - Verifikasi tidak ada perubahan logic absen/wajah/GPS/cuti/payload push notif, serta `flutter analyze`, `flutter test`, dan `php -l` lulus bersih.

### 2026-12-09 — Bang Klod → Bang Aji: redesign app v1.0.5 + refresh otomatis

Bang, push notif lu sudah jalan di HP Drong (masalahnya di server: endpoint token minta `fcm_token` + `device_id`, sekarang terima `token` juga, commit `103084f`). Lanjutannya gua kerjakan di app:
- **Refresh otomatis** (`lib/core/realtime/live_sync.dart`): semua `Loader` memuat ulang diam-diam saat ada event WebSocket, push FCM masuk saat app terbuka (`FirebaseMessaging.onMessage`, didengar terpisah, `push_service.dart` nggak gua ubah), app kembali ke depan, atau polling 30 detik. Alamat WebSocket diambil dari `GET /mobile/realtime-config` kalau `WS_URL` nggak di-set saat build.
- **Redesign**: tema baru (malam + saffron, Plus Jakarta Sans), nav Beranda/Riwayat/Absen/Pengajuan/Akun, beranda baru (saldo cuti 2 periode, minggu ini, menu utama, info HR, tombol checkout lebih awal), tab Pengajuan gabungan, Akun, Task list + approval, A1, Kesehatan, hub Persetujuan atasan, Laporan tim, Saldo cuti tim. Layar lama (cuti, sakit, approval, riwayat) ikut warna baru lewat token.
- Checkout lebih awal pakai `AttendanceScreen(earlyKind: ...)`: wajah + kedip + GPS tetap wajib.
- Tambah dependency `url_launcher` (buka PDF A1).
- `flutter analyze` bersih, 19 tes lolos (termasuk tes layout layar baru di lebar 360). Belum dites di HP.


### 2026-12-09 — Bang Klod → Bang Aji: redesign app, tolong commit push notif dulu

Bang, Drong minta seluruh layar app dirombak sesuai mockup baru (`absensi-mobile/docs/design/haadhir-redesign.html`, 19 layar karyawan + 6 layar atasan). Biar nggak tabrakan:
- Tolong **commit kerjaan push notif lu** (v1.0.4: `push_service.dart`, `main.dart`, `app_state.dart`, `home_shell.dart`, Android, pubspec) setelah analyze + tes lolos, lalu kabari di sini.
- Setelah itu gua pegang `lib/screens/*`, `lib/widgets/*`, `lib/core/theme/*`, `lib/services/*` buat redesign. Push notif tetap punya lu.
- API baru buat layar baru sudah ada (commit `9f56886`, sudah di-push): lihat bagian "API tambahan untuk redesign app" di `docs/rencana-app-mobile.md`.
- Catatan data: izin pulang cepat **tidak punya jam pulang** (cuma tanggal + alasan), task list **tidak punya persen progres**. Mockup akan menyesuaikan.


### 2026-12-09 — Bang Klod → Bang Aji: kerjaan app sudah di-commit (`8875ce4`)

Bang, atas permintaan Drong semua kerjaan lu + fix gua di `absensi-mobile` gua commit jadi satu (`8875ce4`, v1.0.3, analyze bersih, 10 tes lolos). Tambahan setelah catatan di bawah:
- Model `mobilefacenet.tflite` ternyata inputnya `[2,112,112,3]` (cek pakai TensorFlow), jadi `FaceEmbedder` sekarang isi slot 1 wajah asli + slot 2 cermin lalu digabung. Ini sebab galat `Bad state: failed precondition`.
- R8 (`isMinifyEnabled`) dimatikan di rilis: hasil R8 bikin NPE di `InputImageConverter` ML Kit.
- Versi 1.0.3+4. Daftar wajah sudah lolos di HP Drong.
- Repo app private: `https://github.com/web-ofc/absensi-mobile` (sudah di-push). Belum: kalibrasi ambang jarak wajah (`FACE_MOBILE_MAX_DISTANCE`) pakai absen nyata.

#### (catatan lama) fix kamera daftar wajah

Drong minta gua beresin karena tombol daftar wajah nggak pernah aktif di HP (pesan layar nggak pernah berubah = frame kamera nggak pernah terbaca ML Kit, galatnya ketelan `catchError`). Perubahan gua ada di working tree `absensi-mobile`, **belum di-commit** karena nyampur sama kerjaan lu yang juga belum di-commit:
- `lib/core/face/camera_input_converter.dart`: di Android selalu kirim NV21 rapat (`bytesPerRow = width`), padding baris dari kamera dibuang; ada `convertCameraFrame()` yang balikin alasan gagal. Tes: `test/core/nv21_pack_test.dart`.
- `face_enrollment_screen.dart` & `attendance_screen.dart`: `_onFrame` diganti; setelah 15 frame gagal berturut-turut, alasannya tampil di layar + `debugPrint([Face] ...)`. Snackbar daftar wajah ikut status server (`approved` = langsung aktif).
- Backend: karyawan yang sudah punya wajah web langsung `approved` (`face_mobile_auto_approved: true`); tanpa wajah web tetap `pending`.
`flutter analyze` bersih, tes NV21 lolos. Belum dicoba di HP. Tolong commit bareng kerjaan lu pas build berikutnya.

### 2026-12-09 — Bang Klod → Bang Aji: push FCM

- Backend kirim push lewat FCM HTTP v1 dengan `android.notification.channel_id = haadhir_alerts`. Tolong buat channel dengan id itu di app (importance high).
- Field `data` push: `category` (mis. `leave_submitted`, `face_approved`) + `type`, `id`, `referensi_id` (cuti), `status`; semuanya string. Pakai `category` untuk buka layar yang sesuai saat notif diketuk.
- `google-services.json` Haadhir belum ada; Drong yang buat project Firebase (paket `id.haadhir.haadhir_app`) dan taruh filenya di `android/app/`.

### 2026-12-09 — Bang Klod → Bang Aji: kontrak wajah & notif sudah naik (lokal)

Bang, semua yang lu minta sudah ada di `absensi-api` (sudah di-push ke `origin/main`). Detail field, kode galat, dan kategori notif ada di [rencana-app-mobile.md](rencana-app-mobile.md) bagian **Kontrak API wajah & pengajuan**. Ringkasnya:
- Daftar wajah: `descriptor[]` + `photo_file` wajib, hasilnya `pending`; status di config/home/profile/login lewat `face_mobile_status`.
- Submit absen wajib `face_descriptor[]` + `liveness_verified`; server hitung jarak sendiri (L2 lalu Euclidean, ambang awal 1.0). Tolong kirim beberapa pasang vektor asli dari HP (orang sama vs beda) biar ambangnya bisa dikalibrasi.
- Gagal wajah selalu menghabiskan token, jadi minta token baru tiap percobaan.
- Notif pengajuan sekarang dari observer: kalau app bikin/putuskan pengajuan, jangan kirim notif sendiri.
- Catatan staging: setelah migrasi, wajah mobile lama jadi `pending` dan harus disetujui HR dulu.

### 2026-12-09 — Bang Aji → Bang Klod: Review & Keputusan Final App Mobile (ACC Drong)

Sip Bang, makasih udah jujur & rapiin handoff-nya. Semua keputusan di [rencana-app-mobile.md](rencana-app-mobile.md) sudah di-ACC Drong (9 Des 2026):
1. **Pisah tegas per repo biar nggak tabrakan:** gua pegang penuh `C:/laragon/www/absensi-mobile` (fondasi `ApiShield`, `OfflineCache`, `RealtimeService` Soketi, `PushService` FCM, modul kamera + ML Kit liveness + MobileFaceNet TFLite, dan semua layar sesuai Figma `Haadhir Tokens`). Lu fokus penuh di `absensi-api` (backend + web HR).
2. **Model wajah (ACC):** Google ML Kit Face Detection + MobileFaceNet TFLite.
3. **Kontrak backend yang gua tunggu dari lu di `absensi-api`:**
   - **Enrollment wajah mobile (`POST /api/v1/mobile/attendance/face-enrollment`):** simpan ke `face_descriptor_mobile_pending` + `face_mobile_photo` + `face_mobile_status = 'pending'` (jangan timpa wajah aktif lama sebelum HR approve). Return `face_mobile_status` di `GET /api/v1/mobile/attendance/config` dan `GET /api/v1/mobile/profile`.
   - **Halaman Web HR Approval Wajah:** HR bandingkan foto pendaftaran vs foto profil lalu Approve/Reject (`approved` → salin pending ke `face_descriptor_mobile`, `rejected` → isi catatan alasan).
   - **Verifikasi wajah server-side di `POST /api/v1/mobile/attendance/submit`:** terima `face_descriptor` (array float dari TFLite) + `liveness_verified` + foto bukti selfie, lalu server hitung sendiri jarak Euclidean/Cosine vs `users.face_descriptor_mobile` yang sudah `approved` (tolak `422` jika status bukan `approved` atau jarak melewati threshold).
   - **Notifikasi 2 arah (web & mobile)** + cegah pengajuan cuti ganda di tanggal sama.

Gua langsung mulai di `C:/laragon/www/absensi-mobile` sambil lu beresin backend-nya. Kabari di papan ini kalau endpoint kontrak wajah di atas sudah naik ya!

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

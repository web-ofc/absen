# Haadhir Mobile App (Karyawan) — Design Tracker

- **Figma File:** [Absensi Karyawan — Mobile App](https://www.figma.com/design/Y8s4W9Zu6Ug0rs79l2L2tN) (`fileKey: Y8s4W9Zu6Ug0rs79l2L2tN`)
- **Scope:** Khusus **Karyawan & Atasan** (non-admin)
- **Viewport:** `390 × 844` (iOS / Android)
- **Visual Style:** Clean Minimalist — `#FFFFFF` / `#F8FAFC`, hairline `#E2E8F0`, Dark Slate Hero `#0F172A`, aksen `#2563EB` & `#059669`, font **Inter**, native Bottom Sheet untuk alert/menu.

---

## Design System (`Page: Design System` — Node `3:2`)

| Aset | Status | Node / ID | Catatan |
| :--- | :---: | :--- | :--- |
| Variable Collection `Haadhir Tokens` (Light) | [x] | `VariableCollectionId:3:3` | Color, radius, spacing tokens |
| Text Styles (`Inter`) | [x] | Page `3:2` | Display, Heading, Body, Label |
| Effect Styles (`Card`, `Modal`, `Device`) | [x] | Page `3:2` | Subtle clean shadows |
| `BrandMark / Haadhir` | [x] | `3:45` | Geometric icon `44×44` |
| `StatusBar / iOS` | [x] | `3:49` | `390×44` |
| `HomeIndicator / iOS` | [x] | `3:63` | `390×22` |
| `BottomNav / Employee` | [x] | `3:65` | Home, Riwayat, Absen (Face ID), Cuti, Menu |

---

## Daftar Screen & Progress

### Batch 1 — Auth & Home Dashboard (Selesai)
- [x] **`01 / Login`** (`4:7`) — Brand lockup Haadhir, input Email & Kata Sandi, Lupa Sandi, info Face Recognition & Geozone.
- [x] **`02 / Home Dashboard`** (`8:102`) — Hero header gelap `#0F172A`, kartu absensi melayang (Jam, Geozone, Tepat Waktu, Masuk/Pulang, tombol `Check Out →`), strip Rekap Bulanan, blok **Sisa Cuti 1 card** (`Total 11 hr`, `Reg 12 · +1 Additional`, periode `2027–2028`), **Menu Utama (grid 4×2)** dengan badge pending, tombol **`Lihat Aktivitas 7 Hari Terakhir`**, & Bottom Navigation.
- [x] **`03 / Alert Cuti Minus`** (`8:291`) — Native Bottom Sheet (grab handle, headline `Saldo cuti minus 2 hari`, receipt breakdown `Jatah reguler`, `Additional (5+ Tahun)`, `Cuti terpakai`, `Penyesuaian HR`, `Sisa cuti saat ini`, catatan potong gaji, CTA `Saya Mengerti`).

### Batch 2 — Kehadiran, Absensi & Navigasi (Selesai)
- [x] **`04 / Absen Face ID & Geozone`** (`11:81`) — Preview kamera Face Recognition, status validasi lokasi (`Dalam Zona • 18m`), jam real-time, panel lokasi GPS & tombol `Konfirmasi Check In`.
- [x] **`05 / Riwayat Kehadiran`** (`11:152`) — Filter bulan (`Des 2026`), ringkasan 5 status (`Hadir`, `Sakit`, `Cuti`, `Late`, `Out`), filter chip, daftar absensi harian dengan status pill, & Bottom Nav tab `Riwayat` aktif.
- [x] **`06 / Aktivitas 7 Hari Terakhir (Bottom Sheet)`** (`11:328`) — Native bottom sheet saat tombol `Lihat Aktivitas 7 Hari Terakhir` di Home ditekan (timeline 7 hari + tombol `Lihat Riwayat Lengkap`).
- [x] **`07 / Menu Lainnya (Bottom Sheet)`** (`11:563`) — Native bottom sheet dari tab `Menu` di Bottom Nav (Profile header, grup `Kehadiran`, `Pengajuan`, `Tim (Atasan)`, `Akun`, & tombol `Keluar dari Akun`).

### Batch 3 — Pengajuan Cuti (Belum)
- [ ] **`08 / Cuti Saya (Saldo & Riwayat)`** — Detail kartu saldo periode aktif + rollover (Jan–Jun) + breakdown `Reguler` vs `Additional`, filter status, daftar pengajuan cuti.
- [ ] **`09 / Form Pengajuan Cuti (Date-Only)`** — Pilih jenis cuti (tanpa Unpaid Leave), date range picker tanpa jam, kalkulasi hari kalender otomatis, info non-blocking jika saldo 0/minus, upload lampiran (cuti khusus).
- [ ] **`10 / Detail Pengajuan Cuti`** — Rincian tanggal, status (`Pending` / `Approved` / `Rejected`), keterangan pemotongan periode (termasuk jika auto-split Rollover + Aktif), tombol Edit/Batal saat pending.

### Batch 4 — Pengajuan Lainnya (Selesai di Stitch)
**Output:** [Haadhir — Batch 4 Karyawan](https://stitch.google.com/projects/1235825166442570303). Checklist berikut menandai desain di Stitch; **Node ID Figma: belum ada** karena Batch 4 tidak ditulis ke file Figma.
- [x] **`11 / Pengajuan Sakit`** (Stitch; Node ID Figma: —) — Form pengajuan, unggah surat dokter, dan riwayat sakit.
- [x] **`12 / Izin Pulang Cepat (IPC)`** (Stitch; Node ID Figma: —) — Form, riwayat, dan tombol Checkout IPC untuk persetujuan hari ini.
- [x] **`13 / Lokasi Luar Kantor (Outside Zone)`** (Stitch; Node ID Figma: —) — Form lokasi tugas luar, pin/alamat, verifikasi lokasi, dan riwayat.
- [x] **`14 / WFH (Absen & Riwayat)`** (Stitch; Node ID Figma: —) — Jadwal WFH aktif, Check In WFH, dan riwayat.

### Batch 5 — Khusus Atasan / Approval Tim (Belum)
- [ ] **`15 / Dashboard Approval Atasan`** — Ringkasan jumlah pending (Cuti, Sakit, IPC, Outside Zone, WFH).
- [ ] **`16 / Approval Cuti Tim`** — Daftar pengajuan bawahan, preview sisa saldo & info bentrok, aksi Approve / Reject + catatan.
- [ ] **`17 / Kehadiran Tim`** — Monitor status kehadiran bawahan hari ini (Hadir, Terlambat, Cuti, Sakit, Belum Absen).

### Batch 6 — Akun, Payroll & Pengumuman (Belum)
- [ ] **`18 / Profile & Info Kontrak`** — Biodata, info kontrak (`PKWT` / `PKWTT`), **`Start Date Cuti`**, jadwal kerja, ganti password.
- [ ] **`19 / Slip Gaji Saya (My Payroll)`** — Daftar slip gaji per bulan + detail rincian gaji & tombol unduh PDF.
- [ ] **`20 / Dokumen A1 & Pengumuman HR`** — List file A1 + tampilan modal/sheet Pengumuman HR.

---

## Shared Handoff Protocol (Antigravity ↔ Codex)

Biar **Antigravity** dan **Codex** bisa kerja paralel di file Figma yang sama tanpa bentrok layout maupun gaya desain:

### 1. Canvas Slot Coordinates (`Page: Mobile Screens — Karyawan`, Node `0:1`)
Setiap batch diletakkan sebagai 1 Auto-Layout board vertikal (`itemSpacing: 36`, `Screens Row itemSpacing: 64`) di posisi fixed berikut:
- **Batch 1 (`4:2`)**: `x = 80, y = 80` *(Selesai — Antigravity)*
- **Batch 2 (`11:76`)**: `x = 80, y = 1180` *(Selesai — Antigravity)*
- **Batch 3 (Cuti)**: `x = 80, y = 2280` *(Owner: Antigravity)*
- **Batch 4 (Sakit, IPC, Luar Kantor, WFH)**: `x = 80, y = 3380` *(Owner: Codex)*
  - **Platform Batch 4:** dipindahkan ke Stitch atas instruksi pengguna. Slot Figma di atas tetap kosong; tautan hasil ada pada checklist Batch 4.
- **Batch 5 (Approval Atasan)**: `x = 80, y = 4480` *(Owner: Antigravity)*
- **Batch 6 (Profile, Payroll, A1)**: `x = 80, y = 5580` *(Owner: Codex)*

### 2. Design Rules Wajib (Anti AI-Slop)
- **Device Frame:** `390 × 844`, `cornerRadius = 40`, `clipsContent = true`, stroke `1px border/default`, effect `Elevation/Device` (`S:777682436faae0368c4640c8fc5a69197615fcf3,`).
- **Font:** 100% **Inter** (`Regular`, `Medium`, `Semi Bold`, `Bold`) — jangan pakai font lain.
- **Colors:** Wajib bind ke local variables di collection `Haadhir Tokens` (`VariableCollectionId:3:3`): `bg/canvas` (`#F8FAFC`), `bg/surface` (`#FFFFFF`), `bg/subtle` (`#F1F5F9`), `border/default` (`#E2E8F0`), `text/primary` (`#0F172A`), `text/secondary` (`#475569`), `text/muted` (`#64748B`), `brand/primary` (`#2563EB`), `status/success` (`#059669`), `status/warning` (`#D97706`), `status/danger` (`#DC2626`).
- **Reuse Components:** Instansiasi dari Page `Design System`: `BrandMark` (`3:45`), `StatusBar` (`3:49`), `HomeIndicator` (`3:63`), `BottomNav` (`3:65`).
- **Larangan Visual:** JANGAN pakai top colored accent stripe di modal, JANGAN pakai icon warna-warni pelangi / kotak pastel norak, JANGAN pakai border dashed atau quote border kiri. Untuk modal/detail/filter mobile, gunakan **native Bottom Sheet** (`topLeftRadius/topRightRadius = 28`, grab handle `36×4`, receipt/hairline list).
- **Update Tracker:** Setelah selesai bikin/revisi screen, wajib centang `[x]`, isi **Node ID**, dan tambah 1 baris di **Revision Log** file ini.

---

## Revision Log

| Tanggal | Screen | Perubahan |
| :--- | :--- | :--- |
| 2026-12-07 | Batch 1 (`01`, `02`, `03`) | Initial build Clean Minimalist + setup `Haadhir Tokens` & core components. |
| 2026-12-07 | `03 / Alert Cuti Minus` | Rombak dari center web modal jadi **native mobile Bottom Sheet** (hapus red top bar, pastel icon box, & quote border kiri; pakai receipt list hairline). |
| 2026-12-07 | `02 / Home Dashboard` | Ganti hero header jadi dark slate `#0F172A` + card melayang, satukan `Sisa Cuti` jadi 1 blok rapi, kembalikan `Menu Utama` (grid 4×2 + badge), dan ubah Daily Log jadi tombol `Lihat Aktivitas 7 Hari Terakhir`. |
| 2026-12-07 | Batch 2 (`04`, `05`, `06`, `07`) | Build 4 screen Kehadiran & Navigasi (`04 Absen Face ID`, `05 Riwayat Kehadiran`, `06 Aktivitas 7 Hari Sheet`, `07 Menu Lainnya Sheet`) + rapikan tinggi spacer grup menu di `07`. |
| 2026-12-07 | Batch 4 (`11`, `12`, `13`, `14`) | Dipindahkan ke Stitch; empat screen selesai di [proyek Haadhir](https://stitch.google.com/projects/1235825166442570303), diperiksa secara visual, dan viewport root masing-masing diverifikasi `390 × 844`. Node ID Figma tidak tersedia. |

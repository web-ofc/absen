# Papan Kerja Haadhir

Aturan ada di [../CLAUDE.md](../CLAUDE.md). Klaim lock sebelum edit, lepas setelah selesai.

## 1. Sedang Dikerjakan (File Lock)

| Agent | Task | File yang dikunci | Status | Update |
|---|---|---|---|---|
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
| Catat lokasi repo aplikasi mobile | Docs | Drong | Kodenya tidak ada di repo ini |

## 3. Selesai

| Tanggal | Hash | Ringkasan |
|---|---|---|
| 2026-12-08 | `3d46957` | Realtime Soketi/Pusher, middleware `EmitRealtime`, `haadhir-realtime.js` |
| 2026-12-08 | `86ff379` | API mobile v1: sakit, IPC, luar kantor, WFH, approval atasan, akun |
| 2026-12-08 | `e30f52c` | API mobile v1 dasar, enrollment wajah, event broadcast, FCM, runbook |
| 2026-12-08 | `a2044cc` | Sinkron baseline, perombakan cuti, hardening keamanan, index, cache navigasi |

## 4. Catatan Handoff

- **2026-12-08 · Bang Klod:** papan ini dibuat dari git log dan folder `docs/`. Isi kode belum diaudit; tolong Bang Aji
  koreksi kalau ada yang keliru atau sedang dikerjakan tapi belum tercatat.

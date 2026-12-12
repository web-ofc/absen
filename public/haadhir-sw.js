/*
 * Service worker minimal Haadhir (web karyawan).
 * Tujuan: syarat "bisa dipasang" (PWA, buka full layar dari layar utama).
 * Sengaja TIDAK menyimpan halaman/data ke cache supaya data pribadi (slip gaji,
 * profil, dll.) tidak tertinggal di HP. Offline → pesan singkat.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate') return; // aset & API: biarkan browser biasa
    event.respondWith(
        fetch(event.request).catch(() => new Response(
            '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1">' +
            '<body style="font-family:system-ui;background:#0f1e46;color:#fff;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;text-align:center;padding:24px">' +
            '<div><h2 style="margin:0 0 8px">Kamu lagi offline</h2><p style="opacity:.8;margin:0">Cek koneksi internetmu, lalu coba lagi.</p></div></body>',
            { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        ))
    );
});

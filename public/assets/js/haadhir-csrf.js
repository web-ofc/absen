/**
 * Haadhir — penjaga token CSRF & pengecil foto untuk form upload.
 *
 * - haadhirRefreshCsrf(): ambil token CSRF terbaru dari server, lalu perbarui
 *   <meta name="csrf-token">, semua input _token, dan header jQuery.
 *   Gagal dengan Error('unauthenticated') bila sesi login sudah habis.
 * - Token otomatis diperbarui saat tab kembali dibuka setelah lama di latar belakang
 *   (kasus HP: buka form, pindah ke galeri/kamera, kembali lagi).
 * - haadhirCompressImage(file): foto JPG/PNG besar diperkecil (sisi terpanjang 1600 px)
 *   supaya upload dari HP cepat dan tidak melewati batas server. File lain dikembalikan apa adanya.
 */
(function () {
    'use strict';

    var script = document.currentScript;
    var refreshUrl = (script && script.getAttribute('data-url')) || '/csrf-token';
    var meta = document.querySelector('meta[name="csrf-token"]');

    function applyToken(token) {
        if (meta) meta.setAttribute('content', token);
        document.querySelectorAll('input[name="_token"]').forEach(function (input) {
            input.value = token;
        });
        if (window.jQuery) {
            window.jQuery.ajaxSetup({ headers: { 'X-CSRF-TOKEN': token } });
        }
        if (window.__HAADHIR_REALTIME__) {
            window.__HAADHIR_REALTIME__.csrfToken = token;
        }
    }

    window.haadhirRefreshCsrf = function () {
        return fetch(refreshUrl, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        }).then(function (res) {
            if (res.status === 401 || res.status === 419 || res.redirected) {
                throw new Error('unauthenticated');
            }
            if (!res.ok) throw new Error('http ' + res.status);
            return res.json();
        }).then(function (data) {
            if (!data || !data.token) throw new Error('no token');
            applyToken(data.token);
            return data.token;
        });
    };

    var hiddenAt = 0;
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            hiddenAt = Date.now();
        } else if (hiddenAt && Date.now() - hiddenAt > 60 * 1000) {
            window.haadhirRefreshCsrf().catch(function () {});
        }
    });

    var COMPRESS_ABOVE = 1.5 * 1024 * 1024;
    var MAX_SIDE = 1600;

    window.haadhirCompressImage = function (file) {
        if (!file || !/^image\/(jpe?g|png)$/i.test(file.type) || file.size <= COMPRESS_ABOVE) {
            return Promise.resolve(file);
        }
        return new Promise(function (resolve) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                try {
                    var scale = Math.min(1, MAX_SIDE / Math.max(img.naturalWidth, img.naturalHeight));
                    var canvas = document.createElement('canvas');
                    canvas.width = Math.round(img.naturalWidth * scale);
                    canvas.height = Math.round(img.naturalHeight * scale);
                    var ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    canvas.toBlob(function (blob) {
                        URL.revokeObjectURL(url);
                        if (!blob || blob.size >= file.size) return resolve(file);
                        var name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                        resolve(new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() }));
                    }, 'image/jpeg', 0.82);
                } catch (e) {
                    URL.revokeObjectURL(url);
                    resolve(file);
                }
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                resolve(file);
            };
            img.src = url;
        });
    };
})();

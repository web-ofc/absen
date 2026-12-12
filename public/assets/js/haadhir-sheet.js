/*
 * Modal bawah bergaya app Haadhir untuk pesan sukses di web karyawan.
 *
 * - HdSheet.show({ title, message, image, button }) → Promise (selesai saat ditutup).
 * - Swal.fire(... icon "success" ...) otomatis dialihkan ke sini, jadi semua halaman
 *   pengajuan/absen langsung selaras tanpa diubah satu per satu. Swal lain (konfirmasi,
 *   error, peringatan) tetap seperti biasa. Hasilnya { isConfirmed: true } agar
 *   `.then(...)` di halaman lama tetap jalan.
 */
(function () {
    'use strict';
    if (window.HdSheet) return;

    var BASE = (window.hostUrl || '/assets/').replace(/\/?$/, '/') + 'media/illustrations/';
    var ART = {
        checkin: BASE + 'checkin.jpg',
        checkout: BASE + 'checkout.jpg',
        sent: BASE + 'sent.webp',
        wfh: BASE + 'wfh.webp',
        done: BASE + 'all_done.webp'
    };

    function strip(html) {
        var d = document.createElement('div');
        d.innerHTML = html || '';
        return (d.textContent || '').replace(/\s+/g, ' ').trim();
    }

    /** Pilih ilustrasi & judul ramah dari isi pesan (sama gayanya dengan app). */
    function guess(title, message) {
        var t = (title + ' ' + message).toLowerCase();
        if (/wfh|work from home/.test(t)) return { image: ART.wfh, title: 'WFH-mu udah tercatat!' };
        if (/pulang|check.?out|checkout|keluar/.test(t) && /absen|check|berhasil/.test(t) && !/izin|pengajuan/.test(t)) {
            return { image: ART.checkout, title: 'Absen pulang berhasil!' };
        }
        if (/masuk|check.?in|checkin/.test(t) && /absen|check|berhasil/.test(t)) {
            return { image: ART.checkin, title: 'Absen masuk berhasil!' };
        }
        if (/hapus|dihapus|dibatalkan|batal/.test(t)) return { image: ART.done, title: 'Beres!' };
        if (/disetujui|approve|ditolak|reject/.test(t)) return { image: ART.done, title: 'Keputusan tersimpan!' };
        if (/diperbarui|diupdate|update|ubah/.test(t)) return { image: ART.done, title: 'Perubahan tersimpan!' };
        if (/pengajuan|cuti|sakit|izin|luar kantor|outside|ipc|reimburse|task/.test(t)) {
            return { image: ART.sent, title: 'Pengajuanmu udah terkirim!' };
        }
        return { image: ART.done, title: 'Berhasil!' };
    }

    function ensureRoot() {
        var root = document.getElementById('hdSheetRoot');
        if (root) return root;
        root = document.createElement('div');
        root.id = 'hdSheetRoot';
        root.innerHTML =
            '<div class="hd-sheet-backdrop"></div>' +
            '<div class="hd-sheet" role="dialog" aria-modal="true" aria-labelledby="hdSheetTitle">' +
            '  <div class="hd-sheet-grab"></div>' +
            '  <img class="hd-sheet-art" alt="">' +
            '  <div class="hd-sheet-title" id="hdSheetTitle"></div>' +
            '  <div class="hd-sheet-msg"></div>' +
            '  <button type="button" class="hd-sheet-btn"></button>' +
            '</div>';
        document.body.appendChild(root);
        return root;
    }

    var pending = null;

    function show(opts) {
        opts = opts || {};
        var root = ensureRoot();
        var g = guess(opts.title || '', opts.message || '');
        var generic = !opts.title || /^(berhasil|sukses|success)!?$/i.test(String(opts.title).trim());
        root.querySelector('.hd-sheet-art').src = opts.image || g.image;
        root.querySelector('.hd-sheet-title').textContent = generic ? g.title : opts.title;
        var msg = root.querySelector('.hd-sheet-msg');
        msg.textContent = opts.message || '';
        msg.style.display = opts.message ? '' : 'none';
        var btn = root.querySelector('.hd-sheet-btn');
        btn.textContent = opts.button || 'Oke, siap!';

        if (pending) pending({ isConfirmed: true, value: true });

        return new Promise(function (resolve) {
            var timer = null;
            function close() {
                if (timer) clearTimeout(timer);
                root.classList.remove('show');
                document.removeEventListener('keydown', onKey);
                pending = null;
                setTimeout(function () { resolve({ isConfirmed: true, value: true }); }, 220);
            }
            function onKey(e) { if (e.key === 'Escape' || e.key === 'Enter') close(); }
            pending = resolve;
            btn.onclick = close;
            root.querySelector('.hd-sheet-backdrop').onclick = close;
            document.addEventListener('keydown', onKey);
            requestAnimationFrame(function () { root.classList.add('show'); btn.focus({ preventScroll: true }); });
            if (opts.timer) timer = setTimeout(close, Math.max(1800, opts.timer));
        });
    }

    window.HdSheet = { show: show };

    // ---- Alihkan Swal sukses ----
    function patch() {
        if (!window.Swal || window.Swal.__hdPatched) return !!window.Swal;
        var original = window.Swal.fire.bind(window.Swal);
        window.Swal.fire = function () {
            var a = arguments;
            var o = (a.length === 1 && a[0] && typeof a[0] === 'object') ? a[0]
                : { title: a[0], text: a[1], icon: a[2] };
            var isSuccess = o && o.icon === 'success' && !o.showCancelButton && !o.input && !o.toast
                && !o.preConfirm && !o.showDenyButton;
            if (!isSuccess) return original.apply(null, a);
            return show({
                title: strip(o.title),
                message: strip(o.text || o.html),
                button: o.confirmButtonText && !/^(ok|oke)$/i.test(o.confirmButtonText) ? o.confirmButtonText : null,
                timer: o.timer
            });
        };
        window.Swal.__hdPatched = true;
        return true;
    }
    // Toast sukses (toastr) juga diganti modal bawah supaya selaras.
    function patchToastr() {
        if (!window.toastr || window.toastr.__hdPatched) return;
        var orig = window.toastr.success;
        window.toastr.success = function (message, title) {
            if (!document.body.classList.contains('hd-karyawan')) return orig.apply(window.toastr, arguments);
            show({ title: strip(title), message: strip(message) });
        };
        window.toastr.__hdPatched = true;
    }
    if (!patch()) document.addEventListener('DOMContentLoaded', patch);
    patchToastr();
    document.addEventListener('DOMContentLoaded', patchToastr);
})();

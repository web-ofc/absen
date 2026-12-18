@extends('layouts.master')

@section('title', 'Sakit')

@push('css')
@include('dashboard.dashboard-user.partials.pengajuan-css')
@endpush

@section('content')
<div class="hc-wrap">
    <div class="hc-head">
        <div>
            <h1>Izin Sakit</h1>
            <p>Hari kerja kamu: <b>{{ $workDaysLabel }}</b>. Libur &amp; tanggal merah tidak dihitung.</p>
        </div>
        <button type="button" class="btn btn-primary hc-btn" id="hsOpenForm">
            <i class="fas fa-plus me-1"></i> Ajukan Sakit
        </button>
    </div>

    <div class="hc-grid">
        <div class="hc-card">
            <div class="hc-cal-head">
                <button type="button" class="nav-btn" data-month-step="-1" aria-label="Bulan sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <div class="text-center">
                    <div class="hc-title" data-month-label>&nbsp;</div>
                    <div class="hc-sub">Kalender sakit</div>
                </div>
                <button type="button" class="nav-btn" data-month-step="1" aria-label="Bulan berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <div class="hc-cal" id="hsCal"></div>
            <div class="hc-legend">
                <span class="l-app">Sakit disetujui</span>
                <span class="l-pen">Menunggu</span>
                <span class="l-hol">Tanggal merah</span>
                <span class="l-off">Libur kamu</span>
            </div>
            <div class="hc-cal-note" id="hsCalNote"></div>
        </div>

        <div class="hc-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="hc-title">Riwayat Pengajuan</div>
                    <div class="hc-sub">Klik untuk melihat detail</div>
                </div>
                <a href="{{ route('manage-pengajuansakit.index', ['tampilan' => 'lama']) }}" class="hc-sub text-decoration-underline">Tampilan tabel</a>
            </div>
            <div class="hc-cal-head mt-4 mb-0">
                <button type="button" class="nav-btn" data-month-step="-1" aria-label="Riwayat bulan sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <div class="hc-title" data-month-label>&nbsp;</div>
                <button type="button" class="nav-btn" data-month-step="1" aria-label="Riwayat bulan berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <div class="hc-chips" id="hsChips">
                <button type="button" class="hc-chip active" data-status="">Semua<span class="n"></span></button>
                <button type="button" class="hc-chip" data-status="pending">Menunggu<span class="n"></span></button>
                <button type="button" class="hc-chip" data-status="approved">Disetujui<span class="n"></span></button>
                <button type="button" class="hc-chip" data-status="rejected">Ditolak<span class="n"></span></button>
            </div>
            <ul class="hc-list" id="hsList"><li class="hc-empty">Memuat riwayat…</li></ul>
            <div class="hc-sub mt-3 d-none" id="hsElsewhere"></div>
        </div>
    </div>
</div>

{{-- Form ajukan sakit --}}
<div class="modal fade" id="hcWizard" tabindex="-1" aria-labelledby="hsFormTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down" style="max-width: 600px;">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h2 class="fw-bold mb-0" style="font-size: 19px;" id="hsFormTitle">Ajukan Izin Sakit</h2>
                    <div class="hc-sub">Pilih tanggal, lalu unggah surat dokter</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-4">
                <div class="hc-sub mb-2">Klik tanggal mulai, lalu tanggal selesai. Untuk 1 hari, klik tanggal yang sama dua kali.</div>
                <div class="hc-calendar-inline"><input type="text" id="hsRange" class="d-none"></div>
                <div class="hc-cal-legend"><span class="l-sel">Dipilih</span><span class="l-off">Libur kamu</span><span class="l-hol">Tanggal merah</span></div>
                <div class="hc-calc d-none" id="hsCalc" aria-live="polite"></div>

                <div class="mt-5">
                    <label class="form-label fw-semibold required" for="hsFile">Surat dokter</label>
                    <input type="file" id="hsFile" class="form-control form-control-solid" accept=".pdf,.jpg,.jpeg,.png">
                    <div class="form-text">Foto atau PDF, maksimal 10 MB.</div>
                    <div class="hc-field-err" id="hsFileErr"></div>
                </div>
                <div class="hc-sub mt-4">Diputuskan oleh HR. Kalau ditolak, pengajuan ini otomatis dibuatkan pengajuan Cuti Tahunan.</div>
                <div class="hc-field-err" id="hsSubmitErr" role="alert"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light hc-btn" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary hc-btn ms-auto" id="hsSubmit" disabled>Kirim Pengajuan</button>
            </div>
        </div>
    </div>
</div>

{{-- Detail pengajuan --}}
<div class="modal fade" id="hcDetail" tabindex="-1" aria-labelledby="hsDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content" style="border-radius: 22px;">
            <div class="modal-header border-0 pb-0">
                <h2 class="fw-bold mb-0" style="font-size: 18px;" id="hsDetailTitle">Izin Sakit</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="hsDetailBody"></div>
            <div class="modal-footer border-0 pt-0" id="hsDetailFoot"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const URLS = {
        riwayat: "{{ route('pengajuansakit.riwayat') }}",
        store: "{{ route('manage-pengajuansakit.store') }}",
        hapus: "{{ url('manage-pengajuansakit') }}",
    };
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const WORK_DAYS = @json($workDays).map(Number);
    const HOLIDAYS = @json($holidays);
    const MAX_MB = 10;

    const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const HARI_S = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const BULAN_S = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const STATUS = { pending: ['Menunggu', 'pending'], approved: ['Disetujui', 'approved'], rejected: ['Ditolak', 'reject'] };

    const $id = id => document.getElementById(id);
    const modal = id => bootstrap.Modal.getOrCreateInstance($id(id));
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const pad = n => String(n).padStart(2, '0');
    const ymd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    const parse = s => { const [y, m, d] = String(s).slice(0, 10).split('-').map(Number); return new Date(y, m - 1, d); };
    const fmt = s => { const d = parse(s); return `${d.getDate()} ${BULAN_S[d.getMonth()]} ${d.getFullYear()}`; };
    const fmtRange = (a, b) => a === b ? fmt(a) : `${fmt(a)} – ${fmt(b)}`;
    const badge = st => `<span class="hc-status ${(STATUS[st] || ['', ''])[1]}">${(STATUS[st] || [esc(st)])[0]}</span>`;

    let items = [], filter = '', seq = 0;
    let viewMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1);

    function offReason(d) {
        const key = ymd(d);
        if (HOLIDAYS[key]) return HOLIDAYS[key];
        return WORK_DAYS.includes(d.getDay() || 7) ? null : 'Libur ' + HARI[d.getDay()];
    }

    // ================= KALENDER =================
    function renderCalendar() {
        const y = viewMonth.getFullYear(), m = viewMonth.getMonth(), sick = {}, today = ymd(new Date());
        document.querySelectorAll('[data-month-label]').forEach(el => { el.textContent = `${BULAN[m]} ${y}`; });
        items.filter(it => it.status !== 'rejected').forEach(it => it.dates.forEach(k => {
            if (!sick[k] || it.status === 'approved') sick[k] = it;
        }));
        let html = HARI_S.slice(1).concat(HARI_S[0]).map(h => `<div class="dow">${h}</div>`).join('');
        html += '<div class="hc-day out"></div>'.repeat((new Date(y, m, 1).getDay() + 6) % 7);
        for (let i = 1; i <= new Date(y, m + 1, 0).getDate(); i++) {
            const d = new Date(y, m, i), k = ymd(d), cls = ['hc-day'], info = sick[k] || HOLIDAYS[k];
            if (sick[k]) cls.push(sick[k].status);
            else if (HOLIDAYS[k]) cls.push('holiday');
            else if (offReason(d)) cls.push('off');
            if (k === today) cls.push('today');
            if (info) cls.push('has-info');
            html += `<div class="${cls.join(' ')}" data-date="${k}">${i}${info ? '<span class="dot"></span>' : ''}</div>`;
        }
        const note = $id('hsCalNote');
        note.textContent = '';
        $id('hsCal').innerHTML = html;
        $id('hsCal').querySelectorAll('.has-info').forEach(el => el.addEventListener('click', () => {
            const k = el.dataset.date;
            if (sick[k]) return openDetail(sick[k]);
            note.innerHTML = `<b>${fmt(k)}</b> · <span class="text-danger">${esc(HOLIDAYS[k])}</span>`;
        }));
    }

    // ================= RIWAYAT PER BULAN =================
    function renderList() {
        const list = $id('hsList'), shown = items.filter(it => !filter || it.status === filter);
        document.querySelectorAll('#hsChips .hc-chip').forEach(b => {
            const n = items.filter(it => !b.dataset.status || it.status === b.dataset.status).length;
            b.querySelector('.n').textContent = n ? ` ${n}` : '';
        });
        if (!shown.length) {
            list.innerHTML = `<li class="hc-empty">${filter ? 'Tidak ada pengajuan dengan status ini di bulan ini.' : 'Tidak ada izin sakit di bulan ini.'}</li>`;
            return;
        }
        list.innerHTML = shown.map(it => `
            <li class="hc-item" data-id="${it.id}">
                <div class="ic"><i class="fas fa-briefcase-medical"></i></div>
                <div class="body">
                    <div class="t">Izin Sakit</div>
                    <div class="d">${fmtRange(it.start_date, it.end_date)} · ${it.dates.length} hari</div>
                </div>
                ${badge(it.status)}
            </li>`).join('');
        list.querySelectorAll('.hc-item').forEach(el => el.addEventListener('click', () => openDetail(items.find(it => it.id === Number(el.dataset.id)))));
    }
    document.querySelectorAll('#hsChips .hc-chip').forEach(btn => btn.addEventListener('click', () => {
        document.querySelectorAll('#hsChips .hc-chip').forEach(b => b.classList.toggle('active', b === btn));
        filter = btn.dataset.status;
        renderList();
    }));

    function loadMonth(d) {
        if (d) viewMonth = new Date(d.getFullYear(), d.getMonth(), 1);
        const mine = ++seq, other = $id('hsElsewhere'); // abaikan jawaban lama bila bulan diganti cepat
        items = [];
        renderCalendar();
        $id('hsList').innerHTML = '<li class="hc-empty">Memuat riwayat…</li>';
        other.classList.add('d-none');
        $.get(URLS.riwayat, { month: ymd(viewMonth).slice(0, 7) }).done(res => {
            if (mine !== seq) return;
            items = res.data.items;
            renderList(); renderCalendar();
            const pe = res.data.pending_elsewhere;
            if (pe.count) {
                other.innerHTML = `${pe.count} pengajuan lain masih menunggu di bulan lain · <a href="#">lihat</a>`;
                other.querySelector('a').addEventListener('click', e => { e.preventDefault(); loadMonth(parse(pe.month + '-01')); });
                other.classList.remove('d-none');
            }
        }).fail(() => { if (mine === seq) $id('hsList').innerHTML = '<li class="hc-empty">Riwayat gagal dimuat. Coba muat ulang halaman.</li>'; });
    }
    document.querySelectorAll('[data-month-step]').forEach(btn => btn.addEventListener('click', () =>
        loadMonth(new Date(viewMonth.getFullYear(), viewMonth.getMonth() + Number(btn.dataset.monthStep), 1))));

    // ================= DETAIL & BATALKAN =================
    function openDetail(it) {
        const row = (label, value) => `<div class="row-i"><span>${label}</span><span>${value}</span></div>`;
        $id('hsDetailBody').innerHTML = `
            <div class="mb-3">${badge(it.status)}</div>
            <div class="hc-sum">
                ${row('Tanggal', fmtRange(it.start_date, it.end_date))}
                ${row('Dihitung', `${it.dates.length} hari`)}
                ${it.upload_url ? row('Surat dokter', `<a href="${esc(it.upload_url)}" target="_blank" rel="noopener">Lihat file</a>`) : ''}
                ${it.terima_fisik ? row('Surat asli diterima HR', fmt(it.terima_fisik)) : ''}
                ${it.catatan ? row('Catatan HR', esc(it.catatan)) : ''}
            </div>
            ${it.status === 'rejected' ? '<div class="hc-sub">Pengajuan yang ditolak dibuatkan pengajuan Cuti Tahunan. Cek statusnya di menu Cuti.</div>' : ''}`;
        const foot = $id('hsDetailFoot');
        foot.innerHTML = it.status === 'pending' ? '<button type="button" class="btn btn-light-danger hc-btn w-100">Batalkan pengajuan</button>' : '';
        if (it.status === 'pending') foot.querySelector('button').addEventListener('click', () => cancelSick(it));
        modal('hcDetail').show();
    }
    function cancelSick(it) {
        Swal.fire({
            title: 'Batalkan pengajuan?', icon: 'warning', showCancelButton: true,
            text: `Izin sakit ${fmtRange(it.start_date, it.end_date)} dan surat dokternya akan dihapus.`,
            confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak', confirmButtonColor: '#dc2626',
        }).then(r => {
            if (!r.isConfirmed) return;
            $.post(`${URLS.hapus}/${it.id}`, { _token: CSRF, _method: 'DELETE' }).done(() => {
                modal('hcDetail').hide();
                Swal.fire({ icon: 'success', title: 'Pengajuan dibatalkan', timer: 1600, showConfirmButton: false });
                loadMonth();
            }).fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Pengajuan tidak bisa dibatalkan.', 'error'));
        });
    }

    // ================= FORM =================
    let range = null, picker = null;

    function calc(sel) {
        const box = $id('hsCalc');
        range = null;
        box.classList.remove('err');
        box.classList.toggle('d-none', !sel.length);
        refreshSubmit();
        if (!sel.length) return;
        const [start, end] = sel;
        const bad = offReason(start) ? ['Tanggal mulai', offReason(start)] : (end && offReason(end) ? ['Tanggal selesai', offReason(end)] : null);
        if (bad) {
            box.classList.add('err');
            box.innerHTML = `<div class="big">${bad[0]} jatuh pada hari libur</div><div class="small">${esc(bad[1])}. Pilih hari kerja.</div>`;
            return;
        }
        if (!end) { box.innerHTML = `<div class="small">Mulai ${fmt(ymd(start))}. Sekarang pilih tanggal selesai.</div>`; return; }

        let count = 0, total = 0; const skipped = [];
        for (const d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
            total++;
            const r = offReason(d);
            if (r) skipped.push(`${d.getDate()} ${BULAN_S[d.getMonth()]} (${r})`); else count++;
        }
        range = [ymd(start), ymd(end)];
        box.innerHTML = `<div class="big">${count} hari sakit</div>
            <div class="small">${fmtRange(...range)} · ${total} hari dipilih</div>
            ${skipped.length ? `<div class="small mt-1">Tidak dihitung: ${esc(skipped.join(', '))}</div>` : ''}`;
        refreshSubmit();
    }
    function fileError() {
        const f = $id('hsFile').files[0];
        if (!f) return null;
        if (!/\.(pdf|jpe?g|png)$/i.test(f.name)) return 'File harus PDF, JPG, atau PNG.';
        return f.size > MAX_MB * 1024 * 1024 ? `Ukuran file maksimal ${MAX_MB} MB.` : null;
    }
    function refreshSubmit() {
        $id('hsFileErr').textContent = fileError() || '';
        $id('hsSubmit').disabled = !range || !$id('hsFile').files[0] || !!fileError();
    }
    $id('hsFile').addEventListener('change', refreshSubmit);

    $id('hsOpenForm').addEventListener('click', () => {
        if (picker) picker.destroy();
        picker = flatpickr('#hsRange', {
            inline: true, mode: 'range', dateFormat: 'Y-m-d',
            locale: { weekdays: { shorthand: HARI_S, longhand: HARI }, months: { shorthand: BULAN_S, longhand: BULAN }, firstDayOfWeek: 1, rangeSeparator: ' – ' },
            onDayCreate: (a, b, fp, el) => {
                const reason = offReason(el.dateObj);
                if (!reason) return;
                el.classList.add(HOLIDAYS[ymd(el.dateObj)] ? 'cuti-holiday' : 'cuti-off');
                el.title = reason;
            },
            onChange: calc,
        });
        $id('hsFile').value = '';
        $id('hsSubmitErr').textContent = '';
        calc([]);
        modal('hcWizard').show();
    });

    $id('hsSubmit').addEventListener('click', () => {
        const btn = $id('hsSubmit'), sent = range, fd = new FormData();
        fd.append('start_date', sent[0]);
        fd.append('end_date', sent[1]);
        fd.append('upload', $id('hsFile').files[0]);
        $id('hsSubmitErr').textContent = '';
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim…';
        $.ajax({ url: URLS.store, method: 'POST', data: fd, processData: false, contentType: false, headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' } })
            .done(() => {
                modal('hcWizard').hide();
                Swal.fire({ icon: 'success', title: 'Pengajuan terkirim', text: 'Menunggu keputusan HR. Semoga lekas sembuh.', confirmButtonText: 'Oke' });
                loadMonth(parse(sent[0]));
            })
            .fail(xhr => {
                const j = xhr.responseJSON || {};
                $id('hsSubmitErr').textContent = (j.errors && Object.values(j.errors)[0][0]) || j.message || 'Pengajuan gagal dikirim. Coba lagi.';
            })
            .always(() => { btn.textContent = 'Kirim Pengajuan'; refreshSubmit(); });
    });

    loadMonth();
})();
</script>
@endpush

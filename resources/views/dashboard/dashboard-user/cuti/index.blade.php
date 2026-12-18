@extends('layouts.master')

@section('title', 'Cuti')

@push('css')
<style>
    .hc-wrap { max-width: 1180px; margin: 0 auto; }
    .hc-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
    .hc-head h1 { font-size: 22px; font-weight: 800; margin: 0; color: var(--hd-text, #0f172a); }
    .hc-head p { margin: 2px 0 0; color: var(--hd-muted, #64748b); font-size: 13px; }
    .hc-btn { border-radius: 14px !important; font-weight: 600 !important; padding: 11px 18px !important; white-space: nowrap; }
    .hc-head .hc-btn { flex-shrink: 0; }

    .hc-card { background: var(--hd-card, #fff); border: 1px solid var(--hd-border, #e6ebf3); border-radius: 20px; padding: 20px; box-shadow: 0 6px 22px rgba(15, 30, 70, .05); }
    .hc-title { font-size: 15.5px; font-weight: 700; margin: 0; color: var(--hd-text, #0f172a); }
    .hc-sub { font-size: 12.5px; color: var(--hd-muted, #64748b); }

    /* Saldo */
    .hc-saldo { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)) minmax(0, .9fr); gap: 14px; margin-bottom: 18px; }
    .hc-period { border-radius: 20px; padding: 18px; background: var(--hd-card, #fff); border: 1px solid var(--hd-border, #e6ebf3); position: relative; overflow: hidden; }
    .hc-period .tag { font-size: 11.5px; font-weight: 700; letter-spacing: .3px; color: var(--hd-muted, #64748b); text-transform: uppercase; }
    .hc-period .num { font-size: 34px; font-weight: 800; line-height: 1.1; margin-top: 6px; font-variant-numeric: tabular-nums; color: var(--hd-text, #0f172a); }
    .hc-period .num small { font-size: 14px; font-weight: 600; color: var(--hd-muted, #64748b); }
    .hc-period .meta { display: flex; gap: 14px; margin-top: 10px; font-size: 12px; color: var(--hd-muted, #64748b); flex-wrap: wrap; }
    .hc-period .meta b { color: var(--hd-text, #0f172a); font-weight: 600; }
    .hc-period .exp { margin-top: 10px; font-size: 11.5px; padding: 4px 10px; border-radius: 999px; display: inline-block; background: #fff7e6; color: #b45309; }
    .hc-period.is-minus .num { color: #dc2626; }
    .hc-total { border-radius: 20px; padding: 18px; color: #fff; background: linear-gradient(135deg, #0f1e46, #2563eb); display: flex; flex-direction: column; justify-content: space-between; }
    .hc-total .tag { font-size: 11.5px; font-weight: 700; letter-spacing: .3px; opacity: .8; text-transform: uppercase; }
    .hc-total .num { font-size: 38px; font-weight: 800; line-height: 1.1; }
    .hc-total .num small { font-size: 14px; font-weight: 600; opacity: .8; }
    .hc-total .hint { font-size: 12px; opacity: .85; }

    .hc-grid { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 18px; align-items: start; }

    /* Kalender bulanan */
    .hc-cal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
    .hc-cal-head .nav-btn { width: 34px; height: 34px; border-radius: 10px; border: 1px solid var(--hd-border, #e6ebf3); background: transparent; color: var(--hd-text, #0f172a); }
    .hc-cal { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
    .hc-cal .dow { font-size: 11px; font-weight: 700; color: var(--hd-muted, #64748b); text-align: center; padding: 4px 0; }
    .hc-day { aspect-ratio: 1 / 1; border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 13px; font-weight: 600; color: var(--hd-text, #0f172a); position: relative; cursor: default; }
    .hc-day.out { visibility: hidden; }
    .hc-day.off { color: #fff; background: #7f1d1d; }
    .hc-day.holiday { color: #fff; background: #dc2626; }
    .hc-day.today { box-shadow: inset 0 0 0 2px #2563eb; }
    .hc-day.approved { background: #dcfce7; color: #166534; }
    .hc-day.pending { background: #fef3c7; color: #92400e; }
    .hc-day.has-info { cursor: pointer; }
    .hc-day .dot { width: 5px; height: 5px; border-radius: 50%; background: currentColor; margin-top: 2px; opacity: .8; }
    .hc-legend { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 12px; font-size: 11.5px; color: var(--hd-muted, #64748b); }
    .hc-legend span::before { content: ''; display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
    .hc-legend .l-app::before { background: #bbf7d0; }
    .hc-legend .l-pen::before { background: #fde68a; }
    .hc-legend .l-hol::before { background: #dc2626; }
    .hc-legend .l-off::before { background: #7f1d1d; }
    .hc-cal-note { margin-top: 10px; font-size: 12.5px; min-height: 18px; color: var(--hd-text, #0f172a); }

    /* Riwayat */
    .hc-chips { display: flex; gap: 8px; flex-wrap: wrap; margin: 12px 0 6px; }
    .hc-chip { border: 1px solid var(--hd-border, #e6ebf3); background: transparent; border-radius: 999px; padding: 6px 12px; font-size: 12.5px; font-weight: 600; color: var(--hd-muted, #64748b); }
    .hc-chip.active { background: #2563eb; border-color: #2563eb; color: #fff; }
    .hc-chip .n { opacity: .75; margin-left: 4px; }
    .hc-list { list-style: none; margin: 0; padding: 0; }
    .hc-item { display: flex; gap: 12px; align-items: center; padding: 12px 6px; border-bottom: 1px dashed var(--hd-border, #e6ebf3); cursor: pointer; border-radius: 12px; }
    .hc-item:hover { background: var(--hd-blue-soft, #eaf1ff); }
    .hc-item:last-child { border-bottom: 0; }
    .hc-item .ic { width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: #eaf1ff; color: #2563eb; flex-shrink: 0; font-size: 16px; }
    .hc-item .body { flex: 1 1 auto; min-width: 0; }
    .hc-item .t { font-weight: 600; font-size: 14px; color: var(--hd-text, #0f172a); }
    .hc-item .d { font-size: 12px; color: var(--hd-muted, #64748b); }
    .hc-status { font-size: 11.5px; font-weight: 700; padding: 4px 10px; border-radius: 999px; white-space: nowrap; }
    .hc-status.pending { background: #fef3c7; color: #92400e; }
    .hc-status.approved { background: #dcfce7; color: #166534; }
    .hc-status.reject { background: #fee2e2; color: #991b1b; }
    .hc-empty { text-align: center; padding: 30px 10px; color: var(--hd-muted, #64748b); font-size: 13px; }

    /* Wizard ajukan */
    #hcWizard .modal-content { border-radius: 22px; }
    .hc-steps { display: flex; gap: 6px; margin-bottom: 18px; }
    .hc-steps div { flex: 1; height: 5px; border-radius: 999px; background: #e5e7eb; }
    .hc-steps div.on { background: #2563eb; }
    .hc-type { display: flex; gap: 14px; align-items: center; width: 100%; text-align: left; border: 1.5px solid var(--hd-border, #e6ebf3); background: var(--hd-card, #fff); border-radius: 16px; padding: 14px 16px; margin-bottom: 10px; transition: border-color .15s, background .15s; }
    .hc-type:hover { border-color: #2563eb; background: #f8fbff; }
    .hc-type.selected { border-color: #2563eb; background: #eaf1ff; }
    .hc-type .ic { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: #eaf1ff; color: #2563eb; font-size: 17px; flex-shrink: 0; }
    .hc-type .body { flex: 1 1 auto; min-width: 0; }
    .hc-type .t { font-weight: 700; font-size: 14.5px; color: var(--hd-text, #0f172a); }
    .hc-type .d { font-size: 12px; color: var(--hd-muted, #64748b); }
    .hc-type .cut { margin-left: auto; font-size: 11.5px; font-weight: 700; padding: 4px 10px; border-radius: 999px; background: #f1f5f9; color: #475569; white-space: nowrap; }
    .hc-type .cut.saldo { background: #fff7e6; color: #b45309; }
    .hc-others { max-height: 320px; overflow: auto; padding-right: 4px; }
    .hc-back { border: 0; background: transparent; color: #2563eb; font-weight: 600; font-size: 13px; padding: 0; margin-bottom: 12px; }
    .hc-picked { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 14px; background: #f8fafc; margin-bottom: 14px; font-size: 13px; }
    .hc-picked b { color: var(--hd-text, #0f172a); }
    .hc-calendar-inline .flatpickr-calendar { box-shadow: none; border: 1px solid var(--hd-border, #e6ebf3); border-radius: 18px; margin: 0 auto; width: 100% !important; max-width: 520px; padding: 6px 6px 10px; }
    .hc-calendar-inline .flatpickr-months { padding: 6px 0 4px; }
    .hc-calendar-inline .flatpickr-current-month { font-size: 17px; }
    .hc-calendar-inline .flatpickr-rContainer, .hc-calendar-inline .flatpickr-days, .hc-calendar-inline .dayContainer { width: 100% !important; min-width: 100% !important; max-width: 100% !important; }
    .hc-calendar-inline .flatpickr-weekdays { height: 34px; }
    .hc-calendar-inline span.flatpickr-weekday { font-size: 13px; font-weight: 700; }
    .hc-calendar-inline .dayContainer { gap: 4px 0; }
    .hc-calendar-inline .flatpickr-day { max-width: none; flex-basis: 14.2857%; height: 50px; line-height: 50px; font-size: 15px; font-weight: 600; border-radius: 12px; }
    .hc-calendar-inline .flatpickr-day.flatpickr-disabled { color: #cbd5e1; }
    .flatpickr-day.cuti-off { color: #fff; background: #7f1d1d; border-color: #7f1d1d; }
    .flatpickr-day.cuti-holiday { color: #fff; background: #dc2626; border-color: #dc2626; font-weight: 700; }
    .flatpickr-day.cuti-off.prevMonthDay, .flatpickr-day.cuti-off.nextMonthDay,
    .flatpickr-day.cuti-holiday.prevMonthDay, .flatpickr-day.cuti-holiday.nextMonthDay { opacity: .45; }
    .flatpickr-day.cuti-off.inRange, .flatpickr-day.cuti-holiday.inRange { text-decoration: line-through; box-shadow: none; }
    .flatpickr-day.cuti-off.flatpickr-disabled, .flatpickr-day.cuti-holiday.flatpickr-disabled { opacity: .35; }
    .hc-cal-legend { display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; margin-top: 10px; font-size: 11.5px; color: var(--hd-muted, #64748b); }
    .hc-cal-legend span::before { content: ''; display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
    .hc-cal-legend .l-off::before { background: #7f1d1d; }
    .hc-cal-legend .l-hol::before { background: #dc2626; }
    .hc-cal-legend .l-sel::before { background: #2563eb; }
    .hc-search { position: relative; margin-bottom: 12px; }
    .hc-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--hd-muted, #64748b); }
    .hc-search input { padding-left: 40px; border-radius: 14px; }
    .hc-type .cut.max { background: #eef2ff; color: #4338ca; }
    .hc-calc { margin-top: 14px; border-radius: 16px; padding: 14px 16px; background: #f8fafc; }
    .hc-calc .big { font-size: 15px; font-weight: 700; color: var(--hd-text, #0f172a); }
    .hc-calc .small { font-size: 12.5px; color: var(--hd-muted, #64748b); }
    .hc-calc.err { background: #fef2f2; }
    .hc-calc.err .big { color: #b91c1c; }
    .hc-sum { border-radius: 16px; background: #f8fafc; padding: 14px 16px; margin-bottom: 14px; }
    .hc-sum .row-i { display: flex; justify-content: space-between; gap: 12px; font-size: 13px; padding: 4px 0; }
    .hc-sum .row-i span:first-child { color: var(--hd-muted, #64748b); }
    .hc-sum .row-i span:last-child { font-weight: 600; color: var(--hd-text, #0f172a); text-align: right; }
    .hc-field-err { color: #dc2626; font-size: 12px; margin-top: 4px; min-height: 0; }

    @media (max-width: 767px) {
        #hcDetail .modal-dialog { margin: 0; max-width: 100% !important; width: 100%; min-height: 100%; display: flex; align-items: flex-end; }
        #hcDetail .modal-content { border-radius: 24px 24px 0 0 !important; max-height: 62vh; width: 100%; }
        #hcDetail .modal-body { overflow-y: auto; }
        #hcDetail.fade .modal-dialog { transform: translateY(100%); transition: transform .28s ease-out; }
        #hcDetail.show .modal-dialog { transform: none; }
        #hcDetail .modal-content::before { content: ''; display: block; width: 44px; height: 5px; border-radius: 999px; background: #cbd5e1; margin: 10px auto 0; }
    }
    [data-bs-theme="dark"] .hc-calc, [data-bs-theme="dark"] .hc-sum, [data-bs-theme="dark"] .hc-picked { background: rgba(255, 255, 255, .04); }

    @media (max-width: 991px) {
        .hc-saldo { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .hc-total { grid-column: 1 / -1; order: -1; flex-direction: row; align-items: center; gap: 16px; }
        .hc-total .tag { white-space: nowrap; }
        .hc-total .hint { text-align: right; max-width: 240px; }
        .hc-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 575px) {
        .hc-head h1 { font-size: 19px; }
        .hc-head .hc-btn { padding: 9px 14px !important; font-size: 13px; }
        .hc-saldo { gap: 10px; }
        .hc-period { padding: 14px; border-radius: 16px; }
        .hc-period .num { font-size: 26px; }
        .hc-total { padding: 14px 16px; border-radius: 16px; }
        .hc-total .num { font-size: 28px; }
        .hc-total .hint { font-size: 11px; }
        .hc-period .tag { font-size: 10.5px; }
        .hc-card { padding: 16px; border-radius: 18px; }
        .hc-day { border-radius: 10px; font-size: 12.5px; }
        .hc-type { flex-wrap: wrap; row-gap: 8px; }
        .hc-type .body { flex-basis: calc(100% - 60px); }
        .hc-type > .d-flex { margin-left: 56px !important; }
        .hc-type .cut { margin-left: 0; }
        #hcShowOthers .cut { display: none; }
        .hc-others { max-height: none; }
    }
</style>
@endpush

@section('content')
<div class="hc-wrap">
    <div class="hc-head">
        <div>
            <h1>Cuti</h1>
            <p>Hari kerja kamu: <b>{{ $workDaysLabel }}</b>. Libur &amp; tanggal merah tidak memotong saldo.</p>
        </div>
        <button type="button" class="btn btn-primary hc-btn" id="hcOpenWizard">
            <i class="fas fa-plus me-1"></i> Ajukan Cuti
        </button>
    </div>

    <div class="hc-saldo" id="hcSaldo">
        <div class="hc-period"><div class="tag">Memuat saldo…</div><div class="num">–</div></div>
        <div class="hc-period"><div class="tag">&nbsp;</div><div class="num">–</div></div>
        <div class="hc-total"><div class="tag">Total sisa cuti</div><div class="num">–</div></div>
    </div>

    <div class="hc-grid">
        <div class="hc-card">
            <div class="hc-cal-head">
                <button type="button" class="nav-btn" data-month-step="-1" aria-label="Bulan sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <div class="text-center">
                    <div class="hc-title" id="hcMonth">&nbsp;</div>
                    <div class="hc-sub">Kalender cuti</div>
                </div>
                <button type="button" class="nav-btn" data-month-step="1" aria-label="Bulan berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <div class="hc-cal" id="hcCal"></div>
            <div class="hc-legend">
                <span class="l-app">Cuti disetujui</span>
                <span class="l-pen">Menunggu</span>
                <span class="l-hol">Tanggal merah</span>
                <span class="l-off">Libur kamu</span>
            </div>
            <div class="hc-cal-note" id="hcCalNote"></div>
        </div>

        <div class="hc-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="hc-title">Riwayat Pengajuan</div>
                    <div class="hc-sub">Klik untuk melihat detail</div>
                </div>
                <a href="{{ route('manage-pengajuancuti.index', ['tampilan' => 'lama']) }}" class="hc-sub text-decoration-underline">Tampilan tabel</a>
            </div>
            <div class="hc-cal-head mt-4 mb-0">
                <button type="button" class="nav-btn" data-month-step="-1" aria-label="Riwayat bulan sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <div class="hc-title" id="hcListMonth">&nbsp;</div>
                <button type="button" class="nav-btn" data-month-step="1" aria-label="Riwayat bulan berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <div class="hc-chips" id="hcChips">
                <button type="button" class="hc-chip active" data-status="">Semua<span class="n" data-count="all"></span></button>
                <button type="button" class="hc-chip" data-status="pending">Menunggu<span class="n" data-count="pending"></span></button>
                <button type="button" class="hc-chip" data-status="approved">Disetujui<span class="n" data-count="approved"></span></button>
                <button type="button" class="hc-chip" data-status="reject">Ditolak<span class="n" data-count="reject"></span></button>
            </div>
            <ul class="hc-list" id="hcList"><li class="hc-empty">Memuat riwayat…</li></ul>
            <div class="hc-sub mt-3 d-none" id="hcElsewhere"></div>
        </div>
    </div>
</div>

{{-- Wizard ajukan cuti --}}
<div class="modal fade" id="hcWizard" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down" style="max-width: 600px;">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h2 class="fw-bold mb-0" style="font-size: 19px;" id="hcWizTitle">Ajukan Cuti</h2>
                    <div class="hc-sub" id="hcWizSub">Langkah 1 dari 3 · Pilih jenis cuti</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-4">
                <div class="hc-steps"><div class="on"></div><div></div><div></div></div>

                {{-- Langkah 1: jenis --}}
                <div data-step="1">
                    <div id="hcTypeMain"></div>
                    <div id="hcTypeOthers" class="d-none">
                        <button type="button" class="hc-back" id="hcOthersBack"><i class="fas fa-arrow-left me-1"></i> Kembali</button>
                        <div class="hc-search"><i class="fas fa-search"></i><input type="search" id="hcOthersSearch" class="form-control form-control-solid" placeholder="Cari jenis cuti, mis. menikah, duka, haji" autocomplete="off"></div>
                        <div class="hc-others" id="hcOthersList"></div>
                    </div>
                </div>

                {{-- Langkah 2: tanggal --}}
                <div data-step="2" class="d-none">
                    <div class="hc-picked"><i class="fas fa-suitcase text-primary"></i><div>Jenis: <b id="hcPickedType"></b></div></div>
                    <div class="hc-sub mb-2" id="hcDateHint"></div>
                    <div class="hc-calendar-inline"><input type="text" id="hcRange" class="d-none"></div>
                    <div class="hc-cal-legend"><span class="l-sel">Dipilih</span><span class="l-off">Libur kamu</span><span class="l-hol">Tanggal merah</span></div>
                    <div class="hc-calc d-none" id="hcCalc"></div>
                </div>

                {{-- Langkah 3: detail & ringkasan --}}
                <div data-step="3" class="d-none">
                    <div class="hc-sum" id="hcSummary"></div>
                    <div class="mb-4" id="hcReasonWrap">
                        <label class="form-label fw-semibold required" for="hcReason">Alasan cuti</label>
                        <textarea id="hcReason" class="form-control form-control-solid" rows="3" maxlength="255" placeholder="Contoh: acara keluarga di luar kota"></textarea>
                        <div class="hc-field-err" id="hcReasonErr"></div>
                    </div>
                    <div class="mb-2 d-none" id="hcInviteWrap">
                        <label class="form-label fw-semibold required" for="hcInvite">Undangan pernikahan</label>
                        <input type="file" id="hcInvite" class="form-control form-control-solid" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, JPG, atau PNG, maksimal 2 MB.</div>
                        <div class="hc-field-err" id="hcInviteErr"></div>
                    </div>
                    <div class="hc-field-err" id="hcSubmitErr"></div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light hc-btn d-none" id="hcPrevStep">Kembali</button>
                <button type="button" class="btn btn-primary hc-btn ms-auto" id="hcNextStep" disabled>Lanjut</button>
            </div>
        </div>
    </div>
</div>

{{-- Detail pengajuan --}}
<div class="modal fade" id="hcDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content" style="border-radius: 22px;">
            <div class="modal-header border-0 pb-0">
                <h2 class="fw-bold mb-0" style="font-size: 18px;" id="hcDetailTitle">Detail Cuti</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="hcDetailBody"></div>
            <div class="modal-footer border-0 pt-0" id="hcDetailFoot"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const URLS = {
        ringkasan: "{{ route('manage-pengajuancuti.ringkasan') }}",
        riwayat: "{{ route('manage-pengajuancuti.riwayat') }}",
        store: "{{ route('manage-pengajuancuti.store') }}",
        hapus: "{{ route('manage-pengajuancuti.deleteByReferensi') }}",
        bundle: "{{ route('manage-pengajuancuti.checkBundlePending') }}",
    };
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const CALENDAR_DAY_IDS = @json($calendarDayLeaveIds).map(Number);
    const ANNUAL_ID = 2, HALF_ID = 3;

    const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const HARI_S = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const BULAN_S = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const FP_ID = {
        weekdays: { shorthand: HARI_S, longhand: HARI },
        months: { shorthand: BULAN_S, longhand: BULAN },
        firstDayOfWeek: 1, rangeSeparator: ' – ', weekAbbreviation: 'Mg',
        scrollTitle: 'Gulir untuk menambah', toggleTitle: 'Klik untuk mengganti',
    };

    let cfg = { types: [], holidays: {}, work_days: [1, 2, 3, 4, 5], balance: { cards: [] } };
    let items = [];
    let filter = '';
    let viewMonth = new Date(); viewMonth.setDate(1);

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const pad = n => String(n).padStart(2, '0');
    const ymd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    const parse = s => { const [y, m, d] = String(s).slice(0, 10).split('-').map(Number); return new Date(y, m - 1, d); };
    const fmt = s => { const d = parse(s); return `${d.getDate()} ${BULAN_S[d.getMonth()]} ${d.getFullYear()}`; };
    const fmtRange = (a, b) => a === b ? fmt(a) : `${fmt(a)} – ${fmt(b)}`;
    const num = v => String(Math.round(Number(v) * 10) / 10).replace('.', ',');
    const STATUS = { pending: 'Menunggu', approved: 'Disetujui', reject: 'Ditolak' };

    function offReason(d, typeId) {
        if (typeId && CALENDAR_DAY_IDS.includes(Number(typeId))) return null;
        const key = ymd(d);
        if (cfg.holidays && cfg.holidays[key]) return cfg.holidays[key];
        const iso = d.getDay() === 0 ? 7 : d.getDay();
        return cfg.work_days.includes(iso) ? null : 'Libur ' + HARI[d.getDay()];
    }

    // ================= SALDO =================
    function renderSaldo() {
        const b = cfg.balance || {};
        const cards = (b.cards || []).filter(c => c.periode_cuti_id);
        const label = { rollover: 'Sisa tahun lalu', aktif: 'Periode berjalan', upcoming: 'Periode berikutnya' };
        let html = '';
        if (!b.enabled) {
            html = `<div class="hc-period" style="grid-column: 1 / -1;"><div class="tag">Saldo cuti</div><div class="hc-sub mt-2">Saldo cuti belum tersedia. Hubungi HR bila data kontrak atau tanggal mulai cuti belum diisi.</div></div>`;
        } else {
            cards.forEach(c => {
                const minus = Number(c.sisa_cuti) < 0;
                const exp = c.expired_cuti_end ? `<div class="exp">Berlaku s/d ${fmt(c.expired_cuti_end)}</div>` : '';
                const jatah = Number(c.jatah_berjalan) + Number(c.additional_cuti || 0) + Number(c.balance_cuti || 0);
                html += `<div class="hc-period ${minus ? 'is-minus' : ''}">
                    <div class="tag">${esc(label[c.kind] || 'Periode')} · ${esc(c.periode_tahun || '')}</div>
                    <div class="num">${num(c.sisa_cuti)} <small>hari</small></div>
                    <div class="meta"><span>Jatah <b>${num(jatah)}</b></span><span>Terpakai <b>${num(c.cuti_terpakai)}</b></span></div>
                    ${c.kind === 'upcoming' ? '<div class="exp" style="background:#eef2ff;color:#4338ca">Belum aktif</div>' : exp}
                </div>`;
            });
            html += `<div class="hc-total">
                <div><div class="tag">Total sisa cuti</div><div class="num">${num(b.total_sisa_cuti || 0)} <small>hari</small></div></div>
                <div class="hint">Cuti tahunan memakai sisa tahun lalu lebih dulu.</div>
            </div>`;
        }
        document.getElementById('hcSaldo').innerHTML = html;
    }

    // ================= KALENDER BULANAN =================
    function dayStatusMap() {
        const map = {};
        items.forEach(it => {
            if (it.status === 'reject') return;
            (it.segments || []).forEach(seg => {
                for (let d = parse(seg.start_date); d <= parse(seg.end_date); d.setDate(d.getDate() + 1)) {
                    const k = ymd(d);
                    if (!map[k] || it.status === 'approved') map[k] = it;
                }
            });
        });
        return map;
    }

    function renderCalendar() {
        const y = viewMonth.getFullYear(), m = viewMonth.getMonth();
        document.getElementById('hcMonth').textContent = `${BULAN[m]} ${y}`;
        const leave = dayStatusMap();
        const today = ymd(new Date());
        let html = HARI_S.slice(1).concat(HARI_S[0]).map(h => `<div class="dow">${h}</div>`).join('');
        const first = new Date(y, m, 1);
        const lead = (first.getDay() + 6) % 7;
        for (let i = 0; i < lead; i++) html += '<div class="hc-day out"></div>';
        const days = new Date(y, m + 1, 0).getDate();
        for (let i = 1; i <= days; i++) {
            const d = new Date(y, m, i), k = ymd(d);
            const cls = ['hc-day'];
            const it = leave[k];
            const hol = cfg.holidays && cfg.holidays[k];
            if (it) cls.push(it.status === 'approved' ? 'approved' : 'pending');
            else if (hol) cls.push('holiday');
            else if (offReason(d)) cls.push('off');
            if (k === today) cls.push('today');
            const info = it || hol;
            if (info) cls.push('has-info');
            html += `<div class="${cls.join(' ')}" data-date="${k}">${i}${it || hol ? '<span class="dot"></span>' : ''}</div>`;
        }
        const cal = document.getElementById('hcCal');
        cal.innerHTML = html;
        document.getElementById('hcCalNote').textContent = '';
        cal.querySelectorAll('.has-info').forEach(el => el.addEventListener('click', () => {
            const k = el.dataset.date, it = leave[k], hol = cfg.holidays[k];
            const note = document.getElementById('hcCalNote');
            if (it) {
                note.innerHTML = `<b>${fmt(k)}</b> · ${esc(it.kategori_cuti)} (${STATUS[it.status] || it.status}) · <a href="#" class="hc-open">lihat detail</a>`;
                note.querySelector('.hc-open').addEventListener('click', e => { e.preventDefault(); openDetail(it); });
            } else {
                note.innerHTML = `<b>${fmt(k)}</b> · <span class="text-danger">${esc(hol)}</span>`;
            }
        }));
    }
    // Kalender & riwayat selalu menampilkan bulan yang sama.
    function showMonth(d) {
        viewMonth = new Date(d.getFullYear(), d.getMonth(), 1);
        items = [];
        renderCalendar();
        loadRiwayat();
    }
    document.querySelectorAll('[data-month-step]').forEach(btn => btn.addEventListener('click', () =>
        showMonth(new Date(viewMonth.getFullYear(), viewMonth.getMonth() + Number(btn.dataset.monthStep), 1))));

    // ================= RIWAYAT =================
    function renderList() {
        const list = document.getElementById('hcList');
        const shown = items.filter(it => !filter || it.status === filter);
        if (!shown.length) {
            list.innerHTML = `<li class="hc-empty">${filter ? 'Tidak ada pengajuan dengan status ini di bulan ini.' : 'Tidak ada pengajuan cuti di bulan ini.'}</li>`;
            return;
        }
        list.innerHTML = shown.map((it, i) => `
            <li class="hc-item" data-i="${items.indexOf(it)}">
                <div class="ic"><i class="fas ${it.is_half_day ? 'fa-adjust' : 'fa-umbrella-beach'}"></i></div>
                <div class="body">
                    <div class="t text-truncate">${esc(it.kategori_cuti)}</div>
                    <div class="d">${fmtRange(it.start_date, it.end_date)} · ${num(it.total_hari)} hari</div>
                </div>
                <span class="hc-status ${esc(it.status)}">${STATUS[it.status] || esc(it.status)}</span>
            </li>`).join('');
        list.querySelectorAll('.hc-item').forEach(el => el.addEventListener('click', () => openDetail(items[el.dataset.i])));
    }
    document.querySelectorAll('#hcChips .hc-chip').forEach(btn => btn.addEventListener('click', () => {
        document.querySelectorAll('#hcChips .hc-chip').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        filter = btn.dataset.status;
        renderList();
    }));

    function openDetail(it) {
        document.getElementById('hcDetailTitle').textContent = it.kategori_cuti;
        const segs = (it.segments || []).map(s => `<div class="row-i"><span>${fmtRange(s.start_date, s.end_date)}</span><span>${esc(s.cuti_dipakai || '–')}</span></div>`).join('');
        document.getElementById('hcDetailBody').innerHTML = `
            <div class="mb-3"><span class="hc-status ${esc(it.status)}">${STATUS[it.status] || esc(it.status)}</span></div>
            <div class="hc-sum">
                <div class="row-i"><span>Tanggal</span><span>${fmtRange(it.start_date, it.end_date)}</span></div>
                <div class="row-i"><span>Jumlah</span><span>${num(it.total_hari)} hari</span></div>
                ${it.alasan_cuti ? `<div class="row-i"><span>Alasan</span><span>${esc(it.alasan_cuti)}</span></div>` : ''}
                ${it.atasan_name ? `<div class="row-i"><span>Atasan</span><span>${esc(it.atasan_name)}</span></div>` : ''}
                ${it.note_approval ? `<div class="row-i"><span>Catatan</span><span>${esc(it.note_approval)}</span></div>` : ''}
                ${it.invitation_url ? `<div class="row-i"><span>Undangan</span><span><a href="${esc(it.invitation_url)}" target="_blank" rel="noopener">Lihat file</a></span></div>` : ''}
            </div>
            ${segs ? `<div class="hc-sub mb-1">Hari yang tercatat (libur & tanggal merah tidak dihitung)</div><div class="hc-sum">${segs}</div>` : ''}`;
        const canCancel = it.status === 'pending' && !String(it.referensi_id).startsWith('single-');
        document.getElementById('hcDetailFoot').innerHTML = canCancel
            ? `<button type="button" class="btn btn-light-danger hc-btn w-100" id="hcCancel">Batalkan pengajuan</button>` : '';
        if (canCancel) document.getElementById('hcCancel').addEventListener('click', () => cancelLeave(it));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('hcDetail')).show();
    }

    function cancelLeave(it) {
        Swal.fire({
            title: 'Batalkan pengajuan?',
            text: `${it.kategori_cuti}, ${fmtRange(it.start_date, it.end_date)}. Pengajuan yang dibatalkan dihapus dan tidak bisa dikembalikan.`,
            icon: 'warning', showCancelButton: true,
            confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak', confirmButtonColor: '#dc2626',
        }).then(r => {
            if (!r.isConfirmed) return;
            $.post(URLS.hapus, { _token: CSRF, referensi_id: it.referensi_id })
                .done(res => {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('hcDetail')).hide();
                    Swal.fire({ icon: 'success', title: 'Pengajuan dibatalkan', timer: 1600, showConfirmButton: false });
                    loadAll();
                })
                .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Pengajuan tidak bisa dibatalkan.', 'error'));
        });
    }

    // ================= MUAT DATA =================
    function loadAll() {
        $.get(URLS.ringkasan).done(res => {
            cfg = Object.assign(cfg, res.data || {});
            cfg.work_days = (cfg.work_days || [1, 2, 3, 4, 5]).map(Number);
            if (Array.isArray(cfg.holidays)) cfg.holidays = {};
            renderSaldo(); renderCalendar();
        }).fail(() => {
            document.getElementById('hcSaldo').innerHTML = '<div class="hc-period" style="grid-column:1/-1"><div class="hc-sub">Saldo gagal dimuat. Muat ulang halaman.</div></div>';
        });
        loadRiwayat();
    }

    let riwayatSeq = 0;
    function loadRiwayat() {
        const seq = ++riwayatSeq; // abaikan jawaban lama bila bulan diganti cepat
        const month = `${viewMonth.getFullYear()}-${pad(viewMonth.getMonth() + 1)}`;
        const other = document.getElementById('hcElsewhere');
        document.getElementById('hcListMonth').textContent = `${BULAN[viewMonth.getMonth()]} ${viewMonth.getFullYear()}`;
        document.getElementById('hcList').innerHTML = '<li class="hc-empty">Memuat riwayat…</li>';
        document.querySelectorAll('#hcChips [data-count]').forEach(el => { el.textContent = ''; });
        other.classList.add('d-none');
        $.get(URLS.riwayat, { page: 1, per_page: 50, month }).done(res => {
            if (seq !== riwayatSeq) return;
            items = (res.data && res.data.items) || [];
            const counts = (res.data && res.data.meta && res.data.meta.counts) || {};
            document.querySelectorAll('#hcChips [data-count]').forEach(el => {
                const n = counts[el.dataset.count]; el.textContent = n ? ` ${n}` : '';
            });
            renderList(); renderCalendar();
            const pe = (res.data && res.data.meta && res.data.meta.pending_elsewhere) || {};
            if (pe.count) {
                other.innerHTML = `${pe.count} pengajuan lain masih menunggu di bulan lain · <a href="#">lihat</a>`;
                other.querySelector('a').addEventListener('click', e => { e.preventDefault(); showMonth(parse(pe.month + '-01')); });
                other.classList.remove('d-none');
            }
        }).fail(() => { if (seq === riwayatSeq) document.getElementById('hcList').innerHTML = '<li class="hc-empty">Riwayat gagal dimuat.</li>'; });
    }

    // ================= WIZARD AJUKAN =================
    const wiz = { step: 1, type: null, start: null, end: null, plan: null };
    let picker = null;

    function cutLabel(t) {
        if (t.fixed_days) return { text: `${t.fixed_days} hari kalender`, saldo: false };
        if (!t.potong_saldo) return { text: 'Tidak potong saldo', saldo: false };
        return { text: t.is_half_day ? 'Potong ½ hari' : 'Potong 1 hari', saldo: true };
    }
    function maxLabel(t) {
        return t.max_hari && !t.fixed_days ? `<span class="cut max">Maks ${t.max_hari} hari</span>` : '';
    }
    function typeButton(t, icon, title, desc) {
        const c = cutLabel(t);
        return `<button type="button" class="hc-type" data-type="${t.id}">
            <span class="ic"><i class="fas ${icon}"></i></span>
            <span class="body"><span class="t d-block">${esc(title || t.kategori_cuti)}</span><span class="d d-block">${esc(desc || t.deskripsi || '')}</span></span>
            <span class="d-flex flex-wrap gap-1 ms-auto justify-content-end">${maxLabel(t)}<span class="cut ${c.saldo ? 'saldo' : ''}">${c.text}</span></span>
        </button>`;
    }
    function renderTypes() {
        const types = cfg.types || [];
        const annual = types.find(t => Number(t.id) === ANNUAL_ID);
        const half = types.find(t => Number(t.id) === HALF_ID);
        const others = types.filter(t => ![ANNUAL_ID, HALF_ID].includes(Number(t.id)));
        let main = '';
        if (annual) main += typeButton(annual, 'fa-umbrella-beach', 'Cuti Tahunan', 'Dipotong 1 hari dari saldo per hari kerja');
        if (half) main += typeButton(half, 'fa-adjust', 'Cuti ½ Hari', 'Dipotong 0,5 hari, untuk 1 tanggal');
        if (others.length) {
            main += `<button type="button" class="hc-type" id="hcShowOthers">
                <span class="ic"><i class="fas fa-th-large"></i></span>
                <span><span class="t d-block">Cuti Lainnya</span><span class="d d-block">Menikah, melahirkan, duka, dan lainnya (${others.length} jenis)</span></span>
                <span class="cut"><i class="fas fa-chevron-right"></i></span>
            </button>`;
        }
        document.getElementById('hcTypeMain').innerHTML = main;
        document.getElementById('hcOthersList').innerHTML = others.map(t => typeButton(t, 'fa-calendar-check')).join('')
            + '<div class="hc-empty d-none" id="hcOthersEmpty">Jenis cuti tidak ditemukan.</div>';
        document.getElementById('hcOthersSearch').value = '';
        document.querySelectorAll('#hcWizard [data-type]').forEach(b => b.addEventListener('click', () => pickType(Number(b.dataset.type))));
        const more = document.getElementById('hcShowOthers');
        if (more) more.addEventListener('click', () => toggleOthers(true));
    }
    document.getElementById('hcOthersSearch').addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        let shown = 0;
        document.querySelectorAll('#hcOthersList .hc-type').forEach(b => {
            const hit = !q || b.textContent.toLowerCase().includes(q);
            b.classList.toggle('d-none', !hit);
            if (hit) shown++;
        });
        document.getElementById('hcOthersEmpty').classList.toggle('d-none', shown > 0);
    });
    function toggleOthers(show) {
        document.getElementById('hcTypeMain').classList.toggle('d-none', show);
        document.getElementById('hcTypeOthers').classList.toggle('d-none', !show);
        if (show) setTimeout(() => document.getElementById('hcOthersSearch').focus(), 50);
    }
    document.getElementById('hcOthersBack').addEventListener('click', () => toggleOthers(false));

    function pickType(id) {
        wiz.type = (cfg.types || []).find(t => Number(t.id) === id);
        wiz.start = wiz.end = null; wiz.plan = null;
        document.querySelectorAll('#hcWizard .hc-type').forEach(b => b.classList.toggle('selected', Number(b.dataset.type) === id));
        goStep(2);
    }

    function setupPicker() {
        const t = wiz.type;
        const single = t.is_half_day || !!t.fixed_days;
        if (picker) picker.destroy();
        document.getElementById('hcPickedType').textContent = t.kategori_cuti;
        document.getElementById('hcDateHint').textContent = t.fixed_days
            ? `Pilih tanggal mulai. Tanggal selesai otomatis ${t.fixed_days} hari kalender.`
            : (t.is_half_day ? 'Pilih 1 tanggal kerja.' : 'Klik tanggal mulai, lalu tanggal selesai. Hari libur & tanggal merah di tengah tidak dihitung.'
                + (t.max_hari ? ` Maksimal ${t.max_hari} hari kerja.` : ''));
        picker = flatpickr('#hcRange', {
            inline: true, mode: single ? 'single' : 'range', dateFormat: 'Y-m-d', locale: FP_ID,
            onDayCreate: (a, b, fp, el) => {
                const reason = offReason(el.dateObj, t.id);
                if (!reason) return;
                el.classList.add(cfg.holidays[ymd(el.dateObj)] ? 'cuti-holiday' : 'cuti-off');
                el.title = reason;
            },
            onChange: sel => { limitRange(sel); calc(sel); },
        });
        calc([]);
    }

    // Jenis cuti berbatas (mis. Menikah 3 hari): setelah tanggal mulai dipilih, tanggal setelah
    // hari kerja ke-N tidak bisa dipilih. Libur & tanggal merah tidak ikut dihitung.
    function limitRange(sel) {
        const t = wiz.type;
        if (!t.max_hari || t.fixed_days || picker.config.mode !== 'range') return;
        if (sel.length === 1) {
            const d = new Date(sel[0]);
            let count = offReason(d, t.id) ? 0 : 1;
            for (let guard = 0; count < t.max_hari && guard < 400; guard++) {
                d.setDate(d.getDate() + 1);
                if (!offReason(d, t.id)) count++;
            }
            picker.set('maxDate', d);
        } else if (picker.config.maxDate) {
            picker.set('maxDate', null);
        }
    }

    function calc(sel) {
        const t = wiz.type, box = document.getElementById('hcCalc');
        wiz.start = wiz.end = null; wiz.plan = null;
        document.getElementById('hcNextStep').disabled = true;
        if (!sel.length) { box.classList.add('d-none'); return; }
        let start = sel[0], end = sel[1] || null;
        if (t.fixed_days) { end = new Date(start); end.setDate(end.getDate() + t.fixed_days - 1); }
        else if (picker.config.mode === 'single') end = start;
        box.classList.remove('d-none', 'err');
        if (!end) { box.innerHTML = `<div class="small">Mulai ${fmt(ymd(start))}. Sekarang pilih tanggal selesai.</div>`; return; }

        const sOff = offReason(start, t.id), eOff = offReason(end, t.id);
        if (sOff || eOff) {
            box.classList.add('err');
            box.innerHTML = `<div class="big">${sOff ? 'Tanggal mulai' : 'Tanggal selesai'} jatuh pada hari libur</div><div class="small">${esc(sOff || eOff)}. Pilih hari kerja.</div>`;
            return;
        }
        let kerja = 0, total = 0; const skipped = [];
        for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
            total++;
            const r = offReason(d, t.id);
            if (r) skipped.push(`${d.getDate()} ${BULAN_S[d.getMonth()]} (${r})`); else kerja++;
        }
        if (t.max_hari && !t.fixed_days && kerja > t.max_hari) {
            box.classList.add('err');
            box.innerHTML = `<div class="big">Maksimal ${t.max_hari} hari kerja</div><div class="small">${esc(t.kategori_cuti)} hanya bisa diambil ${t.max_hari} hari kerja per pengajuan. Kamu memilih ${kerja} hari kerja.</div>`;
            return;
        }
        const potong = t.is_half_day ? kerja * 0.5 : kerja;
        wiz.start = ymd(start); wiz.end = ymd(end);
        wiz.plan = { total, kerja, potong, skipped };
        let main;
        if (t.fixed_days) main = `${total} hari kalender · ${fmtRange(wiz.start, wiz.end)}`;
        else if (t.potong_saldo) main = `${num(potong)} hari dipotong dari saldo`;
        else main = `${kerja} hari kerja` + (t.max_hari ? ` dari maksimal ${t.max_hari}` : '');
        box.innerHTML = `<div class="big">${main}</div>
            <div class="small">${fmtRange(wiz.start, wiz.end)} · ${total} hari dipilih</div>
            ${skipped.length ? `<div class="small mt-1">Tidak dihitung: ${esc(skipped.join(', '))}</div>` : ''}`;
        document.getElementById('hcNextStep').disabled = false;
    }

    function renderSummary() {
        const t = wiz.type, p = wiz.plan;
        const saldo = Number((cfg.balance || {}).total_sisa_cuti || 0);
        let rows = `
            <div class="row-i"><span>Jenis</span><span>${esc(t.kategori_cuti)}</span></div>
            <div class="row-i"><span>Tanggal</span><span>${fmtRange(wiz.start, wiz.end)}</span></div>`;
        if (t.potong_saldo && !t.fixed_days) {
            rows += `<div class="row-i"><span>Dipotong</span><span>${num(p.potong)} hari</span></div>
                <div class="row-i"><span>Sisa saldo saat ini</span><span>${num(saldo)} hari</span></div>`;
            if (saldo - p.potong < 0) rows += `<div class="small text-danger mt-2">Saldo kamu akan minus. Pengajuan tetap bisa dikirim dan dicatat sebagai cuti minus.</div>`;
        } else {
            rows += `<div class="row-i"><span>Jumlah</span><span>${t.fixed_days ? p.total + ' hari kalender' : p.kerja + ' hari kerja'}</span></div>
                <div class="row-i"><span>Saldo cuti</span><span>Tidak dipotong</span></div>`;
        }
        document.getElementById('hcSummary').innerHTML = rows;
        document.getElementById('hcReasonWrap').classList.toggle('d-none', !t.needs_reason);
        document.getElementById('hcInviteWrap').classList.toggle('d-none', !t.needs_invitation);
        ['hcReasonErr', 'hcInviteErr', 'hcSubmitErr'].forEach(id => document.getElementById(id).textContent = '');
    }

    function goStep(n) {
        wiz.step = n;
        document.querySelectorAll('#hcWizard [data-step]').forEach(el => el.classList.toggle('d-none', Number(el.dataset.step) !== n));
        document.querySelectorAll('#hcWizard .hc-steps div').forEach((el, i) => el.classList.toggle('on', i < n));
        const sub = ['Pilih jenis cuti', 'Pilih tanggal', 'Periksa & kirim'][n - 1];
        document.getElementById('hcWizSub').textContent = `Langkah ${n} dari 3 · ${sub}`;
        document.getElementById('hcPrevStep').classList.toggle('d-none', n === 1);
        const next = document.getElementById('hcNextStep');
        next.classList.toggle('d-none', n === 1);
        next.textContent = n === 3 ? 'Kirim Pengajuan' : 'Lanjut';
        if (n === 2) setupPicker();
        if (n === 3) { renderSummary(); next.disabled = false; }
    }
    document.getElementById('hcPrevStep').addEventListener('click', () => goStep(wiz.step - 1));
    document.getElementById('hcNextStep').addEventListener('click', () => (wiz.step === 2 ? goStep(3) : submit()));

    function submit() {
        const t = wiz.type, btn = document.getElementById('hcNextStep');
        const reason = document.getElementById('hcReason').value.trim();
        const file = document.getElementById('hcInvite').files[0];
        let bad = false;
        if (t.needs_reason && !reason) { document.getElementById('hcReasonErr').textContent = 'Alasan cuti wajib diisi.'; bad = true; }
        if (t.needs_invitation && !file) { document.getElementById('hcInviteErr').textContent = 'Undangan pernikahan wajib diunggah.'; bad = true; }
        if (file && file.size > 2 * 1024 * 1024) { document.getElementById('hcInviteErr').textContent = 'Ukuran file maksimal 2 MB.'; bad = true; }
        if (bad) return;

        const fd = new FormData();
        fd.append('cuti_id', t.id);
        fd.append('start_date', wiz.start);
        fd.append('end_date', wiz.end);
        fd.append('alasan_cuti', t.needs_reason ? reason : t.kategori_cuti);
        if (t.needs_invitation && file) fd.append('undangan_nikah', file);

        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim…';
        $.ajax({ url: URLS.store, method: 'POST', data: fd, processData: false, contentType: false, headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } })
            .done(res => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('hcWizard')).hide();
                Swal.fire({ icon: 'success', title: 'Pengajuan terkirim', text: (res.message || '') + ' Menunggu persetujuan atasan.', confirmButtonText: 'Oke' });
                viewMonth = parse(wiz.start); viewMonth.setDate(1);
                loadAll();
            })
            .fail(xhr => {
                const j = xhr.responseJSON || {};
                const first = j.errors ? Object.values(j.errors)[0][0] : null;
                document.getElementById('hcSubmitErr').textContent = first || j.message || 'Pengajuan gagal dikirim. Coba lagi.';
            })
            .always(() => { btn.disabled = false; btn.textContent = 'Kirim Pengajuan'; });
    }

    document.getElementById('hcOpenWizard').addEventListener('click', () => {
        $.get(URLS.bundle).always(res => {
            if (res && res.has_bundle_pending) {
                Swal.fire({ icon: 'info', title: 'Masih ada pengajuan menunggu',
                    text: `Pengajuan ${res.start_date} – ${res.end_date} memakai sisa cuti tahun lalu dan tahun ini sekaligus. Tunggu disetujui atau batalkan dulu sebelum mengajukan lagi.`,
                    confirmButtonText: 'Mengerti' });
                return;
            }
            wiz.type = null; wiz.start = wiz.end = null; wiz.plan = null;
            document.getElementById('hcReason').value = '';
            document.getElementById('hcInvite').value = '';
            toggleOthers(false);
            renderTypes();
            goStep(1);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hcWizard')).show();
        });
    });

    loadAll();
})();
</script>
@endpush

{{-- Gaya bersama halaman Cuti & Sakit karyawan --}}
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

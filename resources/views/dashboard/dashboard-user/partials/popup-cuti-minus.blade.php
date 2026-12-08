{{-- =====================================================================
     resources/views/dashboard/dashboard-user/partials/popup-cuti-minus.blade.php
     - Muncul setiap kali user membuka dashboard selama saldo cuti < 0
       dan belum diseimbangkan ke 0 oleh HR.
     - Static backdrop: hanya bisa ditutup lewat tombol "Saya Mengerti".
===================================================================== --}}
@if(!empty($showPopupCutiMinus) && !empty($minusCutiAlerts) && $minusCutiAlerts->isNotEmpty())
@php
    $fmtAlertHari = fn($n) => rtrim(rtrim(number_format((float) $n, 1, '.', ''), '0'), '.');
@endphp

<style>
    #kt_modal_cuti_minus .cm-dialog {
        max-width: 460px;
    }
    #kt_modal_cuti_minus .cm-content {
        border: 0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.22);
    }
    #kt_modal_cuti_minus .cm-accent-bar {
        height: 4px;
        background: #dc2626;
    }
    #kt_modal_cuti_minus .cm-icon-wrap {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #fef2f2;
        color: #dc2626;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    #kt_modal_cuti_minus .cm-period-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
    }
    #kt_modal_cuti_minus .cm-num {
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.02em;
    }
    #kt_modal_cuti_minus .cm-divider {
        height: 1px;
        background: #e2e8f0;
        margin: 12px 0;
    }
    #kt_modal_cuti_minus .cm-note {
        border-left: 2px solid #cbd5e1;
        padding-left: 12px;
        color: #64748b;
        font-size: 12.5px;
        line-height: 1.55;
    }
    #kt_modal_cuti_minus .cm-btn-confirm {
        background: #0f172a;
        color: #ffffff;
        border: 0;
        border-radius: 10px;
        padding: 11px 20px;
        font-weight: 600;
        font-size: 13.5px;
        width: 100%;
        transition: background 0.15s ease;
    }
    #kt_modal_cuti_minus .cm-btn-confirm:hover {
        background: #1e293b;
        color: #ffffff;
    }
</style>

<div class="modal fade" id="kt_modal_cuti_minus" tabindex="-1" aria-hidden="true"
     data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered cm-dialog">
        <div class="modal-content cm-content">
            <div class="cm-accent-bar"></div>

            <div class="modal-body p-7">
                <div class="d-flex align-items-start gap-4 mb-6">
                    <div class="cm-icon-wrap flex-shrink-0">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 17px; letter-spacing: -0.01em;">
                            Saldo Cuti Minus
                        </h3>
                        <p class="mb-0" style="color: #64748b; font-size: 13px; line-height: 1.45;">
                            Penggunaan cuti Anda saat ini melebihi hak cuti yang tersedia.
                        </p>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3 mb-6">
                    @foreach($minusCutiAlerts as $alertItem)
                    <div class="cm-period-card">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <div>
                                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 600;">
                                    Periode
                                </div>
                                <div class="fw-bold" style="color: #0f172a; font-size: 15px;">
                                    {{ $alertItem->periode_tahun }}
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="cm-num fw-bold" style="color: #dc2626; font-size: 24px; line-height: 1;">
                                    {{ $fmtAlertHari($alertItem->sisa_cuti) }}
                                </span>
                                <span style="color: #dc2626; font-size: 13px; font-weight: 600;">hari</span>
                            </div>
                        </div>

                        <div class="cm-divider"></div>

                        <div class="row g-2">
                            <div class="col-3">
                                <div style="font-size: 11px; color: #64748b;">Jatah</div>
                                <div class="cm-num fw-semibold" style="font-size: 13px; color: #1e293b;">
                                    {{ $fmtAlertHari($alertItem->jatah_berjalan) }} hr
                                </div>
                            </div>
                            <div class="col-3">
                                <div style="font-size: 11px; color: #64748b;">Additional</div>
                                <div class="cm-num fw-semibold" style="font-size: 13px; color: {{ ((float) ($alertItem->additional_cuti ?? 0)) > 0 ? '#059669' : '#64748b' }};">
                                    {{ ((float) ($alertItem->additional_cuti ?? 0)) > 0 ? '+' . $fmtAlertHari($alertItem->additional_cuti) : '0' }} hr
                                </div>
                            </div>
                            <div class="col-3">
                                <div style="font-size: 11px; color: #64748b;">Terpakai</div>
                                <div class="cm-num fw-semibold" style="font-size: 13px; color: #1e293b;">
                                    {{ $fmtAlertHari($alertItem->cuti_terpakai) }} hr
                                </div>
                            </div>
                            <div class="col-3 text-end">
                                <div style="font-size: 11px; color: #64748b;">Balance</div>
                                <div class="cm-num fw-semibold" style="font-size: 13px; color: #1e293b;">
                                    {{ $fmtAlertHari($alertItem->balance_cuti) }} hr
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="cm-note mb-6">
                    Kelebihan penggunaan cuti akan diperhitungkan dalam proses penggajian (penyesuaian/potong gaji). Pemberitahuan ini akan berhenti muncul setelah HR menyelesaikan penyesuaian saldo Anda.
                </div>

                <button type="button" class="btn cm-btn-confirm" data-bs-dismiss="modal">
                    Saya Mengerti
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('kt_modal_cuti_minus');
    if (!modalEl || typeof bootstrap === 'undefined') return;
    setTimeout(function () {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }, 350);
});
</script>
@endpush
@endif

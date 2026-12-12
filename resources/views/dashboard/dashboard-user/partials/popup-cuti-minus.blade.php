{{-- =====================================================================
     Pemberitahuan saldo cuti minus (modal bawah, sama dengan app Haadhir).
     Muncul setiap buka dashboard selama saldo cuti < 0 dan belum
     diseimbangkan HR.
===================================================================== --}}
@if(!empty($showPopupCutiMinus) && !empty($minusCutiAlerts) && $minusCutiAlerts->isNotEmpty())
@php
    $fmtAlertHari = fn ($n) => rtrim(rtrim(number_format((float) $n, 1, '.', ''), '0'), '.');
    $firstMinus = $minusCutiAlerts->first();
@endphp

<div class="hd-bs" id="hdMinusRoot">
    <div class="hd-bs-backdrop"></div>
    <div class="hd-bs-sheet" role="dialog" aria-modal="true" aria-labelledby="hdMinusTitle">
        <div class="hd-bs-grab"></div>
        <div class="text-start">
            <span class="hd-minus-pill">Periode {{ $firstMinus->periode_tahun }}</span>
            <div class="hd-minus-title" id="hdMinusTitle">Saldo cuti minus {{ $fmtAlertHari(abs($firstMinus->sisa_cuti)) }} hari</div>
            <div class="hd-minus-sub">Pemakaian cutimu saat ini melebihi sisa jatah yang tersedia.</div>

            @foreach($minusCutiAlerts as $alertItem)
                @if(!$loop->first)
                    <span class="hd-minus-pill mt-4">Periode {{ $alertItem->periode_tahun }}</span>
                @endif
                <div class="hd-minus-rows">
                    <div class="r"><span>Jatah reguler berjalan</span><b>{{ $fmtAlertHari($alertItem->jatah_berjalan) }} hari</b></div>
                    <div class="r"><span>Additional</span><b style="color:#059669">{{ $fmtAlertHari($alertItem->additional_cuti ?? 0) }} hari</b></div>
                    <div class="r"><span>Cuti terpakai</span><b>{{ $fmtAlertHari($alertItem->cuti_terpakai) }} hari</b></div>
                    <div class="r"><span>Penyesuaian HR</span><b>{{ $fmtAlertHari($alertItem->balance_cuti) }} hari</b></div>
                    <div class="r total"><span>Sisa cuti saat ini</span><b>{{ $fmtAlertHari($alertItem->sisa_cuti) }} hari</b></div>
                </div>
            @endforeach

            <div class="hd-minus-note">
                Kelebihannya akan diperhitungkan di penggajian. Pemberitahuan ini berhenti muncul setelah HR menyesuaikan saldomu.
            </div>
        </div>
        <button type="button" class="hd-bs-btn" id="hdMinusOk">Oke, mengerti</button>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('hdMinusRoot');
    if (!root) return;
    const close = () => root.classList.remove('show');
    document.getElementById('hdMinusOk').addEventListener('click', close);
    root.querySelector('.hd-bs-backdrop').addEventListener('click', close);
    setTimeout(() => root.classList.add('show'), 350);
});
</script>
@endpush
@endif

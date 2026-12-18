{{-- =====================================================================
     Modal Bulk Balance Cuti Minus (HR Admin)
     Dipakai bersama oleh:
     - dashboard-admin/saldo-cuti/index.blade.php
     - dashboard-admin/balance-cuti/index.blade.php
===================================================================== --}}
<style>
    #kt_modal_bulk_balance_minus .bbm-content {
        border: 0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.18);
    }
    #kt_modal_bulk_balance_minus .bbm-header {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 20px 26px;
    }
    #kt_modal_bulk_balance_minus .bbm-body {
        padding: 22px 26px;
        background: #ffffff;
    }
    #kt_modal_bulk_balance_minus .bbm-footer {
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        padding: 16px 26px;
    }
    #kt_modal_bulk_balance_minus .bbm-input {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 13.5px;
        color: #0f172a;
    }
    #kt_modal_bulk_balance_minus .bbm-input:focus {
        background: #ffffff;
        border-color: #94a3b8;
        box-shadow: none;
    }
    #kt_modal_bulk_balance_minus .bbm-table-box {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    #kt_modal_bulk_balance_minus .bbm-table-scroll {
        max-height: 340px;
        overflow-y: auto;
    }
    #kt_modal_bulk_balance_minus .bbm-table thead th {
        background: #f8fafc;
        color: #64748b;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        border-bottom: 1px solid #e2e8f0;
        padding-top: 11px;
        padding-bottom: 11px;
    }
    #kt_modal_bulk_balance_minus .bbm-table tbody td {
        border-bottom: 1px solid #f1f5f9;
        padding-top: 12px;
        padding-bottom: 12px;
        font-size: 13px;
        font-variant-numeric: tabular-nums;
    }
    #kt_modal_bulk_balance_minus .bbm-table tbody tr:last-child td {
        border-bottom: 0;
    }
    #kt_modal_bulk_balance_minus .bbm-table tbody tr:hover {
        background: #f8fafc;
    }
    #kt_modal_bulk_balance_minus .bbm-pending-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 600;
        color: #b45309;
        background: #fef3c7;
        padding: 2px 8px;
        border-radius: 999px;
        margin-left: 6px;
    }
    #kt_modal_bulk_balance_minus .bbm-pending-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #d97706;
    }
    #kt_modal_bulk_balance_minus .bbm-btn-primary {
        background: #0f172a;
        color: #ffffff;
        border: 0;
        border-radius: 8px;
        padding: 10px 20px;
        font-weight: 600;
        font-size: 13.5px;
    }
    #kt_modal_bulk_balance_minus .bbm-btn-primary:hover:not(:disabled) {
        background: #1e293b;
        color: #ffffff;
    }
    #kt_modal_bulk_balance_minus .bbm-btn-primary:disabled {
        opacity: 0.45;
    }
</style>

<div class="modal fade" id="kt_modal_bulk_balance_minus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-800px">
        <div class="modal-content bbm-content">
            <div class="modal-header bbm-header align-items-start">
                <div>
                    <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 18px; letter-spacing: -0.01em;">
                        Cuti Minus &rarr; Unpaid Leave
                    </h3>
                    <div style="color: #64748b; font-size: 13px;">
                        Cuti yang memotong saldo (paling akhir dulu, periode yang sama) diubah jadi Unpaid Leave secukupnya sampai sisa 0. Jatah tetap, karyawan dapat notifikasi.
                    </div>
                </div>
                <button type="button" class="btn btn-icon btn-sm btn-active-light-secondary" data-bs-dismiss="modal" aria-label="Tutup">
                    <i class="ki-duotone ki-cross fs-2 text-gray-600">
                        <span class="path1"></span><span class="path2"></span>
                    </i>
                </button>
            </div>

            <div class="modal-body bbm-body">
                {{-- Filter Periode & Keterangan --}}
                <div class="row g-4 mb-6">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold mb-2" style="font-size: 12.5px; color: #334155;">
                            Periode Cuti
                        </label>
                        <select id="bulk_minus_periode_id" class="form-select bbm-input">
                            @foreach($periodes as $p)
                                <option value="{{ $p->id }}" {{ isset($currentPeriode) && $currentPeriode->id == $p->id ? 'selected' : '' }}>
                                    {{ $p->periode_tahun }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold mb-2" style="font-size: 12.5px; color: #334155;">
                            Catatan (opsional)
                        </label>
                        <input type="text" id="bulk_minus_keterangan" class="form-control bbm-input" maxlength="255" placeholder="Contoh: Potong gaji cuti minus - Desember 2026" />
                    </div>
                </div>

                {{-- Loading State --}}
                <div id="bulk_minus_loading" class="text-center py-12 d-none">
                    <span class="spinner-border spinner-border-sm text-gray-600" role="status"></span>
                    <div class="mt-3" style="color: #64748b; font-size: 13px;">Memuat data karyawan minus...</div>
                </div>

                {{-- Empty State --}}
                <div id="bulk_minus_empty" class="text-center py-12 d-none" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                    <div class="fw-semibold mb-1" style="color: #0f172a; font-size: 15px;">
                        Tidak ada saldo minus
                    </div>
                    <div style="color: #64748b; font-size: 13px;">
                        Semua karyawan pada periode ini sudah memiliki saldo &ge; 0.
                    </div>
                </div>

                {{-- Tabel Daftar Minus --}}
                <div id="bulk_minus_table_wrapper" class="d-none">
                    <div class="bbm-table-box">
                        <div class="table-responsive bbm-table-scroll">
                            <table class="table align-middle mb-0 bbm-table">
                                <thead class="sticky-top">
                                    <tr>
                                        <th class="w-40px ps-4">
                                            <div class="form-check form-check-sm form-check-custom form-check-solid">
                                                <input class="form-check-input" type="checkbox" id="bulk_minus_check_all" checked />
                                            </div>
                                        </th>
                                        <th>Karyawan</th>
                                        <th class="text-end">Terpakai / Jatah</th>
                                        <th class="text-end">Sisa</th>
                                        <th class="pe-4">Diubah jadi Unpaid Leave</th>
                                    </tr>
                                </thead>
                                <tbody id="bulk_minus_tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bbm-footer d-flex justify-content-between align-items-center">
                <div style="font-size: 13px; color: #475569;">
                    <span class="fw-semibold text-gray-900" id="bulk_minus_selected_count">0</span>
                    dari <span id="bulk_minus_total_count">0</span> dipilih
                    <span class="mx-2 text-gray-400">&bull;</span>
                    Total <span class="fw-bold text-gray-900"><span id="bulk_minus_total_days">0</span> hr Unpaid Leave</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light fw-semibold" style="border-radius: 8px; font-size: 13.5px;" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn bbm-btn-primary" id="btn_submit_bulk_balance_minus" disabled>
                        <span class="indicator-label">Ubah jadi Unpaid Leave</span>
                        <span class="indicator-progress d-none">
                            Memproses... <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const minusListUrl = "{{ route('balancecuti.minus-list') }}";
    const bulkSubmitUrl = "{{ route('balancecuti.bulk-balance-minus') }}";
    const csrfToken = "{{ csrf_token() }}";

    let currentMinusData = [];

    function fmtNum(val) {
        const num = parseFloat(val || 0);
        return Number.isInteger(num) ? String(num) : num.toFixed(1).replace(/\.0$/, '');
    }

    const BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    function tgl(s) { const p = String(s).split('-'); return `${parseInt(p[2], 10)} ${BLN[parseInt(p[1], 10) - 1]} ${p[0]}`; }
    function unpaidCell(row) {
        const ch = row.unpaid_changes || [];
        if (!ch.length) {
            return '<span style="color:#b45309">Tidak ada cuti disetujui yang bisa diubah</span>';
        }
        const lines = ch.map(function (c) {
            const parts = [];
            if (c.split_half_date) parts.push(tgl(c.split_half_date) + ' (½ hari)');
            if (c.unpaid_from) parts.push(c.unpaid_from === c.unpaid_to ? tgl(c.unpaid_from) : tgl(c.unpaid_from) + ' – ' + tgl(c.unpaid_to));
            return `<div><span style="color:#0f172a;font-weight:600">${parts.join(', ')}</span> <span style="color:#94a3b8">· ${$('<div>').text(c.kategori).html()}</span></div>`;
        }).join('');
        const short = parseFloat(row.unpaid_days || 0) < parseFloat(row.adjustment_needed || 0) - 0.01
            ? `<div style="color:#b45309">Cuti disetujui hanya cukup ${fmtNum(row.unpaid_days)} hr</div>` : '';
        return `<div style="font-weight:700;color:#0f172a">${fmtNum(row.unpaid_days)} hari</div>${lines}${short}`;
    }

    function updateBulkSummary() {
        const checked = $('.bulk-minus-checkbox:checked');
        const totalAll = $('.bulk-minus-checkbox').length;
        let totalDays = 0;

        checked.each(function () {
            totalDays += parseFloat($(this).data('adjustment') || 0);
        });

        $('#bulk_minus_selected_count').text(checked.length);
        $('#bulk_minus_total_count').text(totalAll);
        $('#bulk_minus_total_days').text(fmtNum(totalDays));
        $('#bulk_minus_check_all').prop('checked', totalAll > 0 && checked.length === totalAll);
        $('#btn_submit_bulk_balance_minus').prop('disabled', checked.length === 0);
    }

    function loadMinusList(periodeId, preselectKaryawanId = null) {
        $('#bulk_minus_loading').removeClass('d-none');
        $('#bulk_minus_empty').addClass('d-none');
        $('#bulk_minus_table_wrapper').addClass('d-none');
        $('#btn_submit_bulk_balance_minus').prop('disabled', true);
        $('#bulk_minus_selected_count').text('0');
        $('#bulk_minus_total_count').text('0');
        $('#bulk_minus_total_days').text('0');

        $.get(minusListUrl, { periode_cuti_id: periodeId })
            .done(function (res) {
                $('#bulk_minus_loading').addClass('d-none');

                if (res.default_keterangan && !$('#bulk_minus_keterangan').val().trim()) {
                    $('#bulk_minus_keterangan').val(res.default_keterangan);
                }

                if ($('#badge_minus_count').length) {
                    $('#badge_minus_count').text(res.count || 0);
                    if ((res.count || 0) > 0) {
                        $('#badge_minus_count').removeClass('d-none');
                    } else {
                        $('#badge_minus_count').addClass('d-none');
                    }
                }

                currentMinusData = res.data || [];

                if (!currentMinusData.length) {
                    $('#bulk_minus_empty').removeClass('d-none');
                    return;
                }

                let html = '';
                currentMinusData.forEach(function (row) {
                    const isChecked = preselectKaryawanId
                        ? (parseInt(row.karyawan_id) === parseInt(preselectKaryawanId))
                        : true;
                    const pendingPill = parseFloat(row.pending_hari || 0) > 0
                        ? `<span class="bbm-pending-pill" title="Masih ada cuti pending yang belum diproses atasan"><span class="bbm-pending-dot"></span>${fmtNum(row.pending_hari)} hr pending</span>`
                        : '';
                    const addVal = parseFloat(row.additional_cuti || 0);
                    const addNote = addVal > 0
                        ? `<span style="color: #059669; font-weight: 600;" title="Additional bonus masa kerja"> (+${fmtNum(addVal)})</span>`
                        : '';

                    html += `
                        <tr>
                            <td class="ps-4">
                                <div class="form-check form-check-sm form-check-custom form-check-solid">
                                    <input class="form-check-input bulk-minus-checkbox" type="checkbox"
                                           value="${row.karyawan_id}"
                                           data-adjustment="${row.unpaid_days}"
                                           ${isChecked ? 'checked' : ''} />
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: #0f172a;">
                                    ${$('<div>').text(row.nama_lengkap).html()}${pendingPill}
                                </div>
                                <div style="font-size: 11.5px; color: #94a3b8;">${$('<div>').text(row.nik).html()}</div>
                            </td>
                            <td class="text-end" style="color: #475569;">
                                ${fmtNum(row.cuti_terpakai)} <span style="color: #94a3b8;">/ ${fmtNum(row.jatah_berjalan)}</span>${addNote}
                            </td>
                            <td class="text-end fw-bold" style="color: #dc2626;">${fmtNum(row.sisa_cuti)}</td>
                            <td class="pe-4" style="font-size: 12.5px;">${unpaidCell(row)}</td>
                        </tr>`;
                });

                $('#bulk_minus_tbody').html(html);
                $('#bulk_minus_table_wrapper').removeClass('d-none');
                updateBulkSummary();
            })
            .fail(function () {
                $('#bulk_minus_loading').addClass('d-none');
                Swal.fire('Error', 'Gagal memuat daftar karyawan saldo minus.', 'error');
            });
    }

    window.refreshMinusBadgeCount = function (periodeId) {
        if (!$('#badge_minus_count').length) return;
        $.get(minusListUrl, { periode_cuti_id: periodeId || '' })
            .done(function (res) {
                const count = res.count || 0;
                $('#badge_minus_count').text(count);
                if (count > 0) {
                    $('#badge_minus_count').removeClass('d-none');
                } else {
                    $('#badge_minus_count').addClass('d-none');
                }
            });
    };

    window.openBulkBalanceMinusModal = function (periodeId = null, preselectKaryawanId = null) {
        if (periodeId) {
            $('#bulk_minus_periode_id').val(String(periodeId));
        }
        const selectedPeriode = $('#bulk_minus_periode_id').val();
        $('#kt_modal_bulk_balance_minus').modal('show');
        loadMinusList(selectedPeriode, preselectKaryawanId);
    };

    $(document).ready(function () {
        $('#bulk_minus_periode_id').on('change', function () {
            loadMinusList($(this).val());
        });

        $('#bulk_minus_check_all').on('change', function () {
            $('.bulk-minus-checkbox').prop('checked', $(this).is(':checked'));
            updateBulkSummary();
        });

        $(document).on('change', '.bulk-minus-checkbox', function () {
            updateBulkSummary();
        });

        $('#btn_submit_bulk_balance_minus').on('click', function () {
            const periodeId = $('#bulk_minus_periode_id').val();
            const periodeText = $('#bulk_minus_periode_id option:selected').text().trim();
            const keterangan = $('#bulk_minus_keterangan').val().trim();
            const selectedIds = $('.bulk-minus-checkbox:checked').map(function () {
                return parseInt($(this).val());
            }).get();

            if (!selectedIds.length) {
                Swal.fire('Perhatian', 'Pilih minimal 1 karyawan untuk diseimbangkan.', 'warning');
                return;
            }


            const totalDays = $('#bulk_minus_total_days').text();

            Swal.fire({
                title: 'Ubah jadi Unpaid Leave?',
                html: `Cuti <strong>${selectedIds.length} karyawan</strong> pada periode <strong>${periodeText}</strong> (total <strong>${totalDays} hari</strong>) diubah jadi <strong>Unpaid Leave</strong> sesuai daftar, sisa saldo jadi <strong>0</strong>. Karyawan mendapat notifikasi.${keterangan ? `<br><br><span class="text-muted fs-7">${$('<div>').text(keterangan).html()}</span>` : ''}`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Proses',
                cancelButtonText: 'Batal',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'btn btn-dark me-2',
                    cancelButton: 'btn btn-light'
                }
            }).then(function (result) {
                if (!result.isConfirmed) return;

                const $btn = $('#btn_submit_bulk_balance_minus');
                $btn.prop('disabled', true);
                $btn.find('.indicator-label').addClass('d-none');
                $btn.find('.indicator-progress').removeClass('d-none');

                $.ajax({
                    url: bulkSubmitUrl,
                    type: 'POST',
                    data: {
                        _token: csrfToken,
                        periode_cuti_id: periodeId,
                        karyawan_ids: selectedIds,
                        keterangan: keterangan,
                    },
                    success: function (res) {
                        $('#kt_modal_bulk_balance_minus').modal('hide');
                        Swal.fire({
                            title: 'Berhasil',
                            text: res.message,
                            icon: 'success',
                            buttonsStyling: false,
                            confirmButtonText: 'Selesai',
                            customClass: { confirmButton: 'btn btn-dark' }
                        });

                        if ($.fn.DataTable.isDataTable('#kt_saldocuti_table')) {
                            $('#kt_saldocuti_table').DataTable().ajax.reload(null, false);
                        }
                        if ($.fn.DataTable.isDataTable('#kt_balance_cuti_table')) {
                            $('#kt_balance_cuti_table').DataTable().ajax.reload(null, false);
                        }
                        window.refreshMinusBadgeCount($('#periode_filter').val() || periodeId);
                    },
                    error: function (xhr) {
                        const msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Terjadi kesalahan saat mengubah cuti jadi Unpaid Leave.';
                        Swal.fire('Gagal', msg, 'error');
                    },
                    complete: function () {
                        $btn.prop('disabled', false);
                        $btn.find('.indicator-label').removeClass('d-none');
                        $btn.find('.indicator-progress').addClass('d-none');
                    }
                });
            });
        });
    });
})();
</script>
@endpush

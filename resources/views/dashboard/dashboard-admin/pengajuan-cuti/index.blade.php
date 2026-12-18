@extends('layouts.master')

@section('title', 'Pengajuan Cuti')

@section('content')

<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold mb-0">Daftar Pengajuan Cuti</h3>
        </div>
        <div class="card-toolbar">
            <button class="btn btn-primary" id="btnAdd">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah Pengajuan
            </button>
        </div>
    </div>

    {{-- Filter Section --}}
    <div class="card-body border-top pt-6">
        <div class="row g-3 mb-5">
            {{-- Search --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Cari</label>
                <input type="text" id="searchInput" class="form-control form-control-solid" placeholder="Cari nama, alasan...">
            </div>

            {{-- Filter Karyawan (Admin Only) --}}
            {{-- Filter Karyawan (Admin & Atasan) --}}
             @if (Auth::user()->role === 'admin')
            <div class="col-md-3">
                <label class="form-label fw-semibold">Karyawan</label>
                <select id="filterKaryawan" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Karyawan">
                    <option value="">Semua Karyawan</option>
                    @foreach ($karyawans as $k)
                        <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            {{-- Filter Kategori Cuti --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Kategori Cuti</label>
                <select id="filterKategori" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Kategori">
                    <option value="">Semua Kategori</option>
                        <option value="cuti_tahunan">Cuti Tahunan</option>
                        <option value="unpaid_leave">Unpaid Leave</option>
                        <optgroup label="──────────"></optgroup>
                    @foreach ($cutis as $c)
                        <option value="{{ $c->id }}">{{ $c->kategori_cuti }}</option>
                    @endforeach
                    @if ($allCutis->count() > $cutis->count())
                        <option value="load_more" data-load-more="true" style="background-color: #f3f6f9; font-weight: 600; color: #009ef7;">
                            <i class="ki-duotone ki-down"></i> Load More...
                        </option>
                    @endif
                </select>
            </div>

            {{-- Filter Status --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Status</label>
                <select id="filterStatus" class="form-select form-select-solid" data-control="select2" data-placeholder="Semua Status">
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="reject">Rejected</option>
                </select>
            </div>

            {{-- Filter Tanggal Mulai --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Dari Tanggal</label>
                <input type="text" id="filterStartDate" class="form-control form-control-solid" placeholder="Pilih tanggal">
            </div>

            {{-- Filter Tanggal Selesai --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold">Sampai Tanggal</label>
                <input type="text" id="filterEndDate" class="form-control form-control-solid" placeholder="Pilih tanggal">
            </div>

            {{-- Tombol Reset --}}
            <div class="col-md-3 d-flex align-items-end">
                <button type="button" id="btnResetFilter" class="btn btn-light-primary w-100">
                    <i class="ki-duotone ki-arrows-circle fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Reset Filter
                </button>
            </div>
        </div>
    </div>

    <div class="card-body pt-0">
        <div class="table-responsive">
            <table id="pengajuanCutiTable" class="table align-middle table-row-dashed fs-6 gy-5">
                <thead>
                    <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                        <th class="min-w-50px">No</th>
                        <th class="min-w-150px">Nama Karyawan</th>
                        <th class="min-w-150px">Kategori Cuti</th>
                        <th class="min-w-125px">Tanggal Mulai</th>
                        <th class="min-w-125px">Tanggal Selesai</th>
                        <th class="text-center min-w-100px">Jumlah Hari</th>
                        <th class="text-center min-w-100px">Status</th>
                        <th class="min-w-200px">Alasan</th>
                        <th class="min-w-200px">Note (Unpaid Leave)</th>
                        <th class="min-w-200px">Deskripsi</th>
                        <th class="min-w-150px">Undangan Nikah</th>
                        <th class="min-w-200px">Dibuat Oleh</th>
                        <th class="min-w-200px">Update Terakhir</th>
                        <th class="min-w-200px">Created At</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

{{-- Modal Create / Edit --}}
<div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-900px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modalTitle">Tambah Pengajuan Cuti</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="formPengajuanCuti">
                <div class="modal-body py-10 px-lg-17">
                    <div class="row g-5">

                        {{-- Admin: Pilih Karyawan --}}
                        @if (Auth::user()->role === 'admin')
                            <div class="col-md-12">
                                <label class="required fs-6 fw-semibold mb-2">Karyawan</label>
                                <select name="karyawan_id" id="karyawan_id" class="form-select form-select-solid" data-control="select2" data-dropdown-parent="#modalForm" data-placeholder="Pilih Karyawan">
                                    <option value="">Pilih Karyawan</option>
                                    @foreach ($karyawans as $k)
                                        <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback" id="error-karyawan_id"></div>
                            </div>
                        @endif

                        <div class="col-md-6">
                            <label class="required fs-6 fw-semibold mb-2">Kategori Cuti</label>
                            <select name="cuti_id" id="cuti_id" class="form-select form-select-solid" data-control="select2" data-dropdown-parent="#modalForm" data-placeholder="Pilih Kategori">
                                <option value="">Pilih Kategori</option>
                               {{-- Di modal cuti_id select --}}
                                @foreach ($cutis as $c)
                                    <option value="{{ $c->id }}" 
                                            data-deskripsi="{{ $c->deskripsi }}"
                                            data-status-saldo="{{ $c->status_saldo }}"
                                            data-half-day="{{ (int) $c->is_half_day }}">
                                        {{ $c->kategori_cuti }}
                                    </option>
                                @endforeach
                                @if ($modalCutis->count() > $cutis->count())
                                    <option value="load_more" data-load-more="true" style="background-color: #f3f6f9; font-weight: 600; color: #009ef7;">
                                        <i class="ki-duotone ki-down"></i> Load More...
                                    </option>
                                @endif
                            </select>
                            <div class="invalid-feedback" id="error-cuti_id"></div>
                        </div>

                        <div class="col-md-6">
                            <div id="deskripsiCuti" class="mt-3" style="display: none;">
                                <div class="alert alert-light-info d-flex align-items-center p-4">
                                    <i class="ki-duotone ki-information-5 fs-2x text-info me-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                    </i>
                                    <div class="d-flex flex-column">
                                        <h6 class="mb-1 fw-bold">Ketentuan Cuti</h6>
                                        <span class="text-gray-700" id="deskripsiText"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <label class="required fs-6 fw-semibold mb-2" id="tanggalCutiLabel">Tanggal Cuti</label>
                            <input type="text" id="tanggal_cuti" class="form-control form-control-solid" placeholder="Pilih tanggal mulai dan tanggal selesai" readonly>
                            <div class="form-text" id="tanggalCutiHint">
                                Pilih tanggal mulai lalu tanggal selesai. Hari libur (<span id="hariKerjaLabel">{{ \App\Models\WorkSchedule::workDaysLabel($myWorkDays) }}</span> kerja) dan tanggal merah di tengah rentang tidak dihitung.
                            </div>
                            <div class="invalid-feedback d-block" id="error-start_date"></div>
                            <div class="invalid-feedback d-block" id="error-end_date"></div>
                        </div>

                        {{-- Preview Hari Cuti --}}
                        <div class="col-md-12" id="previewHariCuti" style="display: none;">
                            <div class="alert alert-info d-flex align-items-center p-5">
                                <i class="ki-duotone ki-calendar fs-2hx text-info me-4">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                <div class="d-flex flex-column">
                                    <h5 class="mb-1">Rincian Hari Cuti</h5>
                                    <span class="fs-7 text-gray-700 mb-2" id="ringkasanHari"></span>
                                    <div id="daftarHari" class="mt-2"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Alasan Cuti - Hidden by default jika bukan ID 2 atau 3 --}}
                        <div class="col-md-12" id="alasanCutiWrapper">
                            <label class="required fs-6 fw-semibold mb-2">Alasan Cuti</label>
                            <textarea name="alasan_cuti" id="alasan_cuti" class="form-control form-control-solid" rows="3" placeholder="Tuliskan alasan cuti..."></textarea>
                            <div class="invalid-feedback" id="error-alasan_cuti"></div>
                        </div>

                        {{-- Upload Undangan Nikah (Hidden by default, tampil jika cuti_id = 7 atau 17) --}}
                        <div class="col-md-12" id="undanganNikahWrapper" style="display: none;">
                            <label class="required fs-6 fw-semibold mb-2">Upload Undangan Nikah</label>
                            <input type="file" name="undangan_nikah" id="undangan_nikah" class="form-control form-control-solid" accept=".pdf,.jpg,.jpeg,.png">
                            <div class="form-text">Format: PDF, JPG, JPEG, PNG (Max: 2MB)</div>
                            <div class="invalid-feedback" id="error-undangan_nikah"></div>
                            
                            {{-- Preview file yang sudah ada (untuk edit) --}}
                            <div id="currentFilePreview" style="display: none;" class="mt-3">
                                <div class="alert alert-light-info d-flex align-items-center p-3">
                                    <i class="ki-duotone ki-file fs-2x text-info me-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    <div class="flex-grow-1">
                                        <span class="fw-bold">File saat ini:</span>
                                        <a href="#" id="currentFileLink" target="_blank" class="ms-2 text-primary">Lihat file</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Hidden input untuk menyimpan alasan otomatis --}}
                        <input type="hidden" name="alasan_cuti_auto" id="alasan_cuti_auto">

                        {{-- Admin Only --}}
                        @if (Auth::user()->role === 'admin')
                            <div class="col-md-6">
                                <label class="fs-6 fw-semibold mb-2">Status</label>
                                <select name="status" id="status" class="form-select form-select-solid">
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="reject">Rejected</option>
                                </select>
                                <div class="invalid-feedback" id="error-status"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="fs-6 fw-semibold mb-2">Note (Unpaid Leave)</label>
                                <textarea name="note_approval" id="note_approval" class="form-control form-control-solid" rows="3" placeholder="Catatan (opsional)"></textarea>
                                <div class="invalid-feedback" id="error-note_approval"></div>
                            </div>
                        @endif

                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSave">
                        <span class="indicator-label">Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Data untuk Load More (Hidden) --}}
<script>
    const allCutisData = @json($allCutis);
    const modalCutisData = @json($modalCutis);
    const cutisDeskripsi = {
        @foreach ($allCutis as $c)
            {{ $c->id }}: "{{ $c->deskripsi }}",
        @endforeach
    };
    const publicHolidays = @json($publicHolidays);
    const isAdmin = {{ Auth::user()->role === 'admin' ? 'true' : 'false' }};
    let workDays = @json($myWorkDays);
    const calendarDayLeaveIds = @json($calendarDayLeaveIds).map(String);
</script>
<style>
    .flatpickr-day.cuti-off { color: #a1a5b7; background: #f5f6f8; }
    .flatpickr-day.cuti-holiday { color: #d9214e; background: #fff5f8; font-weight: 600; }
    .flatpickr-day.cuti-off.inRange, .flatpickr-day.cuti-holiday.inRange { text-decoration: line-through; }
    .flatpickr-day.cuti-off.selected, .flatpickr-day.cuti-holiday.selected { text-decoration: none; }
</style>

@endsection

@push('scripts')
<script>
    $(function () {
    let isLoadedMore = false;
    
    // Handle Load More untuk Filter Kategori
    $('#filterKategori').on('select2:select', function (e) {
        if (e.params.data.id === 'load_more') {
            e.preventDefault();
            loadMoreCutis('#filterKategori');
            return false;
        }
    });

    // Handle Load More untuk Modal Kategori
    $('#cuti_id').on('select2:select', function (e) {
        if (e.params.data.id === 'load_more') {
            e.preventDefault();
            loadMoreCutis('#cuti_id');
            return false;
        }
    });

    function loadMoreCutis(selectId) {
        const $select = $(selectId);
        $select.find('option[value="load_more"]').remove();
        const sourceData = selectId === '#cuti_id' ? modalCutisData : allCutisData;
        
        sourceData.forEach(cuti => {
            if ($select.find(`option[value="${cuti.id}"]`).length === 0) {
                const newOption = new Option(cuti.kategori_cuti, cuti.id, false, false);
                $(newOption).attr('data-deskripsi', cuti.deskripsi || '');
                $(newOption).attr('data-status-saldo', cuti.status_saldo ?? 0); // ✅ TAMBAH INI
                $(newOption).attr('data-half-day', cuti.is_half_day ?? 0);
                $select.append(newOption);
            }
        });
        
        $select.attr('data-loaded-all', 'true');
        isLoadedMore = true;
        $select.trigger('change');
        $select.select2('open');
    }

    const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const MAX_HARI = 90;

    function ymd(d) {
        return flatpickr.formatDate(d, 'Y-m-d');
    }
    function selectedCuti() {
        const opt = $('#cuti_id').find('option:selected');
        return {
            id: String($('#cuti_id').val() || ''),
            halfDay: String(opt.attr('data-half-day')) === '1',
            saldo: String(opt.attr('data-status-saldo')) === '1',
        };
    }
    function isCalendarLeave() {
        return calendarDayLeaveIds.includes(selectedCuti().id);
    }
    // Hari libur bagi karyawan: null = hari kerja, selain itu keterangan liburnya.
    function offReason(d) {
        if (isCalendarLeave()) return null;
        const key = ymd(d);
        if (publicHolidays.hasOwnProperty(key)) return publicHolidays[key];
        const iso = d.getDay() === 0 ? 7 : d.getDay();
        return workDays.includes(iso) ? null : 'Libur ' + NAMA_HARI[d.getDay()];
    }

    // Rentang terpilih [mulai, selesai]; cuti melahirkan: selesai otomatis 90 hari.
    function getRange() {
        const sel = rangePicker.selectedDates;
        if (!sel.length) return [null, null];
        const start = sel[0];
        if (calendarDayLeaveIds.includes(selectedCuti().id)) {
            const end = new Date(start);
            end.setDate(end.getDate() + 89);
            return [start, end];
        }
        if (rangePicker.config.mode === 'single') return [start, start];
        return [start, sel[1] || null];
    }
    function setRange(start, end) {
        if (rangePicker.config.mode === 'single' || !end || start === end) {
            rangePicker.setDate(start, false);
        } else {
            rangePicker.setDate([start, end], false);
        }
        updatePreviewHariCuti();
    }
    function clearRange() {
        rangePicker.clear();
        $('#previewHariCuti').hide();
    }

    // Mode kalender ikut jenis cuti: ½ hari & melahirkan = 1 tanggal, lainnya rentang.
    function applyPickerMode() {
        const c = selectedCuti();
        const single = c.halfDay || calendarDayLeaveIds.includes(c.id);
        const mode = single ? 'single' : 'range';
        if (rangePicker.config.mode !== mode) {
            const first = rangePicker.selectedDates[0];
            rangePicker.set('mode', mode);
            rangePicker.clear();
            if (first) rangePicker.setDate(first, false);
        }
        if (calendarDayLeaveIds.includes(c.id)) {
            $('#tanggalCutiLabel').text('Tanggal Mulai Cuti');
            $('#tanggalCutiHint').text('Tanggal selesai otomatis 90 hari kalender dari tanggal mulai.');
        } else if (c.halfDay) {
            $('#tanggalCutiLabel').text('Tanggal Cuti');
            $('#tanggalCutiHint').text('Cuti setengah hari hanya untuk 1 tanggal kerja.');
        } else {
            $('#tanggalCutiLabel').text('Tanggal Cuti');
            $('#tanggalCutiHint').html('Pilih tanggal mulai lalu tanggal selesai. Hari libur dan tanggal merah di tengah rentang tidak dihitung.');
        }
        rangePicker.redraw();
        updatePreviewHariCuti();
    }

    function updatePreviewHariCuti() {
        const [startDate, endDate] = getRange();
        $('#error-start_date, #error-end_date').text('');
        $('#tanggal_cuti').removeClass('is-invalid');

        if (!startDate || !endDate || endDate < startDate) {
            $('#previewHariCuti').hide();
            return;
        }

        // Tanggal mulai & selesai wajib hari kerja
        const startOff = offReason(startDate);
        const endOff = offReason(endDate);
        if (startOff || endOff) {
            const which = startOff ? 'Tanggal mulai' : 'Tanggal selesai';
            $('#error-start_date').text(`${which} jatuh pada hari libur (${startOff || endOff}). Pilih hari kerja.`);
            $('#tanggal_cuti').addClass('is-invalid');
            $('#previewHariCuti').hide();
            return;
        }

        const c = selectedCuti();
        let html = '<div class="d-flex flex-wrap gap-2">';
        let shown = 0, kerja = 0, libur = 0, total = 0;
        const cur = new Date(startDate);
        while (cur <= endDate) {
            total++;
            const reason = offReason(cur);
            if (reason) libur++; else kerja++;
            if (shown < MAX_HARI) {
                const label = `${NAMA_HARI[cur.getDay()]}, ${cur.getDate()} ${NAMA_BULAN[cur.getMonth()]} ${cur.getFullYear()}`;
                html += reason
                    ? `<span class="badge badge-light fs-7 fw-semibold text-gray-500" title="Tidak dihitung"><s>${label}</s>&nbsp;· ${reason}</span>`
                    : `<span class="badge badge-light-primary fs-7 fw-semibold">${label}</span>`;
                shown++;
            }
            cur.setDate(cur.getDate() + 1);
        }
        if (total > shown) {
            html += `<span class="badge badge-light-danger fs-7 fw-semibold">... dan ${total - shown} hari lainnya</span>`;
        }
        html += '</div>';

        let ringkasan;
        if (isCalendarLeave()) {
            ringkasan = `<b>${total} hari kalender</b>`;
        } else {
            const dipakai = c.halfDay ? kerja * 0.5 : kerja;
            const dipakaiStr = String(dipakai).replace('.', ',');
            ringkasan = `${total} hari dipilih · <b>${dipakaiStr} hari ${c.saldo ? 'dipotong dari saldo' : 'kerja'}</b>`;
            if (libur) ringkasan += ` · ${libur} hari libur/tanggal merah tidak dihitung`;
        }

        $('#ringkasanHari').html(ringkasan);
        $('#daftarHari').html(html);
        $('#previewHariCuti').slideDown();
    }

    const rangePicker = flatpickr('#tanggal_cuti', {
        mode: 'range',
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'j M Y',
        locale: 'id',
        disableMobile: true,
        onDayCreate: function (dObj, dStr, fp, dayElem) {
            const reason = offReason(dayElem.dateObj);
            if (!reason) return;
            const isHoliday = publicHolidays.hasOwnProperty(ymd(dayElem.dateObj));
            dayElem.classList.add(isHoliday ? 'cuti-holiday' : 'cuti-off');
            dayElem.title = reason;
        },
        onChange: function () {
            updatePreviewHariCuti();
        },
    });

    // Admin: hari kerja ikut karyawan yang dipilih
    $('#karyawan_id').on('change', function () {
        const id = $(this).val();
        if (!id) return;
        $.get("{{ route('manage-pengajuancuti.workDays') }}", { karyawan_id: id }, function (res) {
            workDays = (res.work_days || [1, 2, 3, 4, 5]).map(Number);
            rangePicker.redraw();
            updatePreviewHariCuti();
        });
    });

    // Initialize Flatpickr for filter dates (date only, no time)
    const filterStartDatePicker = flatpickr("#filterStartDate", {
        dateFormat: "Y-m-d",
        locale: "id"
    });

    const filterEndDatePicker = flatpickr("#filterEndDate", {
        dateFormat: "Y-m-d",
        locale: "id"
    });

    // Auto set filter dari URL parameter
    (function() {
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.has('karyawan_id')) {
            $('#filterKaryawan').val(urlParams.get('karyawan_id')).trigger('change');
        }
        
        if (urlParams.has('cuti_id')) {
            const cutiId = urlParams.get('cuti_id');
            $('#filterKategori').val(cutiId).trigger('change');
        }
        
        if (urlParams.has('status')) {
            $('#filterStatus').val(urlParams.get('status')).trigger('change');
        }
        
        if (urlParams.has('start_date')) {
            filterStartDatePicker.setDate(urlParams.get('start_date'));
        }
        
        if (urlParams.has('end_date')) {
            filterEndDatePicker.setDate(urlParams.get('end_date'));
        }
    })();

    // Initialize Select2
    $('#modalForm').on('shown.bs.modal', function () {
        $('#karyawan_id').select2();
        $('#cuti_id').select2();
    });

    // Handle change kategori cuti untuk menampilkan deskripsi
    $('#cuti_id').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const cutiId = $(this).val();
        const kategoriCuti = selectedOption.text();
        const deskripsi = selectedOption.attr('data-deskripsi');
        
        // Tampilkan deskripsi jika ada
        if (deskripsi && deskripsi !== '' && deskripsi !== 'null') {
            $('#deskripsiText').text(deskripsi);
            $('#deskripsiCuti').slideDown();
        } else {
            $('#deskripsiCuti').slideUp();
        }
        
        // LOGIC UNDANGAN NIKAH (ID 7 & 17)
        if (cutiId === '7' || cutiId === '17') {
            $('#undanganNikahWrapper').slideDown();
            $('#undangan_nikah').prop('required', true);
        } else {
            $('#undanganNikahWrapper').slideUp();
            $('#undangan_nikah').prop('required', false);
        }
        
        // LOGIC ALASAN CUTI
        if (cutiId === '2' || cutiId === '3') {
            $('#alasanCutiWrapper').slideDown();
            $('#alasan_cuti').prop('disabled', false);
            $('#alasan_cuti_auto').val('');
        } 
        else if (cutiId !== '') {
            $('#alasanCutiWrapper').slideUp();
            $('#alasan_cuti').prop('disabled', true).val('');
            $('#alasan_cuti_auto').val(kategoriCuti);
        }
        else {
            $('#alasanCutiWrapper').slideDown();
            $('#alasan_cuti').prop('disabled', false).val('');
            $('#alasan_cuti_auto').val('');
        }

        applyPickerMode();
    });
    // Initialize Select2 for filters
    $('#filterKaryawan').select2();
    $('#filterKategori').select2();
    $('#filterStatus').select2();
    

    // Initialize DataTable
    let table = $('#pengajuanCutiTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('pengajuancuti.data') }}",
            data: function(d) {
                d.search_value = $('#searchInput').val();
                d.karyawan_id = $('#filterKaryawan').val();
                d.cuti_id = $('#filterKategori').val();
                d.status = $('#filterStatus').val();
                d.start_date = $('#filterStartDate').val();
                d.end_date = $('#filterEndDate').val();
            }
        },
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            { data: 'nama_karyawan', name: 'nama_karyawan' },
            { data: 'kategori_cuti', name: 'kategori_cuti' },
            { data: 'start_date', name: 'start_date' },
            { data: 'end_date', name: 'end_date' },
            { data: 'jumlah_hari', name: 'jumlah_hari', className: 'text-center', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status_badge', className: 'text-center', orderable: false, searchable: false },
            { data: 'alasan_cuti', name: 'alasan_cuti' },
            { data: 'note_approval', name: 'note_approval' },
            { data: 'cuti_dipakai', name: 'cuti_dipakai' },
            { 
                data: 'undangan_nikah', 
                name: 'undangan_nikah',
                orderable: false,
                searchable: false
            },
            { data: 'created_by', name: 'created_by' },
            { data: 'updated_by', name: 'updated_by' },
            { data: 'created_at', name: 'created_at', visible: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' },
        ],
        searching: false,
    });

    // ✅ Expand detail (Admin Only)
    if (isAdmin) {
        $(document).on('click', '.expandBtn', function() {
            let $btn = $(this);
            let $icon = $btn.find('i');
            let referensiId = $btn.data('referensi-id');
            let $tr = $btn.closest('tr');
            let $nextRow = $tr.next();
            
            // Cek apakah sudah expand
            if ($nextRow.hasClass('child-row-' + referensiId)) {
                // Collapse
                $nextRow.remove();
                $icon.removeClass('ki-up').addClass('ki-down');
            } else {
                // Expand - fetch detail via AJAX
                $.get("{{ route('pengajuancuti.detail') }}", { referensi_id: referensiId }, function(res) {
                    if (res.success && res.data.length > 1) {
                        let detailHTML = '<tr class="child-row-' + referensiId + '">';
                        detailHTML += '<td colspan="14" class="p-0">';
                        detailHTML += '<div class="p-5 bg-light-info">';
                        detailHTML += '<h6 class="mb-3 fw-bold text-gray-800"><i class="ki-duotone ki-information-5 fs-3 me-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>Detail Pengajuan Bundle:</h6>';
                        detailHTML += '<div class="table-responsive">';
                        detailHTML += '<table class="table table-sm table-row-bordered">';
                        detailHTML += '<thead class="bg-light"><tr class="fw-bold text-gray-700">';
                        detailHTML += '<th class="text-center">#</th><th>Kategori</th><th>Tanggal Mulai</th><th>Tanggal Selesai</th><th class="text-center">Jumlah Hari</th><th>Periode</th><th>Deskripsi</th>';
                        detailHTML += '</tr></thead><tbody>';
                        
                        res.data.forEach(function(item, index) {
                            detailHTML += '<tr>';
                            detailHTML += '<td class="text-center fw-bold">' + (index + 1) + '</td>';
                            detailHTML += '<td><span class="badge badge-light-primary">' + (item.kategori_cuti || '-') + '</span></td>';
                            detailHTML += '<td>' + item.start_date_formatted + '</td>';
                            detailHTML += '<td>' + item.end_date_formatted + '</td>';
                            detailHTML += '<td class="text-center"><span class="badge badge-light-success fw-bold">' + item.jumlah_hari + ' hari</span></td>';
                            detailHTML += '<td><span class="badge badge-light-info">' + (item.periode || '-') + '</span></td>';
                            detailHTML += '<td class="text-muted">' + (item.cuti_dipakai || '-') + '</td>';
                            detailHTML += '</tr>';
                        });
                        
                        detailHTML += '</tbody></table></div></div></td></tr>';
                        
                        $tr.after(detailHTML);
                        $icon.removeClass('ki-down').addClass('ki-up');
                    } else {
                        Swal.fire('Info', 'Tidak ada detail untuk ditampilkan (hanya 1 record)', 'info');
                    }
                });
            }
        });
    }

    // Search dengan keyup (debounce 500ms)
    let searchTimeout;
    $('#searchInput').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.ajax.reload();
        }, 500);
    });

    // Filter change events
    $('#filterKaryawan, #filterKategori, #filterStatus').on('change', function() {
        table.ajax.reload();
    });

    $('#filterStartDate, #filterEndDate').on('change', function() {
        table.ajax.reload();
    });

    // Reset Filter
    $('#btnResetFilter').on('click', function() {
        $('#searchInput').val('');
        $('#filterKaryawan').val('').trigger('change');
        $('#filterKategori').val('').trigger('change');
        $('#filterStatus').val('').trigger('change');
        filterStartDatePicker.clear();
        filterEndDatePicker.clear();
        table.ajax.reload();
    });

    // Open Modal Tambah — dengan cek bundle pending dulu
$('#btnAdd').on('click', function() {
    if (isAdmin) {
        openTambahModal(null); // admin skip, null = no banner
        return;
    }

    $.ajax({
        url: "{{ route('manage-pengajuancuti.checkBundlePending') }}",
        method: 'GET',
        success: function(res) {
            if (res.has_bundle_pending) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pengajuan Cuti Ditolak',
                    html: `
                        <div class="text-start">
                            <p class="mb-3">Anda masih memiliki <strong>pengajuan cuti yang belum disetujui</strong> dengan tipe <span class="badge badge-light-primary">Bundle (${res.bundle_count} record)</span>.</p>
                            <div class="alert alert-light-warning d-flex align-items-center p-4 mb-3">
                                <i class="ki-duotone ki-information-5 fs-2x text-warning me-3">
                                    <span class="path1"></span><span class="path2"></span><span class="path3"></span>
                                </i>
                                <div>
                                    <div class="fw-bold">Periode Cuti Pending:</div>
                                    <div class="text-gray-700">${res.start_date} s/d ${res.end_date}</div>
                                </div>
                            </div>
                            <p class="text-muted fs-7 mb-0">
                                Pengajuan baru hanya bisa dilakukan setelah pengajuan bundle tersebut disetujui atau dibatalkan.
                            </p>
                        </div>
                    `,
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#f1416c',
                });
            } else {
                // ✅ GANTI INI - lewat checkSaldo dulu
                checkSaldoLaluBukaModal();
            }
        },
        error: function() {
            checkSaldoLaluBukaModal(); // fail-open tetap cek saldo
        }
    });
});
function checkSaldoLaluBukaModal() {
    $.ajax({
        url: "{{ route('manage-pengajuancuti.checkSaldo') }}",
        method: 'GET',
        success: function (res) {
            openTambahModal(res.is_minus_or_empty ? res.saldo_info : null);
        },
        error: function () {
            openTambahModal(null);
        }
    });
}

function openTambahModal(saldoInfo) {
    $('#formPengajuanCuti')[0].reset();
    $('#modalTitle').text('Tambah Pengajuan Cuti');
    $('#btnSave').html('<span class="indicator-label">Simpan</span>');
    $('#formPengajuanCuti').attr('data-id', '');

    // Reset Select2
    $('#karyawan_id').val('').trigger('change');
    $('#cuti_id').val('').trigger('change');

    // Clear validation
    $('.is-invalid').removeClass('is-invalid');
    $('.invalid-feedback').text('');

    // Clear datepicker
    clearRange();

    // Hide preview & helpers
    $('#previewHariCuti').hide();
    $('#deskripsiCuti').hide();
    $('#alasanCutiWrapper').show();
    $('#alasan_cuti').prop('disabled', false);
    $('#alasan_cuti_auto').val('');
    $('#undanganNikahWrapper').hide();
    $('#undangan_nikah').prop('required', false).val('');
    $('#currentFilePreview').hide();

    // Hapus banner lama
    $('#saldoWarningBanner').remove();

    // Pastikan semua opsi cuti tahunan tetap aktif (tanpa blokir minus)
    $('#cuti_id option').prop('disabled', false).show();
    $('#cuti_id').trigger('change.select2');

    if (saldoInfo) {
        const periode = saldoInfo.periode_tahun || saldoInfo.tahun_sekarang;
        const sisa    = saldoInfo.sisa_cuti;
        const statusText = sisa < 0 ? `minus <strong>${sisa} hari</strong>` : `<strong>0 hari</strong>`;

        const bannerHTML = `
            <div id="saldoWarningBanner" class="d-flex align-items-center justify-content-between rounded-3 px-4 py-3 mb-5" style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 3px solid #dc2626;">
                <div style="font-size: 13px; color: #334155;">
                    <span class="fw-semibold" style="color: #0f172a;">Saldo periode ${periode}: ${statusText}.</span>
                    Pengajuan tetap dapat diproses dan akan tercatat sebagai cuti minus pada periode berjalan.
                </div>
            </div>`;

        $('.modal-body .row').first().before(bannerHTML);
    }

    $('#modalForm').modal('show');
}
    // Simpan Data
    $('#formPengajuanCuti').on('submit', function(e) {
        e.preventDefault();

        let $btnSave = $('#btnSave');
        $btnSave.prop('disabled', true);
        $btnSave.html('<span class="spinner-border spinner-border-sm align-middle me-2"></span>Menyimpan...');

        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');

        let id = $(this).attr('data-id');
        let url = id 
            ? `/manage-pengajuancuti/${id}` 
            : "{{ route('manage-pengajuancuti.store') }}";
        let method = id ? 'PUT' : 'POST';
        let formData = new FormData(this);

        // Gunakan alasan otomatis jika ada
        const alasanAuto = $('#alasan_cuti_auto').val();
        if (alasanAuto) {
            formData.set('alasan_cuti', alasanAuto);
        }

        let [startDate, endDate] = getRange();
        if (startDate) formData.set('start_date', flatpickr.formatDate(startDate, "Y-m-d"));
        if (endDate) formData.set('end_date', flatpickr.formatDate(endDate, "Y-m-d"));
        if (method === 'PUT') formData.append('_method', 'PUT');

        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.success) {
                    $('#modalForm').modal('hide');
                    table.ajax.reload();
                    Swal.fire('Berhasil!', res.message, 'success');
                } else {
                    Swal.fire('Gagal!', res.message || 'Terjadi kesalahan', 'error');
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $.each(errors, function(key, value) {
                        $(`#${key}`).addClass('is-invalid');
                        $(`#error-${key}`).text(value[0]);
                    });
                } else {
                    let message = 'Terjadi kesalahan pada server.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    Swal.fire('Gagal!', message, 'error');
                }
            },
            complete: function() {
                $btnSave.prop('disabled', false);
                $btnSave.html('<span class="indicator-label">Simpan</span>');
            }
        });
    });

    // Edit - Fetch data dan populate form
    $(document).on('click', '.editBtn', function() {
        let id = $(this).data('id');
        $('#saldoWarningBanner').remove();
        
        $.get(`/manage-pengajuancuti/${id}/edit`, function(res) {
            $('#modalTitle').text('Edit Pengajuan Cuti');
            $('#formPengajuanCuti').attr('data-id', id);
            
            // Populate form
            if (isAdmin) {
                $('#karyawan_id').val(res.karyawan_id).trigger('change');
                $('#status').val(res.status);
                $('#note_approval').val(res.note_approval);
            }
            
            $('#cuti_id').val(res.cuti_id).trigger('change');
            $('#alasan_cuti').val(res.alasan_cuti);
            
            // Set datepicker dengan format Y-m-d (tanpa jam)
            if (res.start_date) {
                applyPickerMode();
                setRange(res.start_date.substring(0, 10), (res.end_date || res.start_date).substring(0, 10));
            }
            
            // Clear validation
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');

            // Handle undangan nikah
            if (res.undangan_nikah) {
                $('#currentFilePreview').show();
                $('#currentFileLink').attr('href', '/storage/' + res.undangan_nikah);
            } else {
                $('#currentFilePreview').hide();
            }

            // Trigger change cuti_id untuk tampilkan field undangan jika perlu
            setTimeout(function() {
                $('#cuti_id').trigger('change');
            }, 100);
            
            $('#modalForm').modal('show');
        });
    });
    // ✅ Delete - Hapus SEMUA record dengan referensi_id yang sama
    $(document).on('click', '.deleteBtn', function() {
        let referensiId = $(this).data('referensi-id');
        
        Swal.fire({
            title: 'Hapus Pengajuan Cuti?',
            html: '<p class="mb-2">Semua data terkait pengajuan ini akan dihapus.</p><p class="text-danger fw-bold">Data yang sudah dihapus tidak bisa dikembalikan!</p>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('manage-pengajuancuti.deleteByReferensi') }}",
                    method: 'POST',
                    data: { 
                        _token: '{{ csrf_token() }}',
                        referensi_id: referensiId
                    },
                    success: function(res) {
                        if (res.success) {
                            table.ajax.reload();
                            Swal.fire('Berhasil!', res.message, 'success');
                        } else {
                            Swal.fire('Gagal!', res.message || 'Terjadi kesalahan', 'error');
                        }
                    },
                    error: function(xhr) {
                        let message = 'Terjadi kesalahan saat menghapus data';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        Swal.fire('Gagal!', message, 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
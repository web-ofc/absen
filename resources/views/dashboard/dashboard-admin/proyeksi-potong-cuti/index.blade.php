{{-- resources/views/proyeksi-potong-cuti/index.blade.php --}}
@extends('layouts.master')

@section('title', 'Proyeksi Potong Cuti')

@section('content')
<style>
    .ppc-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    .ppc-head h1 { font-size: 20px; font-weight: 800; margin: 0; color: var(--bs-gray-900); }
    .ppc-head p { margin: 4px 0 0; font-size: 13px; color: var(--bs-gray-500); }


    .ppc-card { border-radius: 22px; background: var(--bs-body-bg); box-shadow: 0 8px 24px rgba(15,23,42,.06); padding: 18px; }
    .ppc-tools { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .ppc-search { position: relative; flex: 1 1 220px; }
    .ppc-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--bs-gray-500); font-size: 18px; }
    .ppc-search input { padding-left: 42px; }
    .ppc-tools .form-control, .ppc-tools .form-select { border-radius: 14px; height: 44px; }
    .ppc-tools .form-select { flex: 0 1 180px; }
    .ppc-tools .btn { border-radius: 14px; height: 44px; display: inline-flex; align-items: center; gap: 6px; }

    #tblProyeksi { width: 100% !important; }
    #tblProyeksi thead th { font-size: 11.5px; text-transform: uppercase; letter-spacing: .4px; color: var(--bs-gray-500); font-weight: 700; white-space: nowrap; border-bottom: 1px solid var(--bs-gray-200) !important; }
    #tblProyeksi tbody td { vertical-align: middle; font-size: 13.5px; border-bottom: 1px dashed var(--bs-gray-200); }
    #tblProyeksi tbody tr:hover { background: var(--bs-gray-100); }
    .ppc-name { display: flex; align-items: center; gap: 10px; font-weight: 700; color: var(--bs-gray-900); }
    .ppc-av { width: 34px; height: 34px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; background: rgba(59,130,246,.12); color: #2563eb; flex-shrink: 0; }
    .ppc-num-0 { color: var(--bs-gray-400); }
    .ppc-pill { display: inline-block; min-width: 54px; text-align: center; padding: 4px 10px; border-radius: 999px; font-weight: 800; font-size: 12.5px; }
    .ppc-pill.minus { background: rgba(239,68,68,.12); color: #b91c1c; }
    .ppc-pill.zero  { background: rgba(245,158,11,.15); color: #b45309; }
    .ppc-pill.plus  { background: rgba(16,185,129,.12); color: #047857; }
    .ppc-hint { font-size: 11px; color: #dc2626; font-weight: 600; margin-top: 3px; }
    div.dataTables_wrapper div.dataTables_info { font-size: 12.5px; color: var(--bs-gray-500); }
    div.dataTables_wrapper .pagination .page-link { border-radius: 10px !important; margin: 0 2px; }
    div.dataTables_processing { border-radius: 14px; box-shadow: 0 8px 24px rgba(15,23,42,.12); }
</style>

<div class="ppc-head">
    <div>
        <h1>Proyeksi Potong Cuti</h1>
        <p>
            Siklus {{ $siklus['mulai']->translatedFormat('d M Y') }} – {{ $siklus['selesai']->translatedFormat('d M Y') }}
            · Cuti Tahunan + Unpaid Leave dibanding jatah 11 hari (s/d Nov)
        </p>
    </div>
    <a href="#" id="btnExport" class="btn btn-light-success">
        <i class="ki-outline ki-file-down fs-3"></i> Export CSV
    </a>
</div>

{{-- ===== tabel ===== --}}
<div class="ppc-card">
    <div class="ppc-tools">
        <div class="ppc-search">
            <i class="ki-outline ki-magnifier"></i>
            <input type="text" id="fSearch" class="form-control form-control-solid" placeholder="Cari nama karyawan…">
        </div>
        <select id="fStatus" class="form-select form-select-solid">
            <option value="aktif" selected>Karyawan Aktif</option>
            <option value="resign">Resign</option>
            <option value="semua">Semua</option>
        </select>
        <select id="fSaldo" class="form-select form-select-solid">
            <option value="semua" selected>Semua Saldo</option>
            <option value="minus">Minus (potong gaji)</option>
            <option value="habis">Pas habis (0)</option>
            <option value="aman">Masih ada sisa</option>
            <option value="ada_unpaid">Ada Unpaid Leave</option>
        </select>
        <button type="button" id="btnReset" class="btn btn-light">
            <i class="ki-outline ki-arrows-circle fs-3"></i> Reset
        </button>
    </div>

    <div class="table-responsive">
        <table id="tblProyeksi" class="table align-middle gy-3">
            <thead>
                <tr>
                    <th class="w-40px">No</th>
                    <th class="min-w-200px">Nama</th>
                    <th class="text-center">Cuti Tahunan</th>
                    <th class="text-center">Cuti ½ Hari</th>
                    <th class="text-center">Unpaid ½ Hari</th>
                    <th class="text-center">Unpaid Leave</th>
                    <th class="text-center">Total Cuti</th>
                    <th class="text-center">Jatah s/d Nov</th>
                    <th class="text-center">Balance Cuti</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // ---- pastikan DataTables tersedia (pakai bundle Metronic kalau ada, kalau tidak ambil dari CDN) ----
    function loadDataTables(cb) {
        if (window.jQuery && jQuery.fn.DataTable) return cb();
        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = 'https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css';
        document.head.appendChild(css);

        const s1 = document.createElement('script');
        s1.src = 'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js';
        s1.onload = () => {
            const s2 = document.createElement('script');
            s2.src = 'https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js';
            s2.onload = cb;
            document.body.appendChild(s2);
        };
        document.body.appendChild(s1);
    }

    const fmt = n => {
        n = parseFloat(n) || 0;
        return Number.isInteger(n) ? String(n) : n.toFixed(1).replace(/\.0$/, '');
    };
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const initials = name => esc(String(name || '').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase());
    const numCell = v => `<span class="${parseFloat(v) ? 'fw-bold' : 'ppc-num-0'}">${fmt(v)}</span>`;

    loadDataTables(function () {
        const $ = jQuery;

        const table = $('#tblProyeksi').DataTable({
            processing: true,
            serverSide: true,
            searchDelay: 400,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
            order: [[8, 'asc']], // default: yang paling minus di atas
            dom: "<'table-responsive'tr><'row mt-4'<'col-sm-12 col-md-5 d-flex align-items-center gap-3'li><'col-sm-12 col-md-7 d-flex justify-content-md-end'p>>",
            ajax: {
                url: @json(route('proyeksi-potong-cuti.data')),
                data: d => {
                    d.status = $('#fStatus').val();
                    d.saldo  = $('#fSaldo').val();
                },
            },
            columns: [
                { data: 'no', orderable: false, className: 'text-gray-500' },
                { data: 'nama_lengkap', render: (d) => `<div class="ppc-name"><span class="ppc-av">${initials(d)}</span>${esc(d)}</div>` },
                { data: 'cuti_tahunan', className: 'text-center', render: numCell },
                { data: 'cuti_setengah_hari', className: 'text-center', render: numCell },
                { data: 'unpaid_setengah_hari', className: 'text-center', render: numCell },
                { data: 'unpaid_leave', className: 'text-center', render: numCell },
                { data: 'total_cuti', className: 'text-center', render: d => `<span class="fw-bolder text-gray-900">${fmt(d)}</span>` },
                { data: 'jatah_sampai_nov', className: 'text-center text-gray-600', render: fmt },
                {
                    data: 'sisa_cuti', className: 'text-center',
                    render: d => {
                        const v = parseFloat(d) || 0;
                        const cls = v < 0 ? 'minus' : (v === 0 ? 'zero' : 'plus');
                        const hint = v < 0 ? `<div class="ppc-hint">Potong ${fmt(Math.abs(v))} hari</div>` : '';
                        return `<span class="ppc-pill ${cls}">${fmt(v)}</span>${hint}`;
                    },
                },
            ],
            language: {
                processing: 'Memuat data…',
                lengthMenu: 'Tampil _MENU_',
                info: '_START_–_END_ dari _TOTAL_ karyawan',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '',
                zeroRecords: 'Data tidak ditemukan',
                emptyTable: 'Belum ada data',
                paginate: { previous: '‹', next: '›' },
            },
        });

        // search custom (debounce)
        let t;
        $('#fSearch').on('input', function () {
            clearTimeout(t);
            const v = this.value;
            t = setTimeout(() => table.search(v).draw(), 400);
        });
        $('#fStatus, #fSaldo').on('change', () => table.draw());
        $('#btnReset').on('click', () => {
            $('#fSearch').val('');
            $('#fStatus').val('aktif');
            $('#fSaldo').val('semua');
            table.search('').order([[8, 'asc']]).draw();
        });

        // export ikut filter yang aktif
        $('#btnExport').on('click', function (e) {
            e.preventDefault();
            const qs = new URLSearchParams({
                status: $('#fStatus').val(),
                saldo: $('#fSaldo').val(),
                q: $('#fSearch').val(),
            });
            window.location = @json(route('proyeksi-potong-cuti.export')) + '?' + qs.toString();
        });
    });
})();
</script>
@endpush

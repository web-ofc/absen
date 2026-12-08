{{-- DI APPS ABSEN --}}
@extends('layouts.master')

@section('content')

<div class="card">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title align-items-start flex-column">
            <span class="card-label fw-bold fs-3 mb-1">Approval Reimbursement Medical</span>
            <span class="text-muted mt-1 fw-semibold fs-7">Daftar reimbursement yang perlu disetujui</span>
        </h3>

        <div class="card-toolbar">
            <div class="d-flex align-items-center gap-2">
                <select class="form-select form-select-sm form-select-solid w-200px" id="filter-company" data-control="select2" data-placeholder="Semua Company">
                    <option value="">Semua Company</option>
                </select>

                <div class="d-flex align-items-center position-relative">
                    <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-3">
                        <span class="path1"></span><span class="path2"></span>
                    </i>
                    <input type="text" id="search-input" class="form-control form-control-sm form-control-solid ps-10 w-200px" placeholder="Cari..." />
                </div>

                <button type="button" class="btn btn-sm btn-light-primary" onclick="reloadTable()">
                    <i class="ki-duotone ki-arrows-circle fs-3">
                        <span class="path1"></span><span class="path2"></span>
                    </i>
                    Refresh
                </button>
            </div>
        </div>
    </div>

    <div class="card-body py-3">
        <div class="mb-5">
            <span class="badge badge-light-warning fs-7 px-4 py-2">
                <i class="ki-duotone ki-time fs-5 me-1">
                    <span class="path1"></span><span class="path2"></span>
                </i>
                Total Pending: <span class="fw-bold ms-1" id="stat-pending">0</span>
            </span>
        </div>

        <div class="table-responsive">
            <table id="reimbursement-table" class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-2">
                <thead>
                    <tr class="fw-bold text-muted">
                        <th class="min-w-150px">Karyawan</th>
                        <th class="min-w-125px">Company</th>
                        <th class="min-w-100px">Periode</th>
                        <th class="min-w-100px">Total Amount</th>
                        <th class="min-w-75px">Status</th>
                        <th class="min-w-100px text-end pe-2">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 fw-semibold"></tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL DETAIL --}}
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 1100px;">
        <div class="modal-content">
            <div class="modal-header px-7 py-5" style="border-bottom: 1px solid var(--bs-gray-200);">
                <div class="d-flex align-items-center gap-3">
                    <div class="symbol symbol-40px">
                        <div class="symbol-label bg-gray-100">
                            <i class="ki-duotone ki-bill fs-2 text-gray-600">
                                <span class="path1"></span><span class="path2"></span>
                                <span class="path3"></span><span class="path4"></span>
                                <span class="path5"></span><span class="path6"></span>
                            </i>
                        </div>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold text-gray-800 fs-4">Detail Reimbursement</h4>
                        <span class="text-muted fs-7" id="modal-subtitle">Medical Reimbursement</span>
                    </div>
                </div>
                <div class="btn btn-icon btn-sm btn-light ms-auto" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>
            <div class="modal-body px-7 py-6" id="detailModalBody">
                <div class="text-center py-15">
                    <span class="spinner-border spinner-border-lg text-primary"></span>
                    <p class="text-gray-500 mt-4 fs-6">Memuat data...</p>
                </div>
            </div>
            <div class="modal-footer px-7 py-4" style="border-top: 1px solid var(--bs-gray-200);" id="modalFooter">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let table;
let detailModal;

const ROUTES = {
    pending : "{{ route('reimbursement-approval.pending') }}",
    detail  : "{{ url('reimbursement-approval') }}",
    approve : "{{ url('reimbursement-approval') }}",
    summary : "{{ route('reimbursement-approval.summary') }}"
};

$(document).ready(function() {
    detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
    $('#filter-company').select2({ placeholder: 'Semua Company' });

    initializeDataTable();
    loadStatistics();

    $('#filter-company').on('change', function() {
        table.ajax.reload();
        loadStatistics();
    });

    $('#search-input').on('keyup', function() {
        table.search(this.value).draw();
    });

    loadCompanyOptions();
});

function initializeDataTable() {
    table = $('#reimbursement-table').DataTable({
        processing: true,
        serverSide: false,
        ajax: {
            url: ROUTES.pending,
            type: 'GET',
            data: function(d) {
                return {
                    page      : Math.ceil(d.start / d.length) + 1,
                    per_page  : d.length,
                    company_id: $('#filter-company').val()
                };
            },
            dataSrc: function(json) {
                if (json.pagination) {
                    json.recordsTotal    = json.pagination.total;
                    json.recordsFiltered = json.pagination.total;
                }
                return json.data || [];
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Gagal Memuat Data', text: 'Tidak dapat terhubung ke server API.' });
            }
        },
        columns: [
            {
                data: 'karyawan',
                render: function(data) {
                    if (!data) return '<span class="text-muted">-</span>';
                    const initial = data.nama_lengkap ? data.nama_lengkap.charAt(0).toUpperCase() : 'U';
                    return `
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-circle symbol-35px overflow-hidden me-3">
                                <div class="symbol-label fs-5 fw-bold bg-light-primary text-primary">${initial}</div>
                            </div>
                            <div class="d-flex flex-column">
                                <span class="text-gray-800 fw-bold">${data.nama_lengkap || '-'}</span>
                                <span class="text-muted fs-7">NIK: ${data.nik || '-'}</span>
                            </div>
                        </div>`;
                }
            },
            {
                data: 'company',
                render: function(data) {
                    return data ? `<span class="text-gray-700">${data.company_name || '-'}</span>` : '-';
                }
            },
            {
                data: 'periode_slip',
                render: function(data) {
                    const date = new Date(data + '-01');
                    return `<span class="text-gray-700">${date.toLocaleDateString('id-ID', { year: 'numeric', month: 'short' })}</span>`;
                }
            },
            {
                data: 'total_amount',
                render: function(data) {
                    return `<span class="text-gray-800 fw-bold">Rp ${formatRupiah(data || 0)}</span>`;
                }
            },
            {
                data: 'status',
                render: function(data) {
                    return data
                        ? '<span class="badge badge-light-success">Approved</span>'
                        : '<span class="badge badge-light-warning">Pending</span>';
                }
            },
            {
                data: null,
                orderable: false,
                className: 'text-end pe-2',
                render: function(data, type, row) {
                    let buttons = `
                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                onclick="viewDetail(${row.id})" title="Lihat Detail">
                            <i class="ki-duotone ki-eye fs-5">
                                <span class="path1"></span><span class="path2"></span><span class="path3"></span>
                            </i>
                        </button>`;

                    if (!row.status) {
                        const nama = (row.karyawan?.nama_lengkap || 'Karyawan').replace(/'/g, "\\'");
                        buttons += `
                            <button type="button" class="btn btn-sm btn-icon btn-light-success btn-active-success ms-1"
                                    onclick="confirmApprove(${row.id}, '${nama}')" title="Approve">
                                <i class="ki-duotone ki-check-circle fs-5">
                                    <span class="path1"></span><span class="path2"></span>
                                </i>
                            </button>`;
                    }

                    return buttons;
                }
            }
        ],
        order: [[2, 'desc']],
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50], [10, 15, 25, 50]],
        language: {
            processing  : "Memuat data...",
            zeroRecords : "Tidak ada data reimbursement",
            emptyTable  : "Tidak ada data reimbursement",
            info        : "Menampilkan _START_ - _END_ dari _TOTAL_",
            infoEmpty   : "Menampilkan 0 - 0 dari 0",
            paginate: { next: "Selanjutnya", previous: "Sebelumnya" }
        }
    });
}

function loadStatistics() {
    $.get(ROUTES.summary, { company_id: $('#filter-company').val() }, function(response) {
        if (response.success && response.data) {
            $('#stat-pending').text(response.data.pending.count);
        }
    });
}

function loadCompanyOptions() {
    table.on('xhr', function() {
        const data = table.ajax.json();
        if (!data || !data.data) return;

        const companies = {};
        data.data.forEach(function(item) {
            if (item.company && item.company.absen_company_id) {
                companies[item.company.absen_company_id] = item.company.company_name;
            }
        });

        const $select    = $('#filter-company');
        const currentVal = $select.val();
        $select.find('option:not(:first)').remove();
        Object.keys(companies).forEach(function(id) {
            $select.append(new Option(companies[id], id));
        });
        if (currentVal) $select.val(currentVal).trigger('change.select2');
    });
}

function viewDetail(id) {
    resetModal();
    detailModal.show();

    $.get(ROUTES.detail + '/' + id, function(response) {
        if (response.success && response.data) {
            renderDetailContent(response.data);
        } else {
            showModalError('Data tidak ditemukan');
        }
    }).fail(function() {
        showModalError('Gagal memuat detail reimbursement');
    });
}

function renderDetailContent(data) {
    const header  = data.header;
    const childs  = data.childs;
    const balance = data.balance;

    const estimatedRemaining = balance
        ? (balance.sisa_budget || 0) - (header.total_amount || 0)
        : 0;

    $('#modal-subtitle').text(`${header.karyawan?.nama_lengkap || '-'} · ${formatPeriode(header.periode_slip)}`);

    let html = `
        <div class="row g-0 mb-6" style="border: 1px solid var(--bs-gray-200); border-radius: 10px; overflow: hidden;">
            <div class="col-md-3 px-5 py-4" style="border-right: 1px solid var(--bs-gray-200);">
                <div class="text-gray-500 fs-8 fw-semibold text-uppercase ls-1 mb-2">Karyawan</div>
                <div class="d-flex align-items-center gap-3">
                    <div class="symbol symbol-circle symbol-38px">
                        <div class="symbol-label fs-5 fw-bold bg-gray-100 text-gray-700">
                            ${(header.karyawan?.nama_lengkap || 'U').charAt(0).toUpperCase()}
                        </div>
                    </div>
                    <div>
                        <div class="fw-bold text-gray-800 fs-6 lh-1 mb-1">${header.karyawan?.nama_lengkap || '-'}</div>
                        <div class="text-muted fs-7">NIK: ${header.karyawan?.nik || '-'}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 px-5 py-4" style="border-right: 1px solid var(--bs-gray-200);">
                <div class="text-gray-500 fs-8 fw-semibold text-uppercase ls-1 mb-2">Company</div>
                <div class="fw-semibold text-gray-800 fs-6">${header.company?.company_name || '-'}</div>
            </div>
            <div class="col-md-3 px-5 py-4" style="border-right: 1px solid var(--bs-gray-200);">
                <div class="text-gray-500 fs-8 fw-semibold text-uppercase ls-1 mb-2">Periode Slip</div>
                <div class="fw-semibold text-gray-800 fs-6">${formatPeriode(header.periode_slip)}</div>
            </div>
            <div class="col-md-3 px-5 py-4">
                <div class="text-gray-500 fs-8 fw-semibold text-uppercase ls-1 mb-2">Status</div>
                ${header.status
                    ? '<span class="badge badge-light-success px-3 py-2">Approved</span>'
                    : '<span class="badge badge-light-warning px-3 py-2">Pending Approval</span>'}
            </div>
        </div>`;

    
    html += `
        <div style="border: 1px solid var(--bs-gray-200); border-radius: 10px; overflow: hidden;" class="mb-6">
            <div class="px-5 py-4 d-flex align-items-center justify-content-between"
                 style="border-bottom: 1px solid var(--bs-gray-200); background: var(--bs-gray-50);">
                <span class="fw-bold text-gray-700 fs-6">Detail Items</span>
                <span class="badge badge-light fs-7">${childs ? childs.length : 0} item</span>
            </div>
            <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                <table class="table table-row-gray-200 align-middle mb-0" style="min-width: 900px;">
                    <thead style="position: sticky; top: 0; z-index: 1; background: #fff;">
                        <tr class="text-gray-500 fs-8 fw-semibold text-uppercase" style="border-bottom: 2px solid var(--bs-gray-200);">
                            <th class="ps-5 py-3 w-30px">#</th>
                            <th class="py-3 min-w-90px">Tanggal</th>
                            <th class="py-3 min-w-130px">Nama Pasien</th>
                            <th class="py-3 min-w-100px">Status</th>
                            <th class="py-3 min-w-120px">Jenis Penyakit</th>
                            <th class="py-3 text-end min-w-110px">Tagihan Dokter</th>
                            <th class="py-3 text-end min-w-100px">Tagihan Obat</th>
                            <th class="py-3 text-end min-w-110px">Kacamata</th>
                            <th class="py-3 text-end min-w-90px">Gigi</th>
                            <th class="py-3 text-end pe-5 min-w-110px">Subtotal</th>
                            <th class="py-3 min-w-100px">Note</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 fs-7">`;

    if (childs && childs.length > 0) {
        childs.forEach((item, index) => {
            // ✅ Ambil nama penyakit dari relasi object, bukan string
            const namaPenyakit = item.jenis_penyakit
                ? (item.jenis_penyakit.kode ? '[' + item.jenis_penyakit.kode + '] ' : '') + item.jenis_penyakit.nama_penyakit
                : '-';

            html += `
                <tr>
                    <td class="ps-5 text-muted">${index + 1}</td>
                    <td class="fw-semibold">${item.tanggal || '-'}</td>
                    <td class="fw-semibold text-gray-800">${item.nama_reimbursement || '-'}</td>
                    <td><span class="text-gray-600">${item.status_keluarga || '-'}</span></td>
                    <td>${namaPenyakit}</td>
                    <td class="text-end">${item.tagihan_dokter   > 0 ? 'Rp&nbsp;' + formatRupiah(item.tagihan_dokter)   : '<span class="text-muted">—</span>'}</td>
                    <td class="text-end">${item.tagihan_obat     > 0 ? 'Rp&nbsp;' + formatRupiah(item.tagihan_obat)     : '<span class="text-muted">—</span>'}</td>
                    <td class="text-end">${item.tagihan_kacamata > 0 ? 'Rp&nbsp;' + formatRupiah(item.tagihan_kacamata) : '<span class="text-muted">—</span>'}</td>
                    <td class="text-end">${item.tagihan_gigi     > 0 ? 'Rp&nbsp;' + formatRupiah(item.tagihan_gigi)     : '<span class="text-muted">—</span>'}</td>
                    <td class="text-end pe-5 fw-bold text-gray-800">${item.formatted_subtotal || 'Rp 0'}</td>
                    <td class="text-muted">${item.note || '—'}</td>
                </tr>`;
        });
    } else {
        html += `
                <tr>
                    <td colspan="11" class="text-center text-muted py-10">
                        <i class="ki-duotone ki-document fs-3x text-gray-300 d-block mb-3">
                            <span class="path1"></span><span class="path2"></span>
                        </i>
                        Tidak ada item
                    </td>
                </tr>`;
    }

    html += `
                    </tbody>
                    <tfoot>
                        <tr style="border-top: 2px solid var(--bs-gray-200); background: var(--bs-gray-50);">
                            <td colspan="9" class="ps-5 py-4 text-end text-gray-600 fs-7 fw-bold text-uppercase">Grand Total</td>
                            <td class="text-end pe-5 py-4 fw-bold text-gray-800 fs-6">${header.formatted_total}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>`;

        if (balance) {
        const overBudget = estimatedRemaining < 0;
        html += `
        <div class="row g-0 " style="border: 1px solid var(--bs-gray-200); border-radius: 10px; overflow: hidden;">
            <div class="col-md-3 px-5 py-4" style="border-right: 1px solid var(--bs-gray-200);">
                <div class="text-gray-500 fs-8 fw-semibold text-uppercase ls-1 mb-1">Budget Claim ${balance.year || ''}</div>
                <div class="fw-bold text-gray-800 fs-5">${balance.formatted_budget_claim || 'Rp 0'}</div>
            </div>
            <div class="col-md-3 px-5 py-4" style="border-right: 1px solid var(--bs-gray-200);">
                <div class="text-gray-500 fs-8 fw-semibold text-uppercase ls-1 mb-1">Sisa Budget Saat Ini</div>
                <div class="fw-bold text-gray-800 fs-5">${balance.formatted_sisa_budget || 'Rp 0'}</div>
            </div>
            <div class="col-md-3 px-5 py-4" style="border-right: 1px solid var(--bs-gray-200);">
                <div class="text-gray-500 fs-8 fw-semibold text-uppercase ls-1 mb-1">Grand Total</div>
                <div class="fw-bold text-gray-800 fs-5">${header.formatted_total || 'Rp 0'}</div>
            </div>
            <div class="col-md-3 px-5 py-4">
                <div class="text-gray-500 fs-8 fw-semibold text-uppercase ls-1 mb-1">Estimasi Sisa Setelah Approve</div>
                <div class="fw-bold fs-5 ${overBudget ? 'text-danger' : 'text-gray-800'}">
                    ${formatCurrency(estimatedRemaining)}
                </div>
                ${overBudget ? '<div class="text-danger fs-8 mt-1"><i class="ki-duotone ki-information-5 fs-7 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>Melebihi budget tersedia</div>' : ''}
            </div>
        </div>`;
    }


    $('#detailModalBody').html(html);

    if (!header.status) {
        const nama = (header.karyawan?.nama_lengkap || 'Karyawan').replace(/'/g, "\\'");
        $('#modalFooter').html(`
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
            <button type="button" class="btn btn-dark btn-sm px-6"
                    onclick="confirmApproveFromModal(${header.id}, '${nama}')">
                <i class="ki-duotone ki-check-circle fs-4 me-1"><span class="path1"></span><span class="path2"></span></i>
                Approve Reimbursement
            </button>`);
    } else {
        $('#modalFooter').html(`<button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>`);
    }
}

function confirmApprove(id, namaKaryawan) {
    Swal.fire({
        title: 'Konfirmasi Approval',
        text: `Apakah Anda yakin ingin menyetujui reimbursement untuk ${namaKaryawan}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Setujui',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#50cd89',
        cancelButtonColor: '#f1416c',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) doApprove(id);
    });
}

function confirmApproveFromModal(id, namaKaryawan) {
    detailModal.hide();
    setTimeout(() => confirmApprove(id, namaKaryawan), 500);
}

function doApprove(id) {
    Swal.fire({
        title: 'Memproses...',
        html: 'Mohon tunggu...',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => Swal.showLoading()
    });

    $.ajax({
        url: ROUTES.approve + '/' + id + '/approve',
        type: 'PUT',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        contentType: 'application/json',
        data: JSON.stringify({}),
        success: function(response) {
            if (response.success) {
                Swal.fire({
                    icon: 'success', title: 'Berhasil!', text: response.message,
                    timer: 2000, showConfirmButton: false
                }).then(() => { table.ajax.reload(); loadStatistics(); });
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal!', text: response.message || 'Gagal approve' });
            }
        },
        error: function(xhr) {
            Swal.fire({ icon: 'error', title: 'Gagal!', text: xhr.responseJSON?.message || 'Terjadi kesalahan' });
        }
    });
}

function reloadTable() {
    table.ajax.reload();
    loadStatistics();
    toastr.success('Data berhasil dimuat ulang');
}

function resetModal() {
    $('#modal-subtitle').text('Medical Reimbursement');
    $('#detailModalBody').html(`
        <div class="text-center py-15">
            <span class="spinner-border spinner-border-lg text-primary"></span>
            <p class="text-gray-500 mt-4 fs-6">Memuat data...</p>
        </div>`);
    $('#modalFooter').html(`<button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>`);
}

function showModalError(message) {
    $('#detailModalBody').html(`
        <div class="d-flex align-items-center gap-3 p-5" style="border: 1px solid var(--bs-danger-light); border-radius: 10px; background: #fff5f8;">
            <i class="ki-duotone ki-cross-circle fs-2x text-danger">
                <span class="path1"></span><span class="path2"></span>
            </i>
            <div>
                <div class="fw-bold text-danger fs-6 mb-1">Gagal Memuat Data</div>
                <div class="text-gray-600 fs-7">${message}</div>
            </div>
        </div>`);
}

function formatRupiah(angka) {
    return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function formatCurrency(angka) {
    const formatted = Math.abs(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    return angka < 0 ? `- Rp ${formatted}` : `Rp ${formatted}`;
}

function formatPeriode(periodeSlip) {
    const date = new Date(periodeSlip + '-01');
    return date.toLocaleDateString('id-ID', { year: 'numeric', month: 'long' });
}

$('#detailModal').on('hidden.bs.modal', function() { resetModal(); });
</script>
@endpush
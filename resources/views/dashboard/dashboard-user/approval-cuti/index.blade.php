@extends('layouts.master')
@section('title', 'Persetujuan Cuti')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold mb-0">Persetujuan Cuti Bawahan</h3>
        </div>
    </div>

    {{-- Filter Section --}}
    <div class="card-body border-bottom">
        <form id="filterForm" class="row g-3">
            <div class="col-md-3">
                <label class="form-label fw-bold">Status</label>
                <select name="status" id="filterStatus" class="form-select form-select-solid">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Menunggu</option>
                    <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="reject" {{ request('status') == 'reject' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label fw-bold">Periode</label>
                <select name="filter" id="filterPeriod" class="form-select form-select-solid">
                    <option value="">Custom Range</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label fw-bold">Tanggal Mulai</label>
                <input type="date" name="start_date" id="filterStartDate" class="form-control form-control-solid" value="{{ request('start_date') }}">
            </div>
            
            <div class="col-md-2">
                <label class="form-label fw-bold">Tanggal Akhir</label>
                <input type="date" name="end_date" id="filterEndDate" class="form-control form-control-solid" value="{{ request('end_date') }}">
            </div>

            {{-- Di dalam card-body filter section, sebelum form --}}
            @if(isset($karyawanId) && $karyawanId)
                <input type="hidden" id="hiddenKaryawanId" value="{{ $karyawanId }}">
            @endif

            {{-- 🔥 TAMBAH INI --}}
            @if(isset($cutiId) && $cutiId)
                <input type="hidden" id="hiddenCutiId" value="{{ $cutiId }}">
            @endif
            <div class="col-md-2 d-flex align-items-end">
                <button type="button" id="btnFilter" class="btn btn-primary w-100">
                    <i class="ki-duotone ki-filter fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Filter
                </button>
            </div>
        </form>
    </div>

    <div class="card-body pt-0">
        <table id="approvalTable" class="table align-middle table-row-dashed fs-6 gy-5">
            <thead>
                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                    <th class="min-w-50px">No</th>
                    <th class="min-w-150px">Nama Karyawan</th>
                    <th class="min-w-150px">Kategori Cuti</th>
                    <th class="min-w-200px">Tanggal</th>
                    <th class="text-center min-w-100px">Jumlah Hari</th>
                    <th class="text-center min-w-100px">Status</th>
                    <th class="min-w-200px">Alasan</th>
                    <th class="min-w-200px">Note Approval</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

{{-- Modal Approve --}}
<div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Persetujuan Cuti</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="approveForm">
                <div class="modal-body py-10 px-lg-17">
                    <input type="hidden" name="id" id="cuti_id">
                    
                    {{-- Detail Pengajuan --}}
                    <div class="mb-7 p-5 bg-light-primary rounded">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Nama Karyawan</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_nama"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Kategori Cuti</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_kategori"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Tanggal Mulai</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_start"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Tanggal Selesai</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_end"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600">Jumlah Hari</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_hari"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="fs-7 fw-bold text-gray-600" id="saldoCutiSection" >Sisa Cuti (Periode <span id="saldo_periode"></span>)</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="saldo_total_sisa"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="fs-7 fw-bold text-gray-600">Alasan</label>
                                <div class="fs-6 fw-semibold text-gray-800" id="detail_alasan"></div>
                            </div>

                        </div>
                    </div>

                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Status Persetujuan</label>
                        <select name="status" id="status" class="form-select form-select-solid" required>
                            <option value="">Pilih Status</option>
                            <option value="approved">
                                <i class="ki-duotone ki-check"></i> Setujui
                            </option>
                            <option value="reject">
                                <i class="ki-duotone ki-cross"></i> Tolak
                            </option>
                        </select>
                        <div class="invalid-feedback" id="error-status"></div>
                    </div>

                   
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Simpan Persetujuan</span>
                        <span class="indicator-progress">Menyimpan...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    let table = $('#approvalTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('approvalcuti.data') }}",
            data: function(d) {
                d.status = $('#filterStatus').val();
                d.filter = $('#filterPeriod').val();
                d.start_date = $('#filterStartDate').val();
                d.end_date = $('#filterEndDate').val();
                 d.karyawan_id = $('#hiddenKaryawanId').val(); // 🔥 TAMBAH INI
                 d.cuti_id = $('#hiddenCutiId').val(); // 🔥 TAMBAH INI
            }
        },
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'nama_karyawan', name: 'nama_karyawan'},
            {data: 'kategori_cuti', name: 'kategori_cuti'},
            {data: 'tanggal', name: 'tanggal'},
            {data: 'jumlah_hari', name: 'jumlah_hari', className: 'text-center', orderable: false, searchable: false},
            {data: 'status_badge', name: 'status_badge', className: 'text-center', orderable: false, searchable: false},
            {data: 'alasan_cuti', name: 'alasan_cuti'},
            {data: 'note_approval', name: 'note_approval', orderable: false},
        ]
    });

    // Filter button click
    $('#btnFilter').on('click', function() {
        // Validasi date range jika menggunakan custom date
        const startDate = $('#filterStartDate').val();
        const endDate = $('#filterEndDate').val();
        const period = $('#filterPeriod').val();
        
        if (!period && startDate && endDate) {
            if (new Date(startDate) > new Date(endDate)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian!',
                    text: 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir',
                });
                return;
            }
        }
        
        table.ajax.reload();
    });

    // Filter status change - auto reload
    $('#filterStatus').on('change', function() {
        table.ajax.reload();
    });

    // Disable/enable date inputs when period is selected
    $('#filterPeriod').on('change', function() {
        if ($(this).val() !== '') {
            // Clear dan disable custom date
            $('#filterStartDate, #filterEndDate').val('').prop('disabled', true);
            // Auto reload ketika periode dipilih
            table.ajax.reload();
        } else {
            // Enable custom date
            $('#filterStartDate, #filterEndDate').prop('disabled', false);
        }
    });

    // Disable period when custom date is used
    $('#filterStartDate, #filterEndDate').on('change', function() {
        const startDate = $('#filterStartDate').val();
        const endDate = $('#filterEndDate').val();
        
        if (startDate || endDate) {
            // Clear dan disable period
            $('#filterPeriod').val('').prop('disabled', true);
        } else {
            // Enable period jika kedua date kosong
            if (!startDate && !endDate) {
                $('#filterPeriod').prop('disabled', false);
            }
        }
    });

    // Reset filter
    $('#btnReset').on('click', function() {
        $('#filterForm')[0].reset();
        $('#filterStartDate, #filterEndDate').prop('disabled', false);
        $('#filterPeriod').prop('disabled', false);
        table.ajax.reload();
    });

    // Trigger on page load if filter/status exists
    @if(request('filter') || request('status') || request('start_date') || request('end_date'))
        $(document).ready(function() {
            // Jika ada filter periode
            @if(request('filter'))
                $('#filterStartDate, #filterEndDate').prop('disabled', true);
            @endif
            
            // Jika ada custom date
            @if(request('start_date') || request('end_date'))
                $('#filterPeriod').prop('disabled', true);
                
                // 🔥 TAMBAH INI - Auto-fill tanggal
                @if(request('start_date'))
                    $('#filterStartDate').val('{{ request('start_date') }}');
                @endif
                
                @if(request('end_date'))
                    $('#filterEndDate').val('{{ request('end_date') }}');
                @endif
            @endif
            
            // 🔥 TAMBAH INI - Auto-fill status
            @if(request('status'))
                $('#filterStatus').val('{{ request('status') }}');
            @endif
        });
    @endif

    // Buka modal
    $(document).on('click', '.approveBtn', function() {
        const id = $(this).data('id');
        const nama = $(this).data('nama');
        const kategori = $(this).data('kategori');
        const start = $(this).data('start');
        const end = $(this).data('end');
        const hari = $(this).data('hari');
        const alasan = $(this).data('alasan');
        const karyawanId = $(this).data('karyawan-id'); // 🔥 TAMBAH INI
        
        // Set ID
        $('#cuti_id').val(id);
        
        // Set detail
        $('#detail_nama').text(nama);
        $('#detail_kategori').text(kategori);
        $('#detail_start').text(start);
        $('#detail_end').text(end);
        $('#detail_hari').text(hari + ' hari');
        $('#detail_alasan').text(alasan);
        
        // Reset form
        $('#approveForm')[0].reset();
        $('#cuti_id').val(id);
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        
        // 🔥 FETCH SALDO CUTI
        $('#saldoCutiSection').hide();
        $.ajax({
            url: `/approval-cuti/saldo/${karyawanId}`,
            type: 'GET',
            success: function(res) {
                if (res.success) {
                    $('#saldo_periode').text(res.data.periode_tahun);
                    let saldoText = res.data.sisa_cuti + ' hari';
                    if (res.data.sisa_rollover && parseFloat(res.data.sisa_rollover) > 0) {
                        saldoText += ' (+ Rollover ' + res.data.sisa_rollover + ' hari)';
                    }
                    $('#saldo_total_sisa').text(saldoText);
                    $('#saldoCutiSection').fadeIn();
                }
            },
            error: function() {
                console.log('Gagal memuat saldo cuti');
            }
        });
        
        $('#approveModal').modal('show');
    });

    // Submit approve
    $('#approveForm').on('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.attr('data-kt-indicator', 'on');
        submitBtn.prop('disabled', true);
        
        // Clear previous errors
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        
        const id = $('#cuti_id').val();
        
        $.ajax({
            url: `/approval-cuti/approve/${id}`,
            type: 'POST',
            data: $(this).serialize(),
            headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
            success: function(res) {
                submitBtn.removeAttr('data-kt-indicator');
                submitBtn.prop('disabled', false);
                
                if (res.success) {
                    $('#approveModal').modal('hide');
                    table.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        confirmButtonColor: '#3085d6',
                    });
                }
            },
            error: function(xhr) {
                submitBtn.removeAttr('data-kt-indicator');
                submitBtn.prop('disabled', false);
                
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
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: message,
                    });
                }
            }
        });
    });
});
</script>
@endpush
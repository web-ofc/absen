@extends('layouts.master')

@section('title', 'History PTKP Karyawan')

@section('content')
<!--begin::Card-->
<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2>History PTKP Karyawan</h2>
        </div>
        <div class="card-toolbar">
            <button type="button" class="btn btn-primary" id="btn-add">
                <i class="ki-duotone ki-plus fs-2"></i>
                Tambah Data
            </button>
        </div>
    </div>
    <!--end::Card header-->
    
    <!--begin::Card body-->
    <div class="card-body pt-0">
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="ptkp_history_table">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th width="50">No</th>
                    <th>NIK</th>
                    <th>Nama Karyawan</th>
                    <th>Tahun</th>
                    <th>Kriteria PTKP</th>
                    <th>Status PTKP</th>
                    <th>Besaran PTKP</th>
                    <th>Diupdate Oleh</th>
                    <th>Tanggal Dibuat</th>
                    <th width="150" class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-600 fw-semibold">
            </tbody>
        </table>
    </div>
    <!--end::Card body-->
</div>
<!--end::Card-->

<!--begin::Modal-->
<div class="modal fade" id="modal_form" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modal_title">Tambah Data</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            
            <form id="form_ptkp_history">
                @csrf
                <input type="hidden" id="id" name="id">
                <div class="modal-body py-10 px-lg-17">
                    <div class="scroll-y me-n7 pe-7">
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Karyawan</label>
                            <select class="form-select" name="karyawan_id" id="karyawan_id" data-control="select2" data-placeholder="Pilih Karyawan" data-dropdown-parent="#modal_form">
                                <option value="">Pilih Karyawan</option>
                                @foreach($karyawans as $karyawan)
                                    <option value="{{ $karyawan->id }}">{{ $karyawan->nik }} - {{ $karyawan->nama_lengkap }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-karyawan_id"></div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">PTKP</label>
                            <select class="form-select" name="ptkp_id" id="ptkp_id" data-control="select2" data-placeholder="Pilih PTKP" data-dropdown-parent="#modal_form">
                                <option value="">Pilih PTKP</option>
                                @foreach($ptkps as $ptkp)
                                    <option value="{{ $ptkp->id }}" data-besaran="{{ $ptkp->besaran_ptkp }}">{{ $ptkp->kriteria }} - {{ $ptkp->status }} (Rp {{ number_format($ptkp->besaran_ptkp, 0, ',', '.') }})</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-ptkp_id"></div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Tahun</label>
                            <input type="number" class="form-control" placeholder="Contoh: 2025" name="tahun" id="tahun" min="2000" max="2100" />
                            <div class="invalid-feedback" id="error-tahun"></div>
                            <div class="form-text">Masukkan tahun berlaku PTKP untuk karyawan ini</div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Info PTKP-->
                        <div class="alert alert-primary d-flex align-items-center p-5" id="ptkp_info" style="display: none !important;">
                            <i class="ki-duotone ki-shield-tick fs-2hx text-primary me-4">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <div class="d-flex flex-column">
                                <h4 class="mb-1 text-dark">Informasi PTKP</h4>
                                <span id="ptkp_detail"></span>
                            </div>
                        </div>
                        <!--end::Info PTKP-->
                    </div>
                </div>
                
                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btn-submit">
                        <span class="indicator-label">Simpan</span>
                        <span class="indicator-progress" style="display: none;">
                            Mohon tunggu...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--end::Modal-->
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Setup CSRF Token untuk semua AJAX request
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        
        let table;
        let isEdit = false;
        let editId = null;
        
        // Initialize Select2
        $('#karyawan_id').select2({
            dropdownParent: $('#modal_form')
        });
        
        $('#ptkp_id').select2({
            dropdownParent: $('#modal_form')
        });
        
        // Show PTKP info when PTKP selected
        $('#ptkp_id').on('change', function() {
            let selectedOption = $(this).find(':selected');
            let text = selectedOption.text();
            
            if ($(this).val()) {
                $('#ptkp_detail').html('<strong>PTKP Terpilih:</strong> ' + text);
                $('#ptkp_info').show();
            } else {
                $('#ptkp_info').hide();
            }
        });
        
        // Initialize DataTable
        table = $('#ptkp_history_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('ptkphistories.data') }}",
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'karyawan_nik', name: 'karyawan.nik'},
                {data: 'karyawan_nama', name: 'karyawan.nama_lengkap'},
                {data: 'tahun', name: 'tahun'},
                {data: 'ptkp_kriteria', name: 'ptkp.kriteria'},
                {data: 'ptkp_status', name: 'ptkp.status'},
                {data: 'besaran_ptkp', name: 'besaran_ptkp', orderable: false},
                {data: 'updated_by', name: 'updatedBy.name'},
                {
                    data: 'created_at', 
                    name: 'created_at',
                    render: function(data) {
                        return moment(data).format('DD/MM/YYYY HH:mm');
                    }
                },
                {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end'}
            ],
            order: [[3, 'desc'], [2, 'asc']], // Sort by tahun desc, nama asc
            language: {
                processing: '<span class="spinner-border spinner-border-sm align-middle ms-2"></span> Memuat...',
                emptyTable: 'Tidak ada data',
                info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
                infoFiltered: '(disaring dari _MAX_ total data)',
                lengthMenu: 'Tampilkan _MENU_ data',
                loadingRecords: 'Memuat...',
                search: 'Cari:',
                zeroRecords: 'Data tidak ditemukan',
                paginate: {
                    first: 'Pertama',
                    last: 'Terakhir',
                    next: 'Selanjutnya',
                    previous: 'Sebelumnya'
                }
            }
        });
        
        // Button Add
        $('#btn-add').click(function() {
            isEdit = false;
            editId = null;
            $('#modal_title').text('Tambah Data');
            $('#form_ptkp_history')[0].reset();
            $('#karyawan_id').val(null).trigger('change');
            $('#ptkp_id').val(null).trigger('change');
            $('#ptkp_info').hide();
            $('.form-control, .form-select').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            $('#modal_form').modal('show');
        });
        
        // Button Edit
        $(document).on('click', '.btn-edit', function() {
            let id = $(this).data('id');
            isEdit = true;
            editId = id;
            
            $.ajax({
                url: "{{ url('karyawan-ptkphistories') }}/" + id + "/edit",
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#modal_title').text('Edit Data');
                        $('#id').val(response.data.id);
                        $('#karyawan_id').val(response.data.karyawan_id).trigger('change');
                        $('#ptkp_id').val(response.data.ptkp_id).trigger('change');
                        $('#tahun').val(response.data.tahun);
                        $('.form-control, .form-select').removeClass('is-invalid');
                        $('.invalid-feedback').text('');
                        $('#modal_form').modal('show');
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil data'
                    });
                }
            });
        });
        
        // Form Submit
        $('#form_ptkp_history').submit(function(e) {
            e.preventDefault();
            
            let url = isEdit 
                ? "{{ url('karyawan-ptkphistories') }}/" + editId 
                : "{{ route('karyawan-ptkphistories.store') }}";
            
            // Get form data
            let karyawan_id = $('#karyawan_id').val();
            let ptkp_id = $('#ptkp_id').val();
            let tahun = $('#tahun').val();
            
            let formData = new FormData();
            formData.append('karyawan_id', karyawan_id);
            formData.append('ptkp_id', ptkp_id);
            formData.append('tahun', tahun);
            formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
            
            // Add method for Laravel
            if (isEdit) {
                formData.append('_method', 'PUT');
            }
            
            // Disable button and show spinner
            let btnSubmit = $('#btn-submit');
            btnSubmit.prop('disabled', true);
            btnSubmit.find('.indicator-label').hide();
            btnSubmit.find('.indicator-progress').show();
            
            // Clear previous errors
            $('.form-control, .form-select').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $('#modal_form').modal('hide');
                        table.ajax.reload();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 1500
                        });
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, value) {
                            $('#' + key).addClass('is-invalid');
                            $('#error-' + key).text(value[0]);
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON.message || 'Terjadi kesalahan'
                        });
                    }
                },
                complete: function() {
                    // Enable button and hide spinner
                    btnSubmit.prop('disabled', false);
                    btnSubmit.find('.indicator-label').show();
                    btnSubmit.find('.indicator-progress').hide();
                }
            });
        });
        
        // Button Delete
        $(document).on('click', '.btn-delete', function() {
            let id = $(this).data('id');
            
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data history PTKP akan dihapus secara permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('karyawan-ptkphistories') }}/" + id,
                        type: 'POST',
                        data: {
                            _method: 'DELETE',
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            if (response.success) {
                                table.ajax.reload();
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: response.message,
                                    showConfirmButton: false,
                                    timer: 1500
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: xhr.responseJSON.message || 'Terjadi kesalahan'
                            });
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
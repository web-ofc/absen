@extends('layouts.master')

@section('title', 'Data PTKP')

@section('content')
<!--begin::Card-->
<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2>Data PTKP (Penghasilan Tidak Kena Pajak)</h2>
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
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="ptkp_table">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th width="50">No</th>
                    <th>Kriteria</th>
                    <th>Status</th>
                    <th>Jenis TER</th>
                    <th>Besaran PTKP</th>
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
            
            <form id="form_ptkp">
                @csrf
                <input type="hidden" id="id" name="id">
                <div class="modal-body py-10 px-lg-17">
                    <div class="scroll-y me-n7 pe-7">
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Kriteria</label>
                            <input type="text" class="form-control" placeholder="Contoh: TK/0" name="kriteria" id="kriteria" />
                            <div class="invalid-feedback" id="error-kriteria"></div>
                            <div class="form-text">Kode kategori PTKP</div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Status</label>
                            <input type="text" class="form-control" placeholder="Contoh: Tidak Kawin/Tanggungan 0" name="status" id="status" />
                            <div class="invalid-feedback" id="error-status"></div>
                            <div class="form-text">Deskripsi status PTKP</div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Jenis TER</label>
                            <select class="form-select" name="jenis_ter_id" id="jenis_ter_id" data-control="select2" data-placeholder="Pilih Jenis TER" data-dropdown-parent="#modal_form">
                                <option value="">Pilih Jenis TER</option>
                                @foreach($jenisTers as $jenisTer)
                                    <option value="{{ $jenisTer->id }}">{{ $jenisTer->jenis_ter }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" id="error-jenis_ter_id"></div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">Besaran PTKP</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" class="form-control" placeholder="Contoh: 54.000.000" name="besaran_ptkp_display" id="besaran_ptkp_display" />
                                <input type="hidden" name="besaran_ptkp" id="besaran_ptkp" />
                            </div>
                            <div class="invalid-feedback" id="error-besaran_ptkp"></div>
                            <div class="form-text">Nominal penghasilan tidak kena pajak</div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Info PTKP-->
                        <div class="alert alert-primary d-flex align-items-center p-5" id="ptkp_info" style="display: none !important;">
                            <i class="ki-duotone ki-shield-tick fs-2hx text-primary me-4">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <div class="d-flex flex-column">
                                <h4 class="mb-1 text-dark">Preview PTKP</h4>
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
        
        // Format number dengan titik ribuan
        function formatRibuan(angka) {
            let number_string = angka.replace(/[^,\d]/g, '').toString();
            let split = number_string.split(',');
            let sisa = split[0].length % 3;
            let rupiah = split[0].substr(0, sisa);
            let ribuan = split[0].substr(sisa).match(/\d{3}/gi);
            
            if (ribuan) {
                let separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }
            
            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
            return rupiah;
        }
        
        // Format input Besaran PTKP
        $('#besaran_ptkp_display').on('keyup', function() {
            let value = $(this).val();
            let formatted = formatRibuan(value);
            $(this).val(formatted);
            
            // Set ke hidden input (angka mentah)
            let rawValue = value.replace(/\./g, '');
            $('#besaran_ptkp').val(rawValue);
            
            updatePtkpInfo();
        });
        
        // Initialize Select2
        $('#jenis_ter_id').select2({
            dropdownParent: $('#modal_form')
        });
        
        // Show PTKP info when inputs change
        function updatePtkpInfo() {
            let kriteria = $('#kriteria').val();
            let status = $('#status').val();
            let besaran = $('#besaran_ptkp').val();
            let jenisTer = $('#jenis_ter_id option:selected').text();
            
            if (kriteria && status && besaran && $('#jenis_ter_id').val()) {
                let besaranFormatted = new Intl.NumberFormat('id-ID', { 
                    style: 'currency', 
                    currency: 'IDR', 
                    minimumFractionDigits: 0 
                }).format(besaran);
                
                $('#ptkp_detail').html(
                    '<strong>Kriteria:</strong> ' + kriteria + '<br>' +
                    '<strong>Status:</strong> ' + status + '<br>' +
                    '<strong>Jenis TER:</strong> ' + jenisTer + '<br>' +
                    '<strong>Besaran:</strong> ' + besaranFormatted
                );
                $('#ptkp_info').show();
            } else {
                $('#ptkp_info').hide();
            }
        }
        
        $('#kriteria, #status, #jenis_ter_id').on('change keyup', function() {
            updatePtkpInfo();
        });
        
        // Initialize DataTable
        table = $('#ptkp_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('ptkp.data') }}",
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'kriteria', name: 'kriteria'},
                {data: 'status', name: 'status'},
                {data: 'jenis_ter', name: 'jenisTer.jenis_ter'},
                {data: 'besaran_ptkp_formatted', name: 'besaran_ptkp'},
                {
                    data: 'created_at', 
                    name: 'created_at',
                    render: function(data) {
                        return moment(data).format('DD/MM/YYYY HH:mm');
                    }
                },
                {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end'}
            ],
            order: [[1, 'asc']], // Sort by kriteria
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
            $('#form_ptkp')[0].reset();
            $('#jenis_ter_id').val(null).trigger('change');
            $('#besaran_ptkp_display').val('');
            $('#besaran_ptkp').val('');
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
                url: "{{ url('manage-ptkp') }}/" + id + "/edit",
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#modal_title').text('Edit Data');
                        $('#id').val(response.data.id);
                        $('#kriteria').val(response.data.kriteria);
                        $('#status').val(response.data.status);
                        $('#jenis_ter_id').val(response.data.jenis_ter_id).trigger('change');
                        
                        // Format dan set value besaran PTKP
                        $('#besaran_ptkp').val(response.data.besaran_ptkp);
                        $('#besaran_ptkp_display').val(formatRibuan(response.data.besaran_ptkp.toString()));
                        
                        $('.form-control, .form-select').removeClass('is-invalid');
                        $('.invalid-feedback').text('');
                        updatePtkpInfo();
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
        $('#form_ptkp').submit(function(e) {
            e.preventDefault();
            
            let url = isEdit 
                ? "{{ url('manage-ptkp') }}/" + editId 
                : "{{ route('manage-ptkp.store') }}";
            
            // Get form data
            let formData = new FormData();
            formData.append('kriteria', $('#kriteria').val());
            formData.append('status', $('#status').val());
            formData.append('jenis_ter_id', $('#jenis_ter_id').val());
            formData.append('besaran_ptkp', $('#besaran_ptkp').val()); // Send raw value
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
                text: "Data akan dihapus secara permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('manage-ptkp') }}/" + id,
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
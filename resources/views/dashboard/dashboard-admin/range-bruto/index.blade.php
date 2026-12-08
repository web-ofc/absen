@extends('layouts.master')

@section('title', 'Range Bruto')

@section('content')
<!--begin::Card-->
<div class="card">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2>Data Range Bruto TER</h2>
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
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="range_bruto_table">
            <thead>
                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                    <th width="50">No</th>
                    <th>Jenis TER</th>
                    <th>Min Bruto</th>
                    <th>Max Bruto</th>
                    <th>TER (%)</th>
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
            
            <form id="form_range_bruto">
                @csrf
                <input type="hidden" id="id" name="id">
                <div class="modal-body py-10 px-lg-17">
                    <div class="scroll-y me-n7 pe-7">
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
                        <div class="row">
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fs-6 fw-semibold mb-2">Min Bruto</label>
                                    <input type="text" class="form-control" placeholder="Contoh: 5.000.000" name="min_bruto_display" id="min_bruto_display" />
                                    <input type="hidden" name="min_bruto" id="min_bruto" />
                                    <div class="invalid-feedback" id="error-min_bruto"></div>
                                    <div class="form-text">Penghasilan bruto minimum (Rp)</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fs-6 fw-semibold mb-2">Max Bruto</label>
                                    <input type="text" class="form-control" placeholder="Contoh: 10.000.000" name="max_bruto_display" id="max_bruto_display" />
                                    <input type="hidden" name="max_bruto" id="max_bruto" />
                                    <div class="invalid-feedback" id="error-max_bruto"></div>
                                    <div class="form-text">Penghasilan bruto maksimum (Rp)</div>
                                </div>
                            </div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Input group-->
                        <div class="fv-row mb-7">
                            <label class="required fs-6 fw-semibold mb-2">TER (%)</label>
                            <input type="number" class="form-control" placeholder="Contoh: 5.5" name="ter" id="ter" min="0" max="100" step="0.01" />
                            <div class="invalid-feedback" id="error-ter"></div>
                            <div class="form-text">Tarif Efektif Rata-rata dalam persen (0-100)</div>
                        </div>
                        <!--end::Input group-->
                        
                        <!--begin::Info Range-->
                        <div class="alert alert-primary d-flex align-items-center p-5" id="range_info" style="display: none !important;">
                            <i class="ki-duotone ki-information-5 fs-2hx text-primary me-4">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                            <div class="d-flex flex-column">
                                <h4 class="mb-1 text-dark">Preview Range</h4>
                                <span id="range_detail"></span>
                            </div>
                        </div>
                        <!--end::Info Range-->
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

        // Format input Min Bruto
        $('#min_bruto_display').on('keyup', function() {
            let value = $(this).val();
            let formatted = formatRibuan(value);
            $(this).val(formatted);
            
            // Set ke hidden input (angka mentah)
            let rawValue = value.replace(/\./g, '');
            $('#min_bruto').val(rawValue);
            
            updateRangeInfo();
        });

        // Format input Max Bruto
        $('#max_bruto_display').on('keyup', function() {
            let value = $(this).val();
            let formatted = formatRibuan(value);
            $(this).val(formatted);
            
            // Set ke hidden input (angka mentah)
            let rawValue = value.replace(/\./g, '');
            $('#max_bruto').val(rawValue);
            
            updateRangeInfo();
        });

        // Initialize Select2
        $('#jenis_ter_id').select2({
            dropdownParent: $('#modal_form')
        });

        // Show range info when inputs change
        function updateRangeInfo() {
            let minBruto = $('#min_bruto').val();
            let maxBruto = $('#max_bruto').val();
            let ter = $('#ter').val();
            let jenisTer = $('#jenis_ter_id option:selected').text();
            
            if (minBruto && maxBruto && ter && $('#jenis_ter_id').val()) {
                let minFormatted = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(minBruto);
                let maxFormatted = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(maxBruto);
                
                $('#range_detail').html(
                    '<strong>Jenis TER:</strong> ' + jenisTer + '<br>' +
                    '<strong>Range:</strong> ' + minFormatted + ' - ' + maxFormatted + '<br>' +
                    '<strong>TER:</strong> ' + ter + '%'
                );
                $('#range_info').show();
            } else {
                $('#range_info').hide();
            }
        }

        $('#jenis_ter_id, #ter').on('change keyup', function() {
            updateRangeInfo();
        });
        
        // Initialize DataTable
        table = $('#range_bruto_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('rangebrutos.data') }}",
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'jenis_ter', name: 'jenisTer.jenis_ter'},
                {data: 'min_bruto_formatted', name: 'min_bruto'},
                {data: 'max_bruto_formatted', name: 'max_bruto'},
                {data: 'ter_formatted', name: 'ter'},
                {
                    data: 'created_at', 
                    name: 'created_at',
                    render: function(data) {
                        return moment(data).format('DD/MM/YYYY HH:mm');
                    }
                },
                {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end'}
            ],
            order: [[1, 'asc'], [2, 'asc']], // Sort by jenis_ter, then min_bruto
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
            $('#form_range_bruto')[0].reset();
            $('#jenis_ter_id').val(null).trigger('change');
            $('#min_bruto_display').val('');
            $('#max_bruto_display').val('');
            $('#min_bruto').val('');
            $('#max_bruto').val('');
            $('#range_info').hide();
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
                url: "{{ url('range-brutos') }}/" + id + "/edit",
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#modal_title').text('Edit Data');
                        $('#id').val(response.data.id);
                        $('#jenis_ter_id').val(response.data.jenis_ter_id).trigger('change');
                        
                        // Format dan set value
                        $('#min_bruto').val(response.data.min_bruto);
                        $('#max_bruto').val(response.data.max_bruto);
                        $('#min_bruto_display').val(formatRibuan(response.data.min_bruto.toString()));
                        $('#max_bruto_display').val(formatRibuan(response.data.max_bruto.toString()));
                        $('#ter').val(response.data.ter);
                        
                        $('.form-control, .form-select').removeClass('is-invalid');
                        $('.invalid-feedback').text('');
                        updateRangeInfo();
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
        $('#form_range_bruto').submit(function(e) {
            e.preventDefault();
            
            let url = isEdit 
                ? "{{ url('range-brutos') }}/" + editId 
                : "{{ route('range-brutos.store') }}";
            
            // Get form data
            let formData = new FormData();
            formData.append('jenis_ter_id', $('#jenis_ter_id').val());
            formData.append('min_bruto', $('#min_bruto').val());
            formData.append('max_bruto', $('#max_bruto').val());
            formData.append('ter', $('#ter').val());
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
                        if (errors) {
                            $.each(errors, function(key, value) {
                                $('#' + key).addClass('is-invalid');
                                $('#error-' + key).text(value[0]);
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: xhr.responseJSON.message || 'Terjadi kesalahan validasi'
                            });
                        }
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
                text: "Data range bruto akan dihapus secara permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('range-brutos') }}/" + id,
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
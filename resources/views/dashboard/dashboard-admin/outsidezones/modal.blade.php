<div class="modal fade" id="modal_form" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modal_title">Tambah Outside Zone</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="form_outsidezone">
                @csrf
                <input type="hidden" name="_method" id="method" value="POST">
                <input type="hidden" id="outsidezone_id">

                <div class="modal-body py-10 px-lg-17">
                    @if($isAdmin)
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Karyawan</label>
                        <select class="form-select form-select-solid" name="karyawan_id" id="karyawan_id" data-control="select2" data-dropdown-parent="#modal_form" data-placeholder="Pilih Karyawan">
                            <option value="">Pilih Karyawan</option>
                            @foreach(\App\Models\Karyawan::all() as $k)
                                <option value="{{ $k->id }}">{{ $k->nama_lengkap }} ({{ $k->nik }})</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" id="error-karyawan_id"></div>
                    </div>
                    @endif

                    <div class="row g-9 mb-7">
                        <div class="col-md-6 fv-row">
                            <label class="required fs-6 fw-semibold mb-2">Tanggal Mulai</label>
                            <input type="date" class="form-control form-control-solid" name="start_date" id="start_date">
                            <div class="invalid-feedback" id="error-start_date"></div>
                        </div>

                        <div class="col-md-6 fv-row">
                            <label class="required fs-6 fw-semibold mb-2">Tanggal Selesai</label>
                            <input type="date" class="form-control form-control-solid" name="end_date" id="end_date">
                            <div class="invalid-feedback" id="error-end_date"></div>
                        </div>
                    </div>

                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Alasan</label>
                        <textarea class="form-control form-control-solid" name="alasan" id="alasan" rows="4" placeholder="Masukkan alasan outside zone..."></textarea>
                        <div class="invalid-feedback" id="error-alasan"></div>
                        <div class="form-text">Maksimal 500 karakter</div>
                    </div>

                    @if($isAdmin)
                    <div class="fv-row mb-7">
                        <label class="fs-6 fw-semibold mb-2">Status</label>
                        <select class="form-select form-select-solid" name="status" id="status">
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="reject">Rejected</option>
                        </select>
                        <div class="invalid-feedback" id="error-status"></div>
                    </div>
                    @endif
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
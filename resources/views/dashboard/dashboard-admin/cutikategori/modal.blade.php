<div class="modal fade" id="modal_form" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold" id="modal_title">Tambah Kategori Cuti</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="form_cuti">
                @csrf
                <input type="hidden" name="_method" id="method" value="POST">
                <input type="hidden" id="cuti_id">

                <div class="modal-body py-10 px-lg-17">
                    <div class="fv-row mb-7">
                        <label class="required fs-6 fw-semibold mb-2">Kategori Cuti</label>
                        <input type="text" class="form-control form-control-solid" name="kategori_cuti" id="kategori_cuti" placeholder="Masukkan kategori cuti">
                        <div class="invalid-feedback" id="error-kategori_cuti"></div>
                    </div>

                     <!--begin::Input Deskripsi-->
                    <div class="mb-5">
                        <label for="deskripsi" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" placeholder="Deskripsi kategori cuti (opsional)"></textarea>
                        <div class="invalid-feedback" id="error-deskripsi"></div>
                    </div>
                    <!--end::Input Deskripsi-->

                    <div class="mb-5">
                        <label for="max_hari" class="form-label">Maksimal hari per pengajuan</label>
                        <input type="number" min="1" max="365" class="form-control" id="max_hari" name="max_hari" placeholder="Kosongkan bila tidak dibatasi">
                        <div class="form-text">Dihitung per hari kerja (libur &amp; tanggal merah tidak dihitung). Contoh: Cuti Menikah 3.</div>
                        <div class="invalid-feedback" id="error-max_hari"></div>
                    </div>
                    
                    <div class="fv-row mb-7">
                        <label class="fs-6 fw-semibold mb-2">Status Saldo</label>
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" id="status_saldo" name="status_saldo" />
                            <label class="form-check-label" for="status_saldo">Potong jatah cuti</label>
                        </div>
                        <div class="invalid-feedback" id="error-status_saldo"></div>
                    </div>

                    <div class="fv-row mb-7">
                        <label class="fs-6 fw-semibold mb-2">is_half_day</label>
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" id="is_half_day" name="is_half_day" />
                            <label class="form-check-label" for="is_half_day">is_half_day</label>
                        </div>
                        <div class="invalid-feedback" id="error-is_half_day"></div>
                    </div>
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
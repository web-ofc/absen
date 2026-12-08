<div class="modal fade" id="modal_approve" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-550px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Proses Persetujuan</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>

            <form id="form_approve">
                @csrf
                <input type="hidden" id="approve_id">

                <div class="modal-body py-10 px-lg-17">
                    <div class="alert alert-info d-flex align-items-center p-5 mb-7">
                        <i class="ki-duotone ki-shield-tick fs-2hx text-info me-4">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        <div class="d-flex flex-column">
                            <h4 class="mb-1 text-dark">Informasi</h4>
                            <span>Pilih approve untuk menyetujui atau reject untuk menolak pengajuan outside zone ini.</span>
                        </div>
                    </div>

                    <div class="fv-row mb-7">
                        <label class="fs-6 fw-semibold mb-2">Catatan (Opsional)</label>
                        <textarea class="form-control form-control-solid" name="approve_note" id="approve_note" rows="3" placeholder="Tambahkan catatan jika diperlukan..."></textarea>
                        <div class="invalid-feedback" id="error-approve_note"></div>
                    </div>
                </div>

                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger me-2" id="btn_reject" data-status="reject">
                        <i class="ki-duotone ki-cross-circle fs-3">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        Reject
                    </button>
                    <button type="button" class="btn btn-success" id="btn_approve" data-status="approved">
                        <i class="ki-duotone ki-check-circle fs-3">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        Approve
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
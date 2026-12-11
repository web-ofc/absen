<?php

namespace App\Support;

/**
 * Siapa yang boleh menyetujui reimbursement (data di aplikasi payroll).
 * Sama dengan aturan halaman web /reimbursement-approval.
 */
final class ReimbursementAccess
{
    /** karyawan_id penyetuju reimbursement. */
    public const APPROVER_KARYAWAN_IDS = [6];

    public static function canApprove(?object $user): bool
    {
        return $user && $user->karyawan_id
            && in_array((int) $user->karyawan_id, self::APPROVER_KARYAWAN_IDS, true);
    }
}

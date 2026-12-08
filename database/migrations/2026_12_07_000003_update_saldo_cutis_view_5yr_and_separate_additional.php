<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Perubahan aturan:
     * 1. Bonus +1 berlaku untuk masa kerja 5 tahun (muncul di Januari periode berikutnya: tahun_periode - YEAR(start_date_cuti) >= 6).
     *    Bonus +2 tetap untuk 10 tahun (muncul di Januari periode berikutnya: >= 11).
     * 2. Bonus dipisah ke kolom tersendiri `additional_cuti` (TIDAK digabung ke `jatah_tahunan` maupun `jatah_berjalan`).
     *    - `jatah_tahunan`  : murni jatah tahunan reguler (12 atau prorata cutoff 1-23).
     *    - `jatah_berjalan` : murni jatah berjalan reguler s/d bulan ini (maks 12).
     *    - `additional_cuti`: bonus masa kerja yang aktif pada periode tersebut (+1 / +2 mulai 1 Jan, 0 jika belum_aktif).
     *    - `sisa_cuti`      : jatah_berjalan + additional_cuti + balance_cuti - cuti_terpakai.
     */
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS saldo_cutis_view');

        DB::statement("
            CREATE VIEW saldo_cutis_view AS
            WITH eligible_karyawan AS (
                SELECT
                    k.id AS karyawan_id,
                    k.start_date_cuti,
                    CASE
                        WHEN DAY(k.start_date_cuti) <= 23
                            THEN CAST(DATE_FORMAT(k.start_date_cuti, '%Y-%m-01') AS DATE)
                        ELSE DATE_ADD(CAST(DATE_FORMAT(k.start_date_cuti, '%Y-%m-01') AS DATE), INTERVAL 1 MONTH)
                    END AS effective_start_date
                FROM karyawans k
                INNER JOIN v_kontrak_karyawan_terakhir vk ON vk.karyawan_id = k.id
                INNER JOIN jenis_kontraks jk ON jk.id = vk.jenis_kontrak_id
                WHERE k.status_resign = 0
                  AND k.start_date_cuti IS NOT NULL
                  AND jk.hidden_fitur_cuti = 0
            ),
            cuti_usage AS (
                SELECT
                    p.karyawan_id,
                    p.periodecuti_id AS periode_cuti_id,
                    SUM(
                        CASE
                            WHEN c.is_half_day = 1 THEN (DATEDIFF(p.end_date, p.start_date) + 1) * 0.5
                            ELSE (DATEDIFF(p.end_date, p.start_date) + 1) * 1.0
                        END
                    ) AS cuti_terpakai
                FROM pengajuan_cutis p
                INNER JOIN cutis c ON c.id = p.cuti_id
                WHERE p.status = 'approved'
                  AND c.status_saldo = 1
                  AND p.periodecuti_id IS NOT NULL
                GROUP BY p.karyawan_id, p.periodecuti_id
            ),
            balance_agg AS (
                SELECT
                    bc.karyawan_id,
                    bc.periodecuti_id AS periode_cuti_id,
                    SUM(bc.balance_amount) AS balance_cuti
                FROM balance_cutis bc
                GROUP BY bc.karyawan_id, bc.periodecuti_id
            ),
            base_calc AS (
                SELECT
                    ek.karyawan_id,
                    pc.id AS periode_cuti_id,
                    pc.periode_tahun,
                    ek.start_date_cuti,
                    ek.effective_start_date,
                    CAST(SUBSTRING_INDEX(pc.periode_tahun, ' - ', 1) AS UNSIGNED) AS tahun_periode,
                    pc.expired_cuti_start,
                    pc.expired_cuti_end,
                    GREATEST(0, CAST(SUBSTRING_INDEX(pc.periode_tahun, ' - ', 1) AS SIGNED) - YEAR(ek.start_date_cuti)) AS masa_kerja_tahun,
                    CASE
                        WHEN (CAST(SUBSTRING_INDEX(pc.periode_tahun, ' - ', 1) AS SIGNED) - YEAR(ek.start_date_cuti)) >= 11 THEN 2.0
                        WHEN (CAST(SUBSTRING_INDEX(pc.periode_tahun, ' - ', 1) AS SIGNED) - YEAR(ek.start_date_cuti)) >= 6  THEN 1.0
                        ELSE 0.0
                    END AS bonus_masa_kerja,
                    COALESCE(cu.cuti_terpakai, 0.0) AS cuti_terpakai,
                    COALESCE(ba.balance_cuti, 0.0) AS balance_cuti
                FROM eligible_karyawan ek
                CROSS JOIN periode_cutis pc
                LEFT JOIN cuti_usage cu
                    ON cu.karyawan_id = ek.karyawan_id
                   AND cu.periode_cuti_id = pc.id
                LEFT JOIN balance_agg ba
                    ON ba.karyawan_id = ek.karyawan_id
                   AND ba.periode_cuti_id = pc.id
            ),
            jatah_calc AS (
                SELECT
                    bc.*,
                    -- Murni jatah tahunan reguler (TIDAK digabung bonus additional)
                    CASE
                        WHEN YEAR(bc.effective_start_date) < bc.tahun_periode
                            THEN 12.0
                        WHEN YEAR(bc.effective_start_date) = bc.tahun_periode
                            THEN (12 - MONTH(bc.effective_start_date) + 1) * 1.0
                        ELSE 0.0
                    END AS jatah_tahunan
                FROM base_calc bc
            ),
            final_calc AS (
                SELECT
                    jc.*,
                    -- Murni jatah berjalan reguler s/d bulan ini (TIDAK digabung bonus additional)
                    CASE
                        WHEN YEAR(CURDATE()) < jc.tahun_periode THEN 0.0
                        WHEN YEAR(CURDATE()) = jc.tahun_periode THEN
                            CASE
                                WHEN YEAR(jc.effective_start_date) < jc.tahun_periode
                                    THEN MONTH(CURDATE()) * 1.0
                                WHEN YEAR(jc.effective_start_date) = jc.tahun_periode
                                    AND MONTH(CURDATE()) >= MONTH(jc.effective_start_date)
                                    THEN (MONTH(CURDATE()) - MONTH(jc.effective_start_date) + 1) * 1.0
                                ELSE 0.0
                            END
                        ELSE jc.jatah_tahunan
                    END AS jatah_berjalan,
                    -- Additional cuti (bonus 5 thn = +1, 10 thn = +2), aktif penuh mulai 1 Januari tahun periode
                    CASE
                        WHEN YEAR(CURDATE()) < jc.tahun_periode THEN 0.0
                        ELSE jc.bonus_masa_kerja
                    END AS additional_cuti,
                    CASE
                        WHEN CURDATE() < jc.expired_cuti_start THEN 'belum_aktif'
                        WHEN CURDATE() > jc.expired_cuti_end   THEN 'expired'
                        WHEN YEAR(CURDATE()) > jc.tahun_periode THEN 'rollover'
                        ELSE 'aktif'
                    END AS status_periode
                FROM jatah_calc jc
            )
            SELECT
                fc.karyawan_id,
                fc.periode_cuti_id,
                fc.periode_tahun,
                fc.start_date_cuti,
                fc.masa_kerja_tahun,
                fc.bonus_masa_kerja,
                fc.jatah_tahunan,
                fc.jatah_berjalan,
                fc.additional_cuti,
                fc.balance_cuti,
                fc.cuti_terpakai,
                ROUND((fc.jatah_berjalan + fc.additional_cuti + fc.balance_cuti - fc.cuti_terpakai), 2) AS sisa_cuti,
                fc.status_periode,
                fc.expired_cuti_start,
                fc.expired_cuti_end
            FROM final_calc fc
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak drop view agar tidak memutus aplikasi; jalankan ulang migration sebelumnya bila ingin revert
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Hapus view duplikat sampah
        DB::statement('DROP VIEW IF EXISTS saldo_cutis_view_terbaru');
        DB::statement('DROP VIEW IF EXISTS testing');

        // 2. Tambah index penunjang performa agregasi di saldo_cutis_view
        $this->ensureIndex('pengajuan_cutis', 'idx_pc_karyawan_periode_status', '(karyawan_id, periodecuti_id, status)');
        $this->ensureIndex('balance_cutis', 'idx_bc_karyawan_periode', '(karyawan_id, periodecuti_id)');

        // 3. Bangun ulang saldo_cutis_view yang ringkas, murni per-periode, berbasis start_date_cuti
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
                        WHEN (CAST(SUBSTRING_INDEX(pc.periode_tahun, ' - ', 1) AS SIGNED) - YEAR(ek.start_date_cuti)) >= 7  THEN 1.0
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
                    CASE
                        WHEN YEAR(bc.effective_start_date) < bc.tahun_periode
                            THEN 12.0 + bc.bonus_masa_kerja
                        WHEN YEAR(bc.effective_start_date) = bc.tahun_periode
                            THEN (12 - MONTH(bc.effective_start_date) + 1) * 1.0
                        ELSE 0.0
                    END AS jatah_tahunan
                FROM base_calc bc
            ),
            final_calc AS (
                SELECT
                    jc.*,
                    CASE
                        WHEN YEAR(CURDATE()) < jc.tahun_periode THEN 0.0
                        WHEN YEAR(CURDATE()) = jc.tahun_periode THEN
                            CASE
                                WHEN YEAR(jc.effective_start_date) < jc.tahun_periode
                                    THEN (MONTH(CURDATE()) * 1.0) + jc.bonus_masa_kerja
                                WHEN YEAR(jc.effective_start_date) = jc.tahun_periode
                                    AND MONTH(CURDATE()) >= MONTH(jc.effective_start_date)
                                    THEN (MONTH(CURDATE()) - MONTH(jc.effective_start_date) + 1) * 1.0
                                ELSE 0.0
                            END
                        ELSE jc.jatah_tahunan
                    END AS jatah_berjalan,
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
                fc.balance_cuti,
                fc.cuti_terpakai,
                ROUND((fc.jatah_berjalan + fc.balance_cuti - fc.cuti_terpakai), 2) AS sisa_cuti,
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
        DB::statement('DROP VIEW IF EXISTS saldo_cutis_view');
    }

    private function ensureIndex(string $table, string $indexName, string $columnsSql): void
    {
        $exists = DB::selectOne("
            SELECT COUNT(1) AS cnt
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND INDEX_NAME = ?
        ", [$table, $indexName]);

        if (!$exists || (int) $exists->cnt === 0) {
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` {$columnsSql}");
        }
    }
};

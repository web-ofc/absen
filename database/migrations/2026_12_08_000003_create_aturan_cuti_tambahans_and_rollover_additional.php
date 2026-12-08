<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuti additional:
     * 1. Aturannya diatur HR lewat tabel aturan_cuti_tambahans (tidak lagi ditulis mati di view).
     * 2. Masa kerja = tahun periode - YEAR(start_date_cuti).
     * 3. Additional menempel di periode tersebut dan baru terbuka 1 Januari tahun berikutnya (masa rollover).
     * 4. Bila beberapa aturan cocok, dipakai jumlah hari terbesar.
     */
    public function up(): void
    {
        if (!Schema::hasTable('aturan_cuti_tambahans')) {
            Schema::create('aturan_cuti_tambahans', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('min_tahun');
                $table->decimal('jumlah_hari', 3, 1);
                // Tahun awal periode pertama yang memakai aturan ini; kosong = semua periode
                $table->unsignedSmallInteger('berlaku_mulai_tahun')->nullable();
                $table->string('keterangan')->nullable();
                $table->timestamps();
            });

            $now = now();
            DB::table('aturan_cuti_tambahans')->insert([
                // Aturan lama dipertahankan agar saldo periode sebelum 2026 tidak berubah
                ['min_tahun' => 6, 'jumlah_hari' => 1, 'berlaku_mulai_tahun' => null, 'keterangan' => 'Aturan lama', 'created_at' => $now, 'updated_at' => $now],
                ['min_tahun' => 5, 'jumlah_hari' => 1, 'berlaku_mulai_tahun' => 2026, 'keterangan' => 'Masa kerja 5 tahun', 'created_at' => $now, 'updated_at' => $now],
                ['min_tahun' => 10, 'jumlah_hari' => 2, 'berlaku_mulai_tahun' => 2026, 'keterangan' => 'Masa kerja 10 tahun', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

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
                    COALESCE((
                        SELECT MAX(a.jumlah_hari)
                        FROM aturan_cuti_tambahans a
                        WHERE (a.berlaku_mulai_tahun IS NULL
                               OR CAST(SUBSTRING_INDEX(pc.periode_tahun, ' - ', 1) AS SIGNED) >= a.berlaku_mulai_tahun)
                          AND CAST(SUBSTRING_INDEX(pc.periode_tahun, ' - ', 1) AS SIGNED) - YEAR(ek.start_date_cuti) >= a.min_tahun
                    ), 0.0) AS bonus_masa_kerja,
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
                    -- Additional milik periode ini baru terbuka saat periode memasuki rollover (1 Januari berikutnya)
                    CASE
                        WHEN YEAR(CURDATE()) <= jc.tahun_periode THEN 0.0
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

    public function down(): void
    {
        // View tidak di-drop agar aplikasi tidak terputus; tabel aturan dipertahankan.
    }
};

<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("DROP VIEW IF EXISTS saldo_cutis_view");
        
        DB::statement("
            CREATE VIEW saldo_cutis_view AS
            SELECT 
                k.id AS karyawan_id,
                pc.id AS periode_cuti_id,
                pc.periode_tahun,
                
                -- Total jatah per tahun (12 hari atau prorata kalo baru join)
                CASE 
                    WHEN YEAR(k.join_date) = pc.periode_tahun
                    THEN 
                        CASE
                            WHEN MONTH(k.join_date) = 1 THEN 12.0
                            ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                        END
                    WHEN YEAR(k.join_date) < pc.periode_tahun
                    THEN 12.0
                    ELSE 0.0
                END AS total_jatah_pertahun,
                
                -- Jatah yang SUDAH BISA DIPAKAI (bertambah tiap bulan)
                CASE 
                    WHEN YEAR(k.join_date) < pc.periode_tahun
                    THEN CASE
                        WHEN YEAR(CURDATE()) < pc.periode_tahun THEN 0.0
                        WHEN YEAR(CURDATE()) = pc.periode_tahun
                        THEN LEAST(MONTH(CURDATE()), 12) * 1.0
                        ELSE 12.0
                    END
                    
                    WHEN YEAR(k.join_date) = pc.periode_tahun
                    THEN CASE
                        WHEN YEAR(CURDATE()) < pc.periode_tahun THEN 0.0
                        WHEN YEAR(CURDATE()) = pc.periode_tahun
                        THEN CASE
                            WHEN MONTH(CURDATE()) >= MONTH(k.join_date)
                            THEN LEAST(MONTH(CURDATE()) - MONTH(k.join_date) + 1, 12 - MONTH(k.join_date) + 1) * 1.0
                            ELSE 0.0
                        END
                        WHEN YEAR(CURDATE()) > pc.periode_tahun
                        THEN 
                            CASE
                                WHEN MONTH(k.join_date) = 1 THEN 12.0
                                ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                            END
                        ELSE 0.0
                    END
                    
                    ELSE 0.0
                END AS sudah_bisa_dipakai_bulan_ini,
                
                -- Sisa cuti PERIODE LALU yang dibawa ke periode ini (rollover mentah)
                -- CEK expired_cuti_end dari PERIODE SEBELUMNYA!
                -- TETAP pakai GREATEST(0, ...) karena rollover gak bisa minus
                CASE
                    WHEN YEAR(k.join_date) < pc.periode_tahun
                    THEN
                        CASE
                            WHEN EXISTS (
                                SELECT 1 FROM periode_cutis pc_prev 
                                WHERE pc_prev.periode_tahun = pc.periode_tahun - 1
                                AND CURDATE() <= pc_prev.expired_cuti_end
                            )
                            THEN
                                GREATEST(0,
                                    CASE
                                        WHEN YEAR(k.join_date) = pc.periode_tahun - 1
                                        THEN 
                                            CASE
                                                WHEN MONTH(k.join_date) = 1 THEN 12.0
                                                ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                            END
                                        WHEN YEAR(k.join_date) < pc.periode_tahun - 1
                                        THEN 12.0
                                        ELSE 0.0
                                    END - 
                                    COALESCE((
                                        SELECT SUM(
                                            CASE 
                                                WHEN c2.is_half_day = 1 THEN 0.5
                                                ELSE DATEDIFF(p2.end_date, p2.start_date) + 1
                                            END
                                        )
                                        FROM pengajuan_cutis p2
                                        JOIN cutis c2 ON c2.id = p2.cuti_id
                                        WHERE p2.karyawan_id = k.id
                                        AND p2.status = 'approved'
                                        AND c2.status_saldo = 1
                                        AND YEAR(p2.start_date) = pc.periode_tahun - 1
                                    ), 0)
                                )
                            ELSE 0.0
                        END
                    ELSE 0.0
                END AS bawaan_dari_tahun_lalu,
                
                -- Total hari cuti yang sudah dipakai di PERIODE/TAHUN ini
                COALESCE((
                    SELECT SUM(
                        CASE 
                            WHEN c.is_half_day = 1 THEN 0.5
                            ELSE DATEDIFF(p.end_date, p.start_date) + 1
                        END
                    )
                    FROM pengajuan_cutis p
                    JOIN cutis c ON c.id = p.cuti_id
                    WHERE p.karyawan_id = k.id
                    AND p.status = 'approved'
                    AND c.status_saldo = 1
                    AND YEAR(p.start_date) = pc.periode_tahun
                ), 0) AS total_sudah_dipakai_tahun_ini,
                
                -- Sisa bawaan periode lalu setelah dipotong pemakaian (FIFO)
                -- BISA MINUS kalo over-limit
                (
                    CASE
                        WHEN YEAR(k.join_date) < pc.periode_tahun
                        THEN
                            CASE
                                WHEN EXISTS (
                                    SELECT 1 FROM periode_cutis pc_prev 
                                    WHERE pc_prev.periode_tahun = pc.periode_tahun - 1
                                    AND CURDATE() <= pc_prev.expired_cuti_end
                                )
                                THEN
                                    -- Rollover mentah
                                    GREATEST(0,
                                        CASE
                                            WHEN YEAR(k.join_date) = pc.periode_tahun - 1
                                            THEN 
                                                CASE
                                                    WHEN MONTH(k.join_date) = 1 THEN 12.0
                                                    ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                                END
                                            WHEN YEAR(k.join_date) < pc.periode_tahun - 1
                                            THEN 12.0
                                            ELSE 0.0
                                        END - 
                                        COALESCE((
                                            SELECT SUM(
                                                CASE 
                                                    WHEN c2.is_half_day = 1 THEN 0.5
                                                    ELSE DATEDIFF(p2.end_date, p2.start_date) + 1
                                                END
                                            )
                                            FROM pengajuan_cutis p2
                                            JOIN cutis c2 ON c2.id = p2.cuti_id
                                            WHERE p2.karyawan_id = k.id
                                            AND p2.status = 'approved'
                                            AND c2.status_saldo = 1
                                            AND YEAR(p2.start_date) = pc.periode_tahun - 1
                                        ), 0)
                                    ) - 
                                    -- Dikurangi pemakaian tahun ini (FIFO: pakai rollover dulu)
                                    LEAST(
                                        GREATEST(0,
                                            CASE
                                                WHEN YEAR(k.join_date) = pc.periode_tahun - 1
                                                THEN 
                                                    CASE
                                                        WHEN MONTH(k.join_date) = 1 THEN 12.0
                                                        ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                                    END
                                                WHEN YEAR(k.join_date) < pc.periode_tahun - 1
                                                THEN 12.0
                                                ELSE 0.0
                                            END - 
                                            COALESCE((
                                                SELECT SUM(
                                                    CASE 
                                                        WHEN c2.is_half_day = 1 THEN 0.5
                                                        ELSE DATEDIFF(p2.end_date, p2.start_date) + 1
                                                    END
                                                )
                                                FROM pengajuan_cutis p2
                                                JOIN cutis c2 ON c2.id = p2.cuti_id
                                                WHERE p2.karyawan_id = k.id
                                                AND p2.status = 'approved'
                                                AND c2.status_saldo = 1
                                                AND YEAR(p2.start_date) = pc.periode_tahun - 1
                                            ), 0)
                                        ),
                                        COALESCE((
                                            SELECT SUM(
                                                CASE 
                                                    WHEN c.is_half_day = 1 THEN 0.5
                                                    ELSE DATEDIFF(p.end_date, p.start_date) + 1
                                                END
                                            )
                                            FROM pengajuan_cutis p
                                            JOIN cutis c ON c.id = p.cuti_id
                                            WHERE p.karyawan_id = k.id
                                            AND p.status = 'approved'
                                            AND c.status_saldo = 1
                                            AND YEAR(p.start_date) = pc.periode_tahun
                                        ), 0)
                                    )
                                ELSE 0.0
                            END
                        ELSE 0.0
                    END
                ) AS sisa_bawaan_tahun_lalu,
                
                -- Berapa hari yang diambil DARI JATAH TAHUN INI (setelah FIFO dari tahun lalu)
                -- BISA MINUS kalo over-limit (minus = masih ada rollover yang belum terpakai)
                (
                    COALESCE((
                        SELECT SUM(
                            CASE 
                                WHEN c.is_half_day = 1 THEN 0.5
                                ELSE DATEDIFF(p.end_date, p.start_date) + 1
                            END
                        )
                        FROM pengajuan_cutis p
                        JOIN cutis c ON c.id = p.cuti_id
                        WHERE p.karyawan_id = k.id
                        AND p.status = 'approved'
                        AND c.status_saldo = 1
                        AND YEAR(p.start_date) = pc.periode_tahun
                    ), 0) - 
                    CASE
                        WHEN YEAR(k.join_date) < pc.periode_tahun
                        THEN
                            CASE
                                WHEN EXISTS (
                                    SELECT 1 FROM periode_cutis pc_prev 
                                    WHERE pc_prev.periode_tahun = pc.periode_tahun - 1
                                    AND CURDATE() <= pc_prev.expired_cuti_end
                                )
                                THEN
                                    GREATEST(0,
                                        CASE
                                            WHEN YEAR(k.join_date) = pc.periode_tahun - 1
                                            THEN 
                                                CASE
                                                    WHEN MONTH(k.join_date) = 1 THEN 12.0
                                                    ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                                END
                                            WHEN YEAR(k.join_date) < pc.periode_tahun - 1
                                            THEN 12.0
                                            ELSE 0.0
                                        END - 
                                        COALESCE((
                                            SELECT SUM(
                                                CASE 
                                                    WHEN c2.is_half_day = 1 THEN 0.5
                                                    ELSE DATEDIFF(p2.end_date, p2.start_date) + 1
                                                END
                                            )
                                            FROM pengajuan_cutis p2
                                            JOIN cutis c2 ON c2.id = p2.cuti_id
                                            WHERE p2.karyawan_id = k.id
                                            AND p2.status = 'approved'
                                            AND c2.status_saldo = 1
                                            AND YEAR(p2.start_date) = pc.periode_tahun - 1
                                        ), 0)
                                    )
                                ELSE 0.0
                            END
                        ELSE 0.0
                    END
                ) AS dipakai_dari_jatah_tahun_ini,
                
                -- Sisa jatah tahun ini yang belum terpakai (PURE jatah tahun ini saja, tanpa rollover)
                -- TAPI kalo udah lewat expired_cuti_end periode ini, langsung 0 (hangus)
                -- BISA MINUS kalo over-limit
                CASE
                    WHEN CURDATE() > pc.expired_cuti_end THEN 0.0
                    WHEN YEAR(CURDATE()) < pc.periode_tahun THEN 0.0
                    ELSE
                        (
                            CASE 
                                WHEN YEAR(k.join_date) < pc.periode_tahun
                                THEN CASE
                                    WHEN YEAR(CURDATE()) = pc.periode_tahun
                                    THEN LEAST(MONTH(CURDATE()), 12) * 1.0
                                    ELSE 12.0
                                END
                                
                                WHEN YEAR(k.join_date) = pc.periode_tahun
                                THEN CASE
                                    WHEN YEAR(CURDATE()) = pc.periode_tahun
                                    THEN CASE
                                        WHEN MONTH(CURDATE()) >= MONTH(k.join_date)
                                        THEN LEAST(MONTH(CURDATE()) - MONTH(k.join_date) + 1, 12 - MONTH(k.join_date) + 1) * 1.0
                                        ELSE 0.0
                                    END
                                    WHEN YEAR(CURDATE()) > pc.periode_tahun
                                    THEN 
                                        CASE
                                            WHEN MONTH(k.join_date) = 1 THEN 12.0
                                            ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                        END
                                    ELSE 0.0
                                END
                                
                                ELSE 0.0
                            END - 
                            GREATEST(0,
                                COALESCE((
                                    SELECT SUM(
                                        CASE 
                                            WHEN c.is_half_day = 1 THEN 0.5
                                            ELSE DATEDIFF(p.end_date, p.start_date) + 1
                                        END
                                    )
                                    FROM pengajuan_cutis p
                                    JOIN cutis c ON c.id = p.cuti_id
                                    WHERE p.karyawan_id = k.id
                                    AND p.status = 'approved'
                                    AND c.status_saldo = 1
                                    AND YEAR(p.start_date) = pc.periode_tahun
                                ), 0) - 
                                CASE
                                    WHEN YEAR(k.join_date) < pc.periode_tahun
                                    THEN
                                        CASE
                                            WHEN EXISTS (
                                                SELECT 1 FROM periode_cutis pc_prev 
                                                WHERE pc_prev.periode_tahun = pc.periode_tahun - 1
                                                AND CURDATE() <= pc_prev.expired_cuti_end
                                            )
                                            THEN
                                                GREATEST(0,
                                                    CASE
                                                        WHEN YEAR(k.join_date) = pc.periode_tahun - 1
                                                        THEN 
                                                            CASE
                                                                WHEN MONTH(k.join_date) = 1 THEN 12.0
                                                                ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                                            END
                                                        WHEN YEAR(k.join_date) < pc.periode_tahun - 1
                                                        THEN 12.0
                                                        ELSE 0.0
                                                    END - 
                                                    COALESCE((
                                                        SELECT SUM(
                                                            CASE 
                                                                WHEN c2.is_half_day = 1 THEN 0.5
                                                                ELSE DATEDIFF(p2.end_date, p2.start_date) + 1
                                                            END
                                                        )
                                                        FROM pengajuan_cutis p2
                                                        JOIN cutis c2 ON c2.id = p2.cuti_id
                                                        WHERE p2.karyawan_id = k.id
                                                        AND p2.status = 'approved'
                                                        AND c2.status_saldo = 1
                                                        AND YEAR(p2.start_date) = pc.periode_tahun - 1
                                                    ), 0)
                                                )
                                            ELSE 0.0
                                        END
                                    ELSE 0.0
                                END
                            )
                        )
                END AS sisa_jatah_tahun_ini,
                
                -- TOTAL SISA CUTI (sisa bawaan + sisa tahun ini)
                -- BISA MINUS kalo over-limit
                (
                    (
                        CASE
                            WHEN YEAR(k.join_date) < pc.periode_tahun
                            THEN
                                CASE
                                    WHEN EXISTS (
                                        SELECT 1 FROM periode_cutis pc_prev 
                                        WHERE pc_prev.periode_tahun = pc.periode_tahun - 1
                                        AND CURDATE() <= pc_prev.expired_cuti_end
                                    )
                                    THEN
                                        GREATEST(0,
                                            CASE
                                                WHEN YEAR(k.join_date) = pc.periode_tahun - 1
                                                THEN 
                                                    CASE
                                                        WHEN MONTH(k.join_date) = 1 THEN 12.0
                                                        ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                                    END
                                                WHEN YEAR(k.join_date) < pc.periode_tahun - 1
                                                THEN 12.0
                                                ELSE 0.0
                                            END - 
                                            COALESCE((
                                                SELECT SUM(
                                                    CASE 
                                                        WHEN c2.is_half_day = 1 THEN 0.5
                                                        ELSE DATEDIFF(p2.end_date, p2.start_date) + 1
                                                    END
                                                )
                                                FROM pengajuan_cutis p2
                                                JOIN cutis c2 ON c2.id = p2.cuti_id
                                                WHERE p2.karyawan_id = k.id
                                                AND p2.status = 'approved'
                                                AND c2.status_saldo = 1
                                                AND YEAR(p2.start_date) = pc.periode_tahun - 1
                                            ), 0)
                                        ) - 
                                        LEAST(
                                            GREATEST(0,
                                                CASE
                                                    WHEN YEAR(k.join_date) = pc.periode_tahun - 1
                                                    THEN 
                                                        CASE
                                                            WHEN MONTH(k.join_date) = 1 THEN 12.0
                                                            ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                                        END
                                                    WHEN YEAR(k.join_date) < pc.periode_tahun - 1
                                                    THEN 12.0
                                                    ELSE 0.0
                                                END - 
                                                COALESCE((
                                                    SELECT SUM(
                                                        CASE 
                                                            WHEN c2.is_half_day = 1 THEN 0.5
                                                            ELSE DATEDIFF(p2.end_date, p2.start_date) + 1
                                                        END
                                                    )
                                                    FROM pengajuan_cutis p2
                                                    JOIN cutis c2 ON c2.id = p2.cuti_id
                                                    WHERE p2.karyawan_id = k.id
                                                    AND p2.status = 'approved'
                                                    AND c2.status_saldo = 1
                                                    AND YEAR(p2.start_date) = pc.periode_tahun - 1
                                                ), 0)
                                            ),
                                            COALESCE((
                                                SELECT SUM(
                                                    CASE 
                                                        WHEN c.is_half_day = 1 THEN 0.5
                                                        ELSE DATEDIFF(p.end_date, p.start_date) + 1
                                                    END
                                                )
                                                FROM pengajuan_cutis p
                                                JOIN cutis c ON c.id = p.cuti_id
                                                WHERE p.karyawan_id = k.id
                                                AND p.status = 'approved'
                                                AND c.status_saldo = 1
                                                AND YEAR(p.start_date) = pc.periode_tahun
                                            ), 0)
                                        )
                                    ELSE 0.0
                                END
                            ELSE 0.0
                        END
                    ) + 
                    -- Sisa jatah tahun ini (tapi kalo udah expired atau belum mulai, jadi 0)
                    CASE
                        WHEN CURDATE() > pc.expired_cuti_end THEN 0.0
                        WHEN YEAR(CURDATE()) < pc.periode_tahun THEN 0.0
                        ELSE
                            (
                                CASE 
                                    WHEN YEAR(k.join_date) < pc.periode_tahun
                                    THEN CASE
                                        WHEN YEAR(CURDATE()) = pc.periode_tahun
                                        THEN LEAST(MONTH(CURDATE()), 12) * 1.0
                                        ELSE 12.0
                                    END
                                    
                                    WHEN YEAR(k.join_date) = pc.periode_tahun
                                    THEN CASE
                                        WHEN YEAR(CURDATE()) = pc.periode_tahun
                                        THEN CASE
                                            WHEN MONTH(CURDATE()) >= MONTH(k.join_date)
                                            THEN LEAST(MONTH(CURDATE()) - MONTH(k.join_date) + 1, 12 - MONTH(k.join_date) + 1) * 1.0
                                            ELSE 0.0
                                        END
                                        WHEN YEAR(CURDATE()) > pc.periode_tahun
                                        THEN 
                                            CASE
                                                WHEN MONTH(k.join_date) = 1 THEN 12.0
                                                ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                            END
                                        ELSE 0.0
                                    END
                                    
                                    ELSE 0.0
                                END - 
                                GREATEST(0,
                                    COALESCE((
                                        SELECT SUM(
                                            CASE 
                                                WHEN c.is_half_day = 1 THEN 0.5
                                                ELSE DATEDIFF(p.end_date, p.start_date) + 1
                                            END
                                        )
                                        FROM pengajuan_cutis p
                                        JOIN cutis c ON c.id = p.cuti_id
                                        WHERE p.karyawan_id = k.id
                                        AND p.status = 'approved'
                                        AND c.status_saldo = 1
                                        AND YEAR(p.start_date) = pc.periode_tahun
                                    ), 0) - 
                                    CASE
                                        WHEN YEAR(k.join_date) < pc.periode_tahun
                                        THEN
                                            CASE
                                                WHEN EXISTS (
                                                    SELECT 1 FROM periode_cutis pc_prev 
                                                    WHERE pc_prev.periode_tahun = pc.periode_tahun - 1
                                                    AND CURDATE() <= pc_prev.expired_cuti_end
                                                )
                                                THEN
                                                    GREATEST(0,
                                                        CASE
                                                            WHEN YEAR(k.join_date) = pc.periode_tahun - 1
                                                            THEN 
                                                                CASE
                                                                    WHEN MONTH(k.join_date) = 1 THEN 12.0
                                                                    ELSE ROUND((12 - MONTH(k.join_date) + 1), 1)
                                                                END
                                                            WHEN YEAR(k.join_date) < pc.periode_tahun - 1
                                                            THEN 12.0
                                                            ELSE 0.0
                                                        END - 
                                                        COALESCE((
                                                            SELECT SUM(
                                                                CASE 
                                                                    WHEN c2.is_half_day = 1 THEN 0.5
                                                                    ELSE DATEDIFF(p2.end_date, p2.start_date) + 1
                                                                END
                                                            )
                                                            FROM pengajuan_cutis p2
                                                            JOIN cutis c2 ON c2.id = p2.cuti_id
                                                            WHERE p2.karyawan_id = k.id
                                                            AND p2.status = 'approved'
                                                            AND c2.status_saldo = 1
                                                            AND YEAR(p2.start_date) = pc.periode_tahun - 1
                                                        ), 0)
                                                    )
                                                ELSE 0.0
                                            END
                                        ELSE 0.0
                                    END
                                )
                            )
                    END
                ) AS sisa_cuti,
                
                NOW() AS created_at,
                NOW() AS updated_at
                
            FROM karyawans k
            CROSS JOIN periode_cutis pc
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS saldo_cutis_view");
    }
};
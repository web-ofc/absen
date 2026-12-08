<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        DB::statement("
            CREATE VIEW v_lupa_checkout AS
            SELECT 
                u.id AS user_id,
                u.name AS nama_karyawan,
                k.nik,
                k.nama_lengkap,
                DATE(a.time_in) AS tanggal_lupa,
                a.time_in,
                a.time_out,
                -- Hitung durasi dengan benar
                CASE
                    WHEN a.time_out IS NULL THEN 
                        -- Kalau belum checkout, hitung dari time_in sampai sekarang
                        -- Tapi skip kalau time_in di masa depan (data error)
                        CASE 
                            WHEN a.time_in <= NOW() THEN TIMESTAMPDIFF(HOUR, a.time_in, NOW())
                            ELSE 0
                        END
                    ELSE 
                        -- Kalau sudah checkout, hitung normal
                        TIMESTAMPDIFF(HOUR, a.time_in, a.time_out)
                END AS durasi_jam,
                
                -- Tandai yang lupa checkout (lebih dari 15 jam)
                CASE 
                    -- Hanya tandai kalau time_out NULL, time_in di masa lalu, dan sudah >= 15 jam
                    WHEN a.time_out IS NULL 
                        AND a.time_in <= NOW() 
                        AND TIMESTAMPDIFF(HOUR, a.time_in, NOW()) >= 15 
                    THEN 1
                    
                    -- Atau kalau time_out ada tapi durasinya >= 15 jam (kasus weekend)
                    WHEN a.time_out IS NOT NULL 
                        AND TIMESTAMPDIFF(HOUR, a.time_in, a.time_out) >= 15 
                    THEN 1
                    
                    ELSE 0
                END AS is_lupa_checkout,
                
                YEAR(a.time_in) AS tahun,
                MONTH(a.time_in) AS bulan
            FROM attendances a
            INNER JOIN users u ON a.user_id = u.id
            LEFT JOIN karyawans k ON u.karyawan_id = k.id
            WHERE a.time_in IS NOT NULL
        ");
    }

    public function down()
    {
        DB::statement("DROP VIEW IF EXISTS v_lupa_checkout");
    }
};
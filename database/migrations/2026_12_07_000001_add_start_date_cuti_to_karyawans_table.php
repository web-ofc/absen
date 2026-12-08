<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom start_date_cuti di tabel karyawans
        if (!Schema::hasColumn('karyawans', 'start_date_cuti')) {
            Schema::table('karyawans', function (Blueprint $table) {
                $table->date('start_date_cuti')->nullable()->after('join_date');
                $table->index('start_date_cuti', 'idx_karyawans_start_date_cuti');
            });
        }

        // 2. Perbaiki view v_kontrak_karyawan_terakhir (hilangkan bug duplikat baris saat start_date_kontrak identik)
        DB::statement("
            CREATE OR REPLACE VIEW v_kontrak_karyawan_terakhir AS
            SELECT
                ranked.id,
                ranked.karyawan_id,
                ranked.start_date_kontrak,
                ranked.end_date_kontrak,
                ranked.jenis_kontrak_id,
                ranked.no_kontrak,
                ranked.file_kontrak,
                ranked.created_by_id,
                ranked.updated_by_id,
                ranked.created_at,
                ranked.updated_at,
                CASE
                    WHEN ranked.end_date_kontrak IS NULL THEN 'Aktif'
                    WHEN ranked.end_date_kontrak >= CURDATE() THEN 'Aktif'
                    WHEN ranked.end_date_kontrak < CURDATE() THEN 'Expired'
                    ELSE 'Tidak Ada Kontrak'
                END AS status_kontrak
            FROM (
                SELECT
                    kk.*,
                    ROW_NUMBER() OVER (
                        PARTITION BY kk.karyawan_id
                        ORDER BY kk.start_date_kontrak DESC, kk.id DESC
                    ) AS rn
                FROM kontrak_karyawans kk
            ) ranked
            WHERE ranked.rn = 1
        ");

        // 3. Backfill default start_date_cuti dari join_date khusus karyawan aktif PKWT & PKWTT (hidden_fitur_cuti = 0)
        DB::statement("
            UPDATE karyawans k
            INNER JOIN v_kontrak_karyawan_terakhir vk ON vk.karyawan_id = k.id
            INNER JOIN jenis_kontraks jk ON jk.id = vk.jenis_kontrak_id
            SET k.start_date_cuti = k.join_date
            WHERE k.status_resign = 0
              AND jk.hidden_fitur_cuti = 0
              AND k.start_date_cuti IS NULL
              AND k.join_date IS NOT NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('karyawans', 'start_date_cuti')) {
            Schema::table('karyawans', function (Blueprint $table) {
                $table->dropIndex('idx_karyawans_start_date_cuti');
                $table->dropColumn('start_date_cuti');
            });
        }
    }
};

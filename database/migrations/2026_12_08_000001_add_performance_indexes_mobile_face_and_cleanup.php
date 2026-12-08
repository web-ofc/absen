<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Migration ini 100% idempotent (aman dijalankan di DB lokal maupun DB produksi existing):
     * 1. Menambah composite indexes pada tabel panas absensi, karyawan, kontrak, & pengajuan.
     * 2. Menambah kolom `users.face_descriptor_mobile` (dual descriptor untuk TFLite Flutter).
     * 3. Menghapus 5 SQL view lama peninggalan eksperimen yang sudah tidak dipakai.
     */
    public function up(): void
    {
        // 1. Tambah kolom dual face descriptor untuk Mobile App (TFLite Flutter)
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'face_descriptor_mobile')) {
            Schema::table('users', function (Blueprint $table) {
                $table->longText('face_descriptor_mobile')->nullable()->after('face_descriptor');
            });
        }

        // 2. Composite Indexes untuk tabel panas (cek eksistensi sebelum add agar tidak pernah bentrok)
        $indexes = [
            'attendances' => [
                'idx_att_user_time_in'  => ['user_id', 'time_in'],
                'idx_att_user_time_out' => ['user_id', 'time_out'],
                'idx_att_time_in'       => ['time_in'],
            ],
            'karyawans' => [
                'idx_kar_resign_nama' => ['status_resign', 'nama_lengkap'],
                'idx_kar_atasan'      => ['atasan_id'],
                'idx_kar_nik'         => ['nik'],
            ],
            'users' => [
                'idx_users_karyawan'      => ['karyawan_id'],
                'idx_users_role_active'   => ['role', 'is_active'],
                'idx_users_work_schedule' => ['work_schedule_id'],
            ],
            'kontrak_karyawans' => [
                'idx_kk_karyawan_start_id' => ['karyawan_id', 'start_date_kontrak', 'id'],
            ],
            'pengajuan_sakits' => [
                'idx_ps_karyawan_status' => ['karyawan_id', 'status'],
                'idx_ps_dates'           => ['start_date', 'end_date'],
            ],
            'izin_pulang_cepats' => [
                'idx_ipc_karyawan_status_date' => ['karyawan_id', 'status', 'date'],
                'idx_ipc_atasan_status'        => ['atasan_id', 'status'],
            ],
            'outside_zones' => [
                'idx_oz_karyawan_status_dates' => ['karyawan_id', 'status', 'start_date', 'end_date'],
                'idx_oz_atasan_status'         => ['atasan_id', 'status'],
            ],
            'pengajuan_work_from_homes' => [
                'idx_wfh_karyawan_date' => ['karyawan_id', 'date'],
            ],
            'pengajuan_work_from_home_planners' => [
                'idx_wfhp_karyawan_dates' => ['karyawan_id', 'start_date', 'end_date'],
            ],
        ];

        foreach ($indexes as $tableName => $tableIndexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            foreach ($tableIndexes as $indexName => $columns) {
                if ($this->indexExists($tableName, $indexName)) {
                    continue;
                }

                $allColumnsExist = true;
                foreach ($columns as $col) {
                    if (!Schema::hasColumn($tableName, $col)) {
                        $allColumnsExist = false;
                        break;
                    }
                }

                if (!$allColumnsExist) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
                    $table->index($columns, $indexName);
                });
            }
        }

        // 3. Bersihkan 5 SQL view lama yang sudah tidak terpakai
        $legacyViews = [
            'saldo_cutis_view_balance_cuti',
            'saldo_cutis_view_balance_cuti_fix_maybe',
            'saldo_cutis_view_balance_cuti_fix_sisa_jatah_tahun_ini',
            'saldo_cutis_view_lama',
            'saldo_cutis_view_tanpa_6thn',
        ];

        foreach ($legacyViews as $viewName) {
            DB::statement("DROP VIEW IF EXISTS `{$viewName}`");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'face_descriptor_mobile')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('face_descriptor_mobile');
            });
        }
    }

    private function indexExists(string $tableName, string $indexName): bool
    {
        $result = DB::selectOne(
            'SELECT COUNT(1) AS cnt FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$tableName, $indexName]
        );

        return ((int) ($result->cnt ?? 0)) > 0;
    }
};

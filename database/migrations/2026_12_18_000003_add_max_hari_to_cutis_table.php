<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batas hari kerja per pengajuan untuk jenis cuti khusus (mis. Menikah 3 hari).
     * Diisi awal dari deskripsi lama ("2 Hari", "3 Hari"); kosong = tanpa batas.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('cutis', 'max_hari')) {
            Schema::table('cutis', function (Blueprint $table) {
                $table->unsignedSmallInteger('max_hari')->nullable()->after('is_half_day');
            });
        }

        foreach (DB::table('cutis')->whereNull('max_hari')->get(['id', 'deskripsi', 'status_saldo']) as $c) {
            if ((int) $c->status_saldo === 1) {
                continue;
            }
            if (preg_match('/^\s*(\d+)\s*hari\b/i', (string) $c->deskripsi, $m)) {
                DB::table('cutis')->where('id', $c->id)->update(['max_hari' => (int) $m[1]]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cutis', 'max_hari')) {
            Schema::table('cutis', function (Blueprint $table) {
                $table->dropColumn('max_hari');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hari kerja yang tercakup izin sakit ("2026-12-24,2026-12-28"), dicatat saat diajukan.
     * Kosong (data lama) = semua hari kalender di rentangnya.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('pengajuan_sakits', 'tanggal_efektif')) {
            Schema::table('pengajuan_sakits', function (Blueprint $table) {
                $table->text('tanggal_efektif')->nullable()->after('end_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengajuan_sakits', 'tanggal_efektif')) {
            Schema::table('pengajuan_sakits', function (Blueprint $table) {
                $table->dropColumn('tanggal_efektif');
            });
        }
    }
};

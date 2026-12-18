<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hari kerja khusus karyawan (ISO 1–7, mis. "1,2,3,4,5,6"). Kosong = ikut jadwal kerja;
     * karyawan fleksibel tanpa jadwal dianggap Senin–Jumat.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'work_days')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('work_days', 20)->nullable()->after('work_schedule_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'work_days')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('work_days');
            });
        }
    }
};

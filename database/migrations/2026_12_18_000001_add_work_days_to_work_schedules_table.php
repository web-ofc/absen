<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hari kerja per jadwal (ISO: 1 = Senin ... 7 = Minggu), dipakai untuk menghitung
     * hari efektif cuti/izin/sakit. Data lama: jadwal shift = Senin–Minggu, lainnya Senin–Jumat.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('work_schedules', 'work_days')) {
            Schema::table('work_schedules', function (Blueprint $table) {
                $table->string('work_days', 20)->nullable()->after('is_shift');
            });
        }

        DB::table('work_schedules')->whereNull('work_days')->where('is_shift', 1)->update(['work_days' => '1,2,3,4,5,6,7']);
        DB::table('work_schedules')->whereNull('work_days')->update(['work_days' => '1,2,3,4,5']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('work_schedules', 'work_days')) {
            Schema::table('work_schedules', function (Blueprint $table) {
                $table->dropColumn('work_days');
            });
        }
    }
};

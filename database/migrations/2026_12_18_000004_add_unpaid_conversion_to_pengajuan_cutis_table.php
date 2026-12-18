<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak cuti yang diubah HR jadi Unpaid Leave karena saldo minus (jenis asal + waktu ubah).
     */
    public function up(): void
    {
        Schema::table('pengajuan_cutis', function (Blueprint $table) {
            if (!Schema::hasColumn('pengajuan_cutis', 'unpaid_from_cuti_id')) {
                $table->unsignedBigInteger('unpaid_from_cuti_id')->nullable();
            }
            if (!Schema::hasColumn('pengajuan_cutis', 'unpaid_converted_at')) {
                $table->dateTime('unpaid_converted_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_cutis', function (Blueprint $table) {
            foreach (['unpaid_from_cuti_id', 'unpaid_converted_at'] as $col) {
                if (Schema::hasColumn('pengajuan_cutis', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

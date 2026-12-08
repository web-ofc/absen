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
         DB::statement("
            CREATE OR REPLACE VIEW karyawans_without_users AS
            SELECT k.*
            FROM karyawans k
            LEFT JOIN users u ON u.karyawan_id = k.id
            WHERE u.id IS NULL
            AND k.status_resign = false
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('karyawans_without_users');
    }
};

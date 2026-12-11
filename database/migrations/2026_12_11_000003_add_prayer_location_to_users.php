<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lokasi terakhir karyawan untuk jadwal sholat (disinkronkan app saat GPS menyala).
 * Hanya 1 titik terakhir yang disimpan; tanpa data → jadwal ikut Jakarta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('prayer_lat', 10, 7)->nullable();
            $table->decimal('prayer_lng', 10, 7)->nullable();
            $table->string('prayer_city', 100)->nullable();
            $table->smallInteger('prayer_tz_offset')->nullable()->comment('Menit dari UTC: 420 WIB, 480 WITA, 540 WIT');
            $table->timestamp('prayer_location_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['prayer_lat', 'prayer_lng', 'prayer_city', 'prayer_tz_offset', 'prayer_location_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('absensi_cuti_setengah_haris', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');   // relasi ke users
            $table->dateTime('time')->nullable();     // jam masuk
            $table->string('photo')->nullable();     // path foto absensi
            $table->double('check_lat')->nullable();
            $table->double('check_lng')->nullable();
            $table->boolean('done')->default(false);
            $table->string('kategori_absen')->nullable();
            $table->unsignedBigInteger('updated_by_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_cuti_setengah_haris');
    }
};

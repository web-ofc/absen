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
        Schema::create('mutasi_perusahaans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable(); // nullable sesuai permintaan di gambar
            $table->date('tgl_mutasi');
            $table->string('jenis_mutasi');
            $table->unsignedBigInteger('company_lama_id')->nullable(); // nullable sesuai permintaan di gambar
            $table->unsignedBigInteger('company_baru_id'); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mutasi_perusahaans');
    }
};

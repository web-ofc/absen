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
        Schema::create('pengalaman_kerjas', function (Blueprint $table) {
            $table->id(); // Kolom ID otomatis
            
            // Data Pengalaman Kerja
            $table->string('nama_perusahaan', 150);
            $table->string('periode_kerja', 50); // Contoh: "Jan 2018 - Des 2020" atau "2 Tahun"
            $table->text('alamat_perusahaan')->nullable();
            $table->string('no_telp_perusahaan', 20)->nullable();
            $table->string('jabatan_awal', 100);
            $table->string('jabatan_akhir', 100);
            $table->text('alasan_berhenti')->nullable();
            $table->unsignedBigInteger('gaji_terakhir')->nullable(); // Menggunakan unsignedBigInteger untuk nilai mata uang besar
            
            // Relasi ke tabel 'karyawans'
            // Menggunakan foreignId untuk relasi ke karyawan
            $table->unsignedBigInteger('karyawan_id');
            
            $table->timestamps(); // Kolom created_at dan updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengalaman_kerjas');
    }
};

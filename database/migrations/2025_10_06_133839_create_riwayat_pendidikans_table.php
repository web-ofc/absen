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
        Schema::create('riwayat_pendidikans', function (Blueprint $table) {
            $table->id(); // Kolom ID otomatis
            
            // Data Riwayat Pendidikan
            $table->enum('jenjang_pendidikan', ['SD', 'SMP', 'SMA/SMK', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3', 'Lainnya']);
            $table->string('nama_sekolah', 150);
            $table->string('periode', 50)->nullable(); // Tahun masuk-lulus (e.g., "2010-2016")
            $table->string('jurusan', 100)->nullable();
            $table->string('peringkat', 50)->nullable(); // Opsional, untuk nilai/IPK/predikat
            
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
        Schema::dropIfExists('riwayat_pendidikans');
    }
};

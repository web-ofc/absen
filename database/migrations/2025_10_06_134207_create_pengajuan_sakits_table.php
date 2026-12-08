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
        Schema::create('pengajuan_sakits', function (Blueprint $table) {
            $table->id(); // Kolom ID otomatis
            
            // Data Pengajuan Sakit
             $table->unsignedBigInteger('karyawan_id')->nullable(); 
            $table->date('start_date'); // Tanggal mulai sakit/izin
            $table->date('end_date'); // Tanggal berakhir sakit/izin
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            
            // Proses Persetujuan
            $table->unsignedBigInteger('atasan_id')->nullable(); 
            $table->dateTime('approved_at')->nullable(); // Waktu persetujuan
            $table->text('catatan_approval')->nullable(); // Catatan dari pihak yang menyetujui/menolak
            
            // Dokumen Pendukung (Surat Dokter)
            $table->string('upload', 255)->nullable(); // Path atau URL dokumen (Surat Dokter, dll.)
            $table->date('tanggal_terima_fisik'); // Tanggal mulai sakit/izin
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->unsignedBigInteger('updated_by_id')->nullable();
            
            $table->timestamps(); // Kolom created_at dan updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_sakits');
    }
};

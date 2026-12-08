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
        Schema::create('pengajuan_work_from_homes', function (Blueprint $table) {
            $table->id(); // Kolom ID otomatis
            $table->unsignedBigInteger('karyawan_id')->nullable(); 
            $table->date('date'); // Tanggal WFH yang diajukan
            $table->text('alasan'); // Alasan pengajuan WFH
            $table->unsignedBigInteger('atasan_id')->nullable(); 
            $table->string('upload', 255)->nullable(); // Path atau URL dokumen pendukung
            $table->timestamps(); // Kolom created_at dan updated_at
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_work_from_homes');
    }
};

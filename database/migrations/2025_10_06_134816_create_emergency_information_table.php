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
         Schema::create('emergency_information', function (Blueprint $table) {
            $table->id(); // Kolom ID otomatis
            $table->unsignedBigInteger('karyawan_id')->nullable(); 
            // Informasi Kontak Darurat
            $table->string('name', 150); // Nama kontak darurat
            $table->string('relationship', 50); // Hubungan dengan karyawan (e.g., Istri, Ayah, Saudara)
            $table->text('alamat')->nullable(); // Alamat kontak darurat
            $table->string('telp', 20); // Nomor telepon kontak darurat
            
            $table->timestamps(); // Kolom created_at dan updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emergency_information');
    }
};

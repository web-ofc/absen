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
        Schema::create('hak_karyawans', function (Blueprint $table) {
            $table->id(); // Kolom ID otomatis
            
            // Relasi ke Karyawan
            $table->unsignedBigInteger('karyawan_id')->nullable(); 
            // Menggunakan unique() karena setiap karyawan hanya memiliki satu set hak

            // Data Hak Karyawan
            $table->unsignedSmallInteger('total_cuti')->default(12); // Jumlah hari cuti tahunan
            $table->unsignedBigInteger('gaji_pokok'); // Gaji Pokok (nilai mata uang)
            $table->unsignedBigInteger('medical')->nullable(); // Batas klaim medis (nilai mata uang)
            
            // Informasi Pelacakan Perubahan
            $table->foreignId('user_updated_by')->nullable()->constrained('users')->onDelete('set null');
            // ID pengguna yang terakhir kali mengubah data (misalnya, akun HRD/Admin)

            $table->timestamps(); // Kolom created_at dan updated_at
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hak_karyawans');
    }
};

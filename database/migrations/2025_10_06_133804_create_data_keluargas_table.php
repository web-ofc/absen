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
        Schema::create('data_keluargas', function (Blueprint $table) {
            $table->id(); 

            // Data Anggota Keluarga
            $table->string('hub_keluarga', 50); // Hubungan Keluarga (e.g., Ayah, Ibu, Suami, Istri, Anak)
            $table->string('name', 150);
            $table->enum('jenis_kelamin', ['Laki-laki', 'Perempuan']);
            $table->string('tempat_tanggal_lahir', 150)->nullable(); // Menyimpan Tempat dan Tanggal Lahir (atau bisa dipecah jika perlu)
            $table->string('pendidikan', 100)->nullable(); // Riwayat Pendidikan
            $table->string('pekerjaan', 100)->nullable();

            // Relasi ke tabel 'karyawans'
            // Ini mengasumsikan tabel ini adalah detail keluarga untuk setiap karyawan (user_id)
            $table->unsignedBigInteger('karyawan_id');
            
            $table->timestamps(); // Kolom created_at dan updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_keluargas');
    }
};

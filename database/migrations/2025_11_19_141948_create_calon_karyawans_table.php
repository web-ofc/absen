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
        Schema::create('calon_karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap', 150);
            $table->string('email_pribadi', 100)->unique()->nullable();
            $table->string('tempat_tanggal_lahir')->nullable(); // Asumsi kolom ini menyimpan tanggal lahir saja
            $table->text('alamat')->nullable();
            $table->string('telp_pribadi', 20)->nullable();
            $table->text('alamat_tinggal_ortu')->nullable();
            $table->enum('agama', ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'])->nullable();
            $table->string('no_ktp', 16)->unique();
            $table->enum('gol_darah', [
                'A', 'B', 'AB', 'O',
                'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'
            ])->nullable();
            $table->string('kewarganegaraan', 50)->default('Indonesia');
            $table->string('hobby', 100)->nullable();
            $table->enum('status_pernikahan', ['belum menikah', 'menikah', 'janda/duda']);
            $table->string('nama_bank', 255)->nullable(); // Nomor Rekening
            $table->string('no_rek',  255)->nullable(); // Nomor Rekening
            $table->string('file_npwp', 255)->nullable(); // Nomor Pokok Wajib Pajak
            $table->string('file_skck', 255)->nullable(); // Link/Path Dokumen SKCK
            $table->string('file_ktp', 255)->nullable(); // Link/Path Dokumen KTP
            $table->string('file_kk', 255)->nullable(); // Link/Path Dokumen KK
            $table->string('file_ijazah', 255)->nullable(); // Link/Path Dokumen Ijazah
            $table->string('file_pas_foto', 255)->nullable(); // Link/Path Dokumen Pas Foto
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('no_npwp'); // Nomor Induk Karyawan
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->unsignedBigInteger('updated_by_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calon_karyawans');
    }
};

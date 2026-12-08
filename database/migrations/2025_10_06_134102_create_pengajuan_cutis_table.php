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
        Schema::create('pengajuan_cutis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable(); 
            $table->date('start_date')->nullable(); 
            $table->date('end_date')->nullable(); 
            $table->enum('status', ['pending', 'approved', 'reject']);
            $table->unsignedBigInteger('atasan_id')->nullable(); 
            $table->dateTime('approved_at')->nullable(); 
            $table->string('note_approval')->nullable(); 
            $table->string('alasan_cuti')->nullable(); 
            $table->unsignedBigInteger('cuti_id')->nullable(); 
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->unsignedBigInteger('updated_by_id')->nullable();
            $table->string('cuti_dipakai')->nullable(); 
            $table->unsignedBigInteger('periodecuti_id')->nullable(); //-- kolom baru yg gua bilang
            $table->unsignedBigInteger('referensi_id')->nullable(); //-- kolom baru yg gua bilang
            $table->string('undangan_nikah')->nullable(); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_cutis');
    }
};

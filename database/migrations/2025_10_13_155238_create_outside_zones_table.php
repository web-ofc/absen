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
        Schema::create('outside_zones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable(); 
            $table->date('start_date'); // Tanggal mulai sakit/izin
            $table->date('end_date'); // Tanggal berakhir sakit/izin
            $table->enum('status', ['pending', 'approved', 'reject']);
            $table->string('alasan')->nullable(); 
            $table->unsignedBigInteger('atasan_id')->nullable(); 
            $table->dateTime('approved_at')->nullable(); 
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
        Schema::dropIfExists('outside_zones');
    }
};

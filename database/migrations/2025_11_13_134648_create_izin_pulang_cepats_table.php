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
        Schema::create('izin_pulang_cepats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable(); 
            $table->date('date')->nullable(); 
            $table->enum('status', ['pending', 'approved', 'reject']);
            $table->unsignedBigInteger('atasan_id')->nullable(); 
            $table->dateTime('approved_at')->nullable(); 
            $table->string('alasan')->nullable(); 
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
        Schema::dropIfExists('izin_pulang_cepats');
    }
};

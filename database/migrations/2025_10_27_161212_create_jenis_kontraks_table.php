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
        Schema::create('jenis_kontraks', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kontrak');   
            $table->string('nama_kontrak');   
            $table->boolean('hidden_fitur_cuti')->default(true);   
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jenis_kontraks');
    }
};

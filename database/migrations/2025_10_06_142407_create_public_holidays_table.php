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
        Schema::create('public_holidays', function (Blueprint $table) {
            $table->id(); // Kolom ID otomatis
            $table->date('date')->unique(); // Tanggal hari libur. Dibuat unique agar tidak ada tanggal yang tercatat ganda.
            $table->string('holiday_name', 150); // Nama hari libur (e.g., "Hari Kemerdekaan", "Idul Fitri")
            $table->boolean('is_active')->nullable(); 
            $table->timestamps(); // Kolom created_at dan updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('public_holidays');
    }
};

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
        Schema::create('kesehatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable(); 
            $table->string('batch')->nullable();
            $table->date('periode')->nullable();
            $table->date('tanggal_periksa')->nullable();
            $table->decimal('berat_badan', 5, 2)->nullable(); // kg
            $table->string('tensi_darah')->nullable();
            $table->string('option_guladarah')->nullable();
            $table->string('gula_darah')->nullable();
            $table->string('asam_urat')->nullable();
            $table->string('kolestrol')->nullable();
            $table->boolean('status')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kesehatans');
    }
};

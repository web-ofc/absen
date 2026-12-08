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
        Schema::create('list_ptkps', function (Blueprint $table) {
            $table->id();
            $table->string('kriteria')->nullable();
            $table->string('status')->nullable();
            $table->string('besaran_ptkp')->nullable();
            $table->unsignedBigInteger('jenis_ter_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('list_ptkps');
    }
};

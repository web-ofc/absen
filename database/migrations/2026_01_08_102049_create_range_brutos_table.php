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
        Schema::create('range_brutos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('jenis_ter_id');
            $table->unsignedBigInteger('min_bruto');
            $table->unsignedBigInteger('max_bruto')->nullable();
            $table->decimal('ter', 5, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('range_brutos');
    }
};

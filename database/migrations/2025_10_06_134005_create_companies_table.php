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
        Schema::create('companies', function (Blueprint $table) {
            $table->id(); // Kolom ID otomatis dan primary key
            // Data Perusahaan
            $table->unsignedBigInteger('user_id');//user permbuat atau admin
            $table->string('code', 20)->unique();
            $table->string('company_name', 150);
            $table->string('logo', 150);
            $table->string('ttd', 150);
            $table->string('nama_ttd', 150);
            $table->string('jabatan_ttd', 150);
            $table->timestamps(); // Kolom created_at dan updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};

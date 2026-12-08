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
        Schema::create('task_list_progress', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable(); 
            $table->unsignedBigInteger('cc_karyawan_id')->nullable(); 
            $table->string('company')->nullable(); 
            $table->date('date_pengajuan')->nullable(); 
            $table->string('task_list_pending')->nullable(); 
            $table->enum('status', ['pending', 'approved']);
            $table->unsignedBigInteger('atasan_id')->nullable(); 
            $table->dateTime('approved_at')->nullable(); 
            $table->unsignedBigInteger('reference_id')->nullable(); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_list_progress');
    }
};

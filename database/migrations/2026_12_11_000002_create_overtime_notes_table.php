<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan lembur pribadi karyawan (hanya pencatatan; tidak terhubung ke payroll,
 * persetujuan, atau perhitungan apa pun).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('overtime_notes')) {
            return;
        }

        Schema::create('overtime_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_notes');
    }
};

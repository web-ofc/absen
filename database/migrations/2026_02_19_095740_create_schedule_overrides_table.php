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
        Schema::create('schedule_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_schedule_id')->constrained('work_schedules')->onDelete('cascade');
            $table->date('start_date');
            $table->date('end_date');
            $table->time('override_start_time');
            $table->time('override_end_time')->nullable(); // kalau jam pulang juga berubah
            $table->string('reason')->nullable(); // misal "Ramadhan 2026"
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Pastikan tidak ada 2 override aktif di tanggal yang sama untuk schedule yang sama
            $table->index(['work_schedule_id', 'start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_overrides');
    }
};

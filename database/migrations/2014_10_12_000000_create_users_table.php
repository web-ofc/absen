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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('password');
            $table->string('email')->unique();
            $table->text('face_descriptor')->nullable(); 
            $table->string('photo')->nullable(); 
            $table->boolean('is_active')->default(true);
            $table->boolean('can_attend_anywhere')->default(false); // bisa absen di semua geozone
            $table->boolean('can_anytime')->default(false); // bisa absen kapan saja
            $table->foreignId('work_schedule_id')->nullable()->onDelete('cascade');
            $table->foreignId('karyawan_id')->nullable()->onDelete('cascade');
            $table->enum('role', ['admin','user','calon_karyawan']);
            $table->string('daily_work_hours')->nullable(); // jadwal jam kerja isinya 7,8,9 
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};

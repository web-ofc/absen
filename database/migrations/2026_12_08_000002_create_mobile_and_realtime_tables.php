<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Idempotent migration untuk fondasi Mobile App & Realtime:
     * 1. `notifications` — in-app Notification Center (Web & Mobile).
     * 2. `user_devices`  — registrasi device & FCM push token multi-perangkat.
     * 3. `jobs`          — fallback queue database jika Redis belum diaktifkan.
     */
    public function up(): void
    {
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'idx_notif_notifiable_read');
            });
        }

        if (!Schema::hasTable('user_devices')) {
            Schema::create('user_devices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('device_id', 120);
                $table->string('device_name', 150)->nullable();
                $table->string('platform', 20)->default('android'); // android | ios
                $table->text('fcm_token')->nullable();
                $table->string('app_version', 32)->nullable();
                $table->timestamp('last_active_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'device_id'], 'uq_user_devices_user_device');
                $table->index(['user_id', 'platform'], 'idx_user_devices_user_platform');
            });
        }

        if (!Schema::hasTable('jobs')) {
            Schema::create('jobs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_devices');
        Schema::dropIfExists('notifications');
    }
};

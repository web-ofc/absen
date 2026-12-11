<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - users.push_muted_groups: grup notifikasi yang push-nya dimatikan karyawan dari app
 *   (notifikasi tetap tersimpan di daftar Notifikasi).
 * - bug_reports: laporan bug dari app mobile.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'push_muted_groups')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('push_muted_groups')->nullable();
            });
        }

        if (!Schema::hasTable('bug_reports')) {
            Schema::create('bug_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title', 150);
                $table->text('description');
                $table->string('screenshot')->nullable();
                $table->string('app_version', 30)->nullable();
                $table->string('platform', 20)->nullable();
                $table->string('device', 120)->nullable();
                $table->string('status', 20)->default('baru');
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bug_reports');
        if (Schema::hasColumn('users', 'push_muted_groups')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('push_muted_groups');
            });
        }
    }
};

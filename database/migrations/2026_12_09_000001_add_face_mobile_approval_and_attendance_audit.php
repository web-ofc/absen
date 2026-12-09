<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wajah mobile wajib disetujui HR sebelum dipakai absen, dan absen mobile menyimpan bukti verifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->longText('face_descriptor_mobile_pending')->nullable()->after('face_descriptor_mobile');
            $table->string('face_mobile_photo')->nullable()->after('face_descriptor_mobile_pending');
            $table->string('face_mobile_status', 16)->nullable()->after('face_mobile_photo')
                ->comment('null = belum daftar, pending, approved, rejected');
            $table->string('face_mobile_note')->nullable()->after('face_mobile_status');
            $table->timestamp('face_mobile_submitted_at')->nullable()->after('face_mobile_note');
            $table->unsignedBigInteger('face_mobile_reviewed_by')->nullable()->after('face_mobile_submitted_at');
            $table->timestamp('face_mobile_reviewed_at')->nullable()->after('face_mobile_reviewed_by');
            $table->index('face_mobile_status');
        });

        // Wajah mobile lama didaftarkan sendiri tanpa persetujuan: pindahkan ke antrean HR.
        DB::table('users')->whereNotNull('face_descriptor_mobile')->update([
            'face_descriptor_mobile_pending' => DB::raw('face_descriptor_mobile'),
            'face_descriptor_mobile' => null,
            'face_mobile_status' => 'pending',
            'face_mobile_submitted_at' => now(),
        ]);

        Schema::table('attendances', function (Blueprint $table) {
            $table->string('source', 10)->nullable()->after('check_out_lng')->comment('web / mobile');
            $table->decimal('face_distance_in', 6, 4)->nullable()->after('source');
            $table->decimal('face_distance_out', 6, 4)->nullable()->after('face_distance_in');
            $table->boolean('liveness_verified')->nullable()->after('face_distance_out');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['source', 'face_distance_in', 'face_distance_out', 'liveness_verified']);
        });

        DB::table('users')->whereNull('face_descriptor_mobile')->where('face_mobile_status', 'pending')
            ->update(['face_descriptor_mobile' => DB::raw('face_descriptor_mobile_pending')]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['face_mobile_status']);
            $table->dropColumn([
                'face_descriptor_mobile_pending', 'face_mobile_photo', 'face_mobile_status', 'face_mobile_note',
                'face_mobile_submitted_at', 'face_mobile_reviewed_by', 'face_mobile_reviewed_at',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Wajah mobile lama (dari app sebelumnya, tanpa foto pendaftaran) tidak sesuai format MobileFaceNet app baru.
 * Kosongkan antreannya supaya karyawan cukup scan sekali di app baru; yang sudah punya wajah web langsung aktif otomatis.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('face_mobile_status', 'pending')
            ->whereNull('face_mobile_photo')
            ->update([
                'face_descriptor_mobile_pending' => null,
                'face_mobile_status' => null,
                'face_mobile_submitted_at' => null,
            ]);
    }

    public function down(): void
    {
        // Data lama sengaja tidak dikembalikan.
    }
};

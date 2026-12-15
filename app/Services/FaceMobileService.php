<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Wajah mobile: karyawan mendaftar dari HP, server memverifikasi saat absen.
 * - Sudah punya wajah web (terdaftar lewat absen web): langsung disetujui otomatis, HR tetap bisa mencabut.
 * - Belum punya wajah web: pending sampai HR menyetujui di web.
 * Foto pendaftaran disimpan di disk privat dan hanya bisa dibuka HR.
 */
class FaceMobileService
{
    public const DISK = 'local';
    public const FOLDER = 'face-enrollments';
    public const AUTO_NOTE = 'Disetujui otomatis (wajah web sudah terdaftar)';

    public function status(User $user): array
    {
        $status = $user->face_mobile_status;
        if (!$status && !empty($user->face_descriptor_mobile)) {
            $status = 'approved';
        }

        return [
            'face_mobile_status' => $status ?? 'none',
            'face_mobile_auto_approved' => $status === 'approved' && $user->face_mobile_note === self::AUTO_NOTE,
            'face_mobile_note' => $status === 'rejected' ? $user->face_mobile_note : null,
            'has_mobile_face_descriptor' => !empty($user->face_descriptor_mobile),
            'has_pending_face_enrollment' => $status === 'pending',
            // Wajah web sudah ada: daftar dari app cukup sekali dan langsung aktif.
            'has_web_face_descriptor' => !empty($user->face_descriptor),
        ];
    }

    /** Wajah web sudah terdaftar, jadi pendaftaran mobile boleh langsung aktif. */
    public function canAutoApprove(User $user): bool
    {
        return !empty($user->face_descriptor);
    }

    /**
     * Simpan pendaftaran baru. Disetujui otomatis bila wajah web sudah ada; selain itu pending
     * dan wajah aktif lama tetap dipakai sampai HR menyetujui yang baru.
     */
    public function enroll(User $user, array $descriptor, UploadedFile $photo): array
    {
        $floats = json_encode(array_map(fn ($v) => round((float) $v, 6), array_values($descriptor)));
        $path = $photo->store(self::FOLDER, self::DISK);
        $oldPhoto = $user->face_mobile_photo;
        $auto = $this->canAutoApprove($user);

        $user->forceFill([
            'face_mobile_photo' => $path,
            'face_mobile_submitted_at' => now(),
            'face_mobile_reviewed_by' => null,
        ] + ($auto ? [
            'face_descriptor_mobile' => $floats,
            'face_descriptor_mobile_pending' => null,
            'face_mobile_status' => 'approved',
            'face_mobile_note' => self::AUTO_NOTE,
            'face_mobile_reviewed_at' => now(),
        ] : [
            'face_descriptor_mobile_pending' => $floats,
            'face_mobile_status' => 'pending',
            'face_mobile_note' => null,
            'face_mobile_reviewed_at' => null,
        ]))->save();

        if ($oldPhoto && $oldPhoto !== $path) {
            Storage::disk(self::DISK)->delete($oldPhoto);
        }

        $this->notifyAdmins($user, $auto);

        return ['dimensions' => count(json_decode($floats))] + $this->status($user);
    }

    /** HR mencabut wajah mobile (mis. hasil daftar otomatis yang mencurigakan). Karyawan harus daftar ulang. */
    public function revoke(User $user, User $reviewer, string $note): void
    {
        if (empty($user->face_descriptor_mobile)) {
            throw new \DomainException('Karyawan ini tidak punya wajah mobile aktif.');
        }

        $user->forceFill([
            'face_descriptor_mobile' => null,
            'face_descriptor_mobile_pending' => null,
            'face_mobile_status' => 'rejected',
            'face_mobile_note' => $note,
            'face_mobile_reviewed_by' => $reviewer->id,
            'face_mobile_reviewed_at' => now(),
        ])->save();

        $this->notifyUser($user, 'Wajahmu perlu didaftarkan ulang', "Catatan HR: {$note}. Yuk daftar ulang wajahmu dari aplikasi.", 'face_rejected');
    }

    public function approve(User $user, User $reviewer): void
    {
        if ($user->face_mobile_status !== 'pending' || empty($user->face_descriptor_mobile_pending)) {
            throw new \DomainException('Tidak ada pendaftaran wajah yang menunggu persetujuan.');
        }

        DB::transaction(function () use ($user, $reviewer) {
            $user->forceFill([
                'face_descriptor_mobile' => $user->face_descriptor_mobile_pending,
                'face_descriptor_mobile_pending' => null,
                'face_mobile_status' => 'approved',
                'face_mobile_note' => null,
                'face_mobile_reviewed_by' => $reviewer->id,
                'face_mobile_reviewed_at' => now(),
            ])->save();
        });

        $this->notifyUser($user, 'Wajahmu udah aktif!', 'Data wajahmu udah disetujui HR. Sekarang kamu bisa langsung absen dari aplikasi.', 'face_approved');
    }

    public function reject(User $user, User $reviewer, string $note): void
    {
        if ($user->face_mobile_status !== 'pending') {
            throw new \DomainException('Tidak ada pendaftaran wajah yang menunggu persetujuan.');
        }

        $user->forceFill([
            'face_descriptor_mobile_pending' => null,
            'face_mobile_status' => 'rejected',
            'face_mobile_note' => $note,
            'face_mobile_reviewed_by' => $reviewer->id,
            'face_mobile_reviewed_at' => now(),
        ])->save();

        $this->notifyUser($user, 'Foto wajahmu perlu diulang, nih', "Catatan HR: {$note}. Yuk daftar ulang dengan foto wajah yang lebih jelas.", 'face_rejected');
    }

    /**
     * Bandingkan vektor dari HP dengan wajah yang disetujui. Mengembalikan kode galat atau null bila cocok.
     *
     * @return array{error: ?string, distance: ?float}
     */
    public function verify(User $user, array $descriptor): array
    {
        $stored = json_decode((string) $user->face_descriptor_mobile, true);
        if (!is_array($stored) || empty($stored)) {
            return ['error' => 'FACE_NOT_APPROVED', 'distance' => null];
        }

        $probe = array_map('floatval', array_values($descriptor));
        if (count($probe) !== count($stored)) {
            return ['error' => 'FACE_DIMENSION_MISMATCH', 'distance' => null];
        }

        $distance = $this->distance($probe, array_map('floatval', $stored));
        if ($distance === null) {
            return ['error' => 'FACE_INVALID', 'distance' => null];
        }
        if ($distance < (float) config('face.mobile_replay_distance')) {
            return ['error' => 'FACE_REPLAY', 'distance' => $distance];
        }
        if ($distance > (float) config('face.mobile_max_distance')) {
            return ['error' => 'FACE_MISMATCH', 'distance' => $distance];
        }

        // Cegah titip absen: wajah yang lebih mirip karyawan lain yang terdaftar daripada pemilik akun ditolak.
        if (config('face.mobile_identity_check', true)) {
            $nearest = $this->nearestOtherUser($user, $probe);
            if ($nearest && self::isCloserToOther($distance, $nearest['distance'], (float) config('face.mobile_identity_margin', 0.05))) {
                return [
                    'error' => 'FACE_MISMATCH',
                    'distance' => $distance,
                    'nearest_user_id' => $nearest['user_id'],
                    'nearest_distance' => $nearest['distance'],
                ];
            }
        }

        return ['error' => null, 'distance' => $distance];
    }

    /** Wajah dianggap milik orang lain bila jaraknya ke karyawan lain lebih dekat (dengan margin) daripada ke pemilik akun. */
    public static function isCloserToOther(float $ownDistance, float $otherDistance, float $margin): bool
    {
        return $otherDistance + $margin < $ownDistance;
    }

    /**
     * Karyawan lain dengan wajah mobile aktif yang paling mirip dengan vektor ini.
     *
     * @return array{user_id: int, distance: float}|null
     */
    public function nearestOtherUser(User $user, array $probe): ?array
    {
        $best = null;
        $others = User::query()
            ->whereNotNull('face_descriptor_mobile')
            ->where('id', '<>', $user->id)
            ->pluck('face_descriptor_mobile', 'id');

        foreach ($others as $id => $json) {
            $vector = json_decode((string) $json, true);
            if (!is_array($vector) || count($vector) !== count($probe)) {
                continue;
            }
            $d = $this->distance($probe, array_map('floatval', $vector));
            if ($d !== null && ($best === null || $d < $best['distance'])) {
                $best = ['user_id' => (int) $id, 'distance' => $d];
            }
        }

        return $best;
    }

    /** Jarak Euclidean antara dua vektor yang sudah dinormalisasi L2. */
    public function distance(array $a, array $b): ?float
    {
        $na = sqrt(array_sum(array_map(fn ($x) => $x * $x, $a)));
        $nb = sqrt(array_sum(array_map(fn ($x) => $x * $x, $b)));
        if ($na == 0.0 || $nb == 0.0) {
            return null;
        }

        $sum = 0.0;
        foreach ($a as $i => $x) {
            $d = $x / $na - $b[$i] / $nb;
            $sum += $d * $d;
        }

        return round(sqrt($sum), 4);
    }

    private function notifyAdmins(User $user, bool $auto = false): void
    {
        [$title, $body, $category] = $auto
            ? ['Wajah Mobile Aktif', "{$user->name} mendaftarkan wajah dari aplikasi dan disetujui otomatis. Cek fotonya bila perlu.", 'face_enrollment_auto']
            : ['Pendaftaran Wajah Baru', "{$user->name} mendaftarkan wajah dari aplikasi dan menunggu persetujuan.", 'face_enrollment'];

        try {
            User::where('role', 'admin')->where('is_active', 1)->get()->each(
                fn (User $admin) => $admin->notify(new HaadhirAppNotification($title, $body, $category, ['user_id' => $user->id]))
            );
        } catch (\Throwable $e) {
            Log::warning('Notify admin face enrollment failed', ['error' => $e->getMessage()]);
        }
    }

    private function notifyUser(User $user, string $title, string $body, string $category): void
    {
        try {
            $user->notify(new HaadhirAppNotification($title, $body, $category));
        } catch (\Throwable $e) {
            Log::warning('Notify face decision failed', ['error' => $e->getMessage()]);
        }
    }
}

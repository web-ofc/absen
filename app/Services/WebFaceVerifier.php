<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Verifikasi wajah absen mobile memakai model yang SAMA dengan absen web (face-api, 128 angka).
 *
 * Foto absen dari aplikasi dikirim ke face-service lokal (folder face-service/, Node, 127.0.0.1)
 * untuk dihitung vektornya, lalu dibandingkan dengan users.face_descriptor (wajah web).
 * Kalibrasi 15-12-2026: wajah sendiri 0.28–0.44, orang lain paling mirip 0.43–0.56.
 */
class WebFaceVerifier
{
    public function enabled(): bool
    {
        return (bool) config('face.web_model_enabled');
    }

    /** Vektor wajah web karyawan (128 angka) atau null bila belum terdaftar / rusak. */
    public function webDescriptor(User $user): ?array
    {
        return self::parseDescriptor($user->face_descriptor);
    }

    public static function parseDescriptor(mixed $json): ?array
    {
        if (!is_string($json) || $json === '') {
            return null;
        }
        $vector = json_decode($json, true);
        if (!is_array($vector) || count($vector) !== 128) {
            return null;
        }
        foreach ($vector as $v) {
            if (!is_numeric($v)) {
                return null;
            }
        }

        return array_map('floatval', array_values($vector));
    }

    /** Jarak Euclidean biasa, sama dengan faceapi.euclideanDistance di web. */
    public static function distance(array $a, array $b): float
    {
        $sum = 0.0;
        foreach ($a as $i => $x) {
            $d = $x - $b[$i];
            $sum += $d * $d;
        }

        return round(sqrt($sum), 4);
    }

    /**
     * Cocokkan foto absen dengan wajah web pemilik akun.
     *
     * @return array{error: ?string, distance: ?float, faces?: int, nearest_user_id?: int, nearest_distance?: float}
     *
     * @throws \RuntimeException bila face-service tidak bisa dihubungi (pemanggil boleh pakai cara lama).
     */
    public function verify(User $user, array $ownDescriptor, string $photoPath): array
    {
        $response = Http::timeout((int) config('face.web_model_timeout', 8))
            ->acceptJson()
            ->post(rtrim((string) config('face.web_model_url'), '/') . '/descriptor', ['path' => $photoPath]);

        if (!$response->successful()) {
            throw new \RuntimeException('face-service HTTP ' . $response->status() . ': ' . $response->body());
        }

        $result = $response->json();
        $probe = $result['descriptor'] ?? null;
        if (!is_array($probe) || count($probe) !== 128) {
            return ['error' => 'FACE_NOT_DETECTED', 'distance' => null, 'faces' => (int) ($result['faces'] ?? 0)];
        }
        $probe = array_map('floatval', $probe);

        $distance = self::distance($probe, $ownDescriptor);
        if ($distance > (float) config('face.web_model_max_distance', 0.5)) {
            return ['error' => 'FACE_MISMATCH', 'distance' => $distance, 'faces' => (int) $result['faces']];
        }

        // Titip absen: wajah lebih mirip karyawan lain yang terdaftar daripada pemilik akun.
        // Pengecualian: wajah terdaftar kedua akun itu orang yang sama (mis. akun tes / reviewer berwajah
        // pemilik) = pendaftaran ganda, bukan titip absen.
        $nearest = $this->nearestOtherUser($user, $probe);
        if ($nearest && FaceMobileService::isCloserToOther($distance, $nearest['distance'], (float) config('face.web_model_identity_margin', 0.02))) {
            $registeredGap = self::distance($ownDescriptor, $nearest['vector']);
            if (self::isSamePersonRegistration($registeredGap)) {
                \Illuminate\Support\Facades\Log::info('Wajah web terdaftar ganda (orang yang sama di dua akun)', [
                    'user_id' => $user->id, 'other_user_id' => $nearest['user_id'], 'registered_distance' => $registeredGap,
                ]);

                return ['error' => null, 'distance' => $distance, 'faces' => (int) $result['faces']];
            }

            return [
                'error' => 'FACE_MISMATCH',
                'distance' => $distance,
                'faces' => (int) $result['faces'],
                'nearest_user_id' => $nearest['user_id'],
                'nearest_distance' => $nearest['distance'],
            ];
        }

        return ['error' => null, 'distance' => $distance, 'faces' => (int) $result['faces']];
    }

    /** Dua wajah terdaftar dianggap orang yang sama bila jaraknya di bawah batas cocok absen. */
    public static function isSamePersonRegistration(float $registeredDistance): bool
    {
        return $registeredDistance <= (float) config('face.web_model_max_distance', 0.5);
    }

    /** @return array{user_id: int, distance: float, vector: array}|null */
    public function nearestOtherUser(User $user, array $probe): ?array
    {
        $best = null;
        $others = User::query()
            ->whereNotNull('face_descriptor')
            ->where('face_descriptor', '<>', '')
            ->where('id', '<>', $user->id)
            ->where('is_active', 1)
            ->pluck('face_descriptor', 'id');

        foreach ($others as $id => $json) {
            $vector = self::parseDescriptor($json);
            if ($vector === null) {
                continue;
            }
            $d = self::distance($probe, $vector);
            if ($best === null || $d < $best['distance']) {
                $best = ['user_id' => (int) $id, 'distance' => $d, 'vector' => $vector];
            }
        }

        return $best;
    }

    /**
     * Path file foto absen di disk: file upload langsung, atau foto base64 yang ditulis ke file sementara.
     * Kembalikan [path, apakah file sementara yang harus dihapus].
     *
     * @return array{0: ?string, 1: bool}
     */
    public static function photoPath(?UploadedFile $photoFile, ?string $base64): array
    {
        // Selalu disalin ke folder aplikasi: /tmp milik PHP-FPM bisa terpisah (PrivateTmp) dari /tmp face-service.
        $dir = storage_path('app/face-tmp');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $target = $dir . DIRECTORY_SEPARATOR . 'absen_' . bin2hex(random_bytes(8)) . '.jpg';

        if ($photoFile && $photoFile->isValid() && $photoFile->getRealPath()) {
            if (@copy($photoFile->getRealPath(), $target)) {
                return [$target, true];
            }
        }
        if (is_string($base64) && $base64 !== '') {
            $data = preg_replace('#^data:image/[a-zA-Z0-9.+-]+;base64,#', '', $base64);
            $bytes = base64_decode((string) $data, true);
            if ($bytes !== false && $bytes !== '' && @file_put_contents($target, $bytes) !== false) {
                return [$target, true];
            }
        }

        return [null, false];
    }
}

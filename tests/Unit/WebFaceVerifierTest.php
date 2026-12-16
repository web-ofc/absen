<?php

namespace Tests\Unit;

use App\Services\WebFaceVerifier;
use Tests\TestCase;

class WebFaceVerifierTest extends TestCase
{
    public function test_parse_descriptor_accepts_only_128_numbers(): void
    {
        $ok = json_encode(array_fill(0, 128, 0.1));
        $this->assertCount(128, WebFaceVerifier::parseDescriptor($ok));
        $this->assertNull(WebFaceVerifier::parseDescriptor(json_encode(array_fill(0, 127, 0.1))));
        $this->assertNull(WebFaceVerifier::parseDescriptor('[0.1, "x"]'));
        $this->assertNull(WebFaceVerifier::parseDescriptor(null));
        $this->assertNull(WebFaceVerifier::parseDescriptor('rusak'));
    }

    public function test_distance_matches_plain_euclidean_like_face_api(): void
    {
        $this->assertSame(0.0, WebFaceVerifier::distance([0.1, 0.2], [0.1, 0.2]));
        $this->assertSame(5.0, WebFaceVerifier::distance([0, 0], [3, 4]));
    }

    public function test_same_person_registered_on_two_accounts_is_not_treated_as_proxy_attendance(): void
    {
        config(['face.web_model_max_distance' => 0.5]);
        // Staging 16-12-2026: wajah Kandias juga terdaftar di akun tes -> jarak dua wajah terdaftar kecil.
        $this->assertTrue(WebFaceVerifier::isSamePersonRegistration(0.30));
        // Karyawan berbeda: jarak wajah terdaftar jauh -> tetap titip absen.
        $this->assertFalse(WebFaceVerifier::isSamePersonRegistration(0.62));
    }
}

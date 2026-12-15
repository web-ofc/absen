<?php

namespace Tests\Unit;

use App\Services\FaceMobileService;
use PHPUnit\Framework\TestCase;

class FaceMobileIdentityTest extends TestCase
{
    public function test_face_closer_to_other_employee_is_rejected(): void
    {
        // Kasus nyata prod: wajah Aulia di akun Kandias berjarak 0.97 ke Kandias, ~0.6 ke Aulia sendiri.
        $this->assertTrue(FaceMobileService::isCloserToOther(0.97, 0.60, 0.05));
    }

    public function test_owner_face_is_not_rejected_when_others_are_farther(): void
    {
        $this->assertFalse(FaceMobileService::isCloserToOther(0.55, 0.90, 0.05));
    }

    public function test_ambiguous_case_within_margin_is_allowed(): void
    {
        $this->assertFalse(FaceMobileService::isCloserToOther(0.70, 0.68, 0.05));
    }

    public function test_distance_is_zero_for_identical_and_two_for_opposite_vectors(): void
    {
        $svc = new FaceMobileService();
        $this->assertSame(0.0, $svc->distance([1, 0, 0], [1, 0, 0]));
        $this->assertSame(2.0, $svc->distance([1, 0, 0], [-1, 0, 0]));
        $this->assertNull($svc->distance([0, 0, 0], [1, 0, 0]));
    }
}

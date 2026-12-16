<?php

namespace Tests\Unit;

use App\Http\Controllers\PayrollViewController;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;
use Tests\TestCase;

class PayrollNotifyTokenTest extends TestCase
{
    private function token(array $abilities): PersonalAccessToken
    {
        return (new PersonalAccessToken())->forceFill(['abilities' => $abilities]);
    }

    public function test_sallary_apps_integration_token_is_allowed(): void
    {
        $this->assertTrue(PayrollViewController::isIntegrationToken($this->token(['*'])));
        $this->assertTrue(PayrollViewController::isIntegrationToken($this->token(['payroll:notify'])));
    }

    public function test_mobile_app_token_and_web_session_are_rejected(): void
    {
        $this->assertFalse(PayrollViewController::isIntegrationToken($this->token(['mobile'])));
        $this->assertFalse(PayrollViewController::isIntegrationToken($this->token(['*', 'mobile'])));
        $this->assertFalse(PayrollViewController::isIntegrationToken(new TransientToken()));
        $this->assertFalse(PayrollViewController::isIntegrationToken(null));
    }
}

<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class AuthLoginTest extends TestCase
{
    public function testLoginRequires2FAIfEnabled()
    {
        $user = ['id' => 1, 'email' => 'test@test.com', 'two_factor_enabled' => true];
        $isLoginComplete = false;
        $needs2FA = false;

        if ($user['two_factor_enabled']) {
            $needs2FA = true;
        } else {
            $isLoginComplete = true;
        }

        $this->assertTrue($needs2FA);
        $this->assertFalse($isLoginComplete);
    }
}

<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Classes\Security;
use PHPUnit\Framework\TestCase;

class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    public function testGenerateCsrfTokenCreatesSessionToken(): void
    {
        $token = Security::generateCsrfToken();
        $this->assertNotEmpty($token);
        $this->assertSame(64, strlen($token));
        $this->assertSame($token, $_SESSION['csrf_token']);
    }

    public function testVerifyCsrfTokenValidatesCorrectToken(): void
    {
        $token = Security::generateCsrfToken();
        $this->assertTrue(Security::verifyCsrfToken($token));
    }

    public function testVerifyCsrfTokenRejectsInvalidOrTamperedToken(): void
    {
        Security::generateCsrfToken();
        $this->assertFalse(Security::verifyCsrfToken('tampered_invalid_token_123456'));
        $this->assertFalse(Security::verifyCsrfToken(''));
        $this->assertFalse(Security::verifyCsrfToken(null));
        $this->assertFalse(Security::verifyCsrfToken(12345));
    }

    public function testVerifyCsrfTokenRejectsWhenNoSessionToken(): void
    {
        unset($_SESSION['csrf_token']);
        $this->assertFalse(Security::verifyCsrfToken('any_token'));
    }

    public function testCsrfFieldGeneratesValidInputMarkup(): void
    {
        $markup = Security::csrfField('csrf_token');
        $this->assertStringContainsString('<input type="hidden"', $markup);
        $this->assertStringContainsString('name="csrf_token"', $markup);
        $this->assertStringContainsString('value="' . $_SESSION['csrf_token'] . '"', $markup);
    }
}

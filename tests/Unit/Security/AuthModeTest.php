<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Security;

use App\Security\AuthMode;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class AuthModeTest extends TestCase
{
    public function testAuthModeWithException(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIs('AUTH_MODE must be "form", "oidc" or "both", got "foo".');
        new AuthMode('foo');
    }

    #[TestWith([AuthMode::FORM, true, false])]
    #[TestWith([AuthMode::OIDC, false, true])]
    public function testAuthModeWithoutException(string $mode, bool $form, bool $oidc): void
    {
        $authMode = new AuthMode($mode);
        $this->assertEquals($form, $authMode->isForm());
        $this->assertEquals($oidc, $authMode->isOidc());
    }
}

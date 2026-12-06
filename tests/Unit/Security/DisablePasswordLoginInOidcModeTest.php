<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Security;

use App\Security\AuthMode;
use App\Security\DisablePasswordLoginInOidcMode;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

class DisablePasswordLoginInOidcModeTest extends TestCase
{
    use ProphecyTrait;

    public function testDisablePasswordLoginInOidcMode(): void
    {
        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->expectExceptionMessageIs('Password login is disabled. Please use single sign-on.');

        $authMode = new AuthMode(AuthMode::OIDC);
        $instance = new DisablePasswordLoginInOidcMode($authMode);

        $passport = $this->prophesize(Passport::class);
        $passport->hasBadge(PasswordCredentials::class)
            ->shouldBeCalled()
            ->willReturn(true);
        $event = new CheckPassportEvent(
            $this->prophesize(AuthenticatorInterface::class)->reveal(),
            $passport->reveal()
        );
        $instance($event);
    }

    public function testPasswordLoginInFormMode(): void
    {
        $authMode = new AuthMode(AuthMode::FORM);
        $instance = new DisablePasswordLoginInOidcMode($authMode);

        $passport = $this->prophesize(Passport::class);
        $passport->hasBadge(PasswordCredentials::class)->shouldNotBeCalled();
        $event = new CheckPassportEvent(
            $this->prophesize(AuthenticatorInterface::class)->reveal(),
            $passport->reveal()
        );
        $instance($event);
    }
}

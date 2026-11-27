<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

#[AsEventListener(event: CheckPassportEvent::class, priority: 2048)]
final readonly class DisablePasswordLoginInOidcMode
{
    public function __construct(private AuthMode $authMode)
    {
    }

    public function __invoke(CheckPassportEvent $event): void
    {
        if ($this->authMode->isOidc() && $event->getPassport()->hasBadge(PasswordCredentials::class)) {
            throw new CustomUserMessageAuthenticationException('Password login is disabled. Please use single sign-on.');
        }
    }
}

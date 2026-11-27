<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class AuthMode
{
    public const string FORM = 'form';
    public const string OIDC = 'oidc';

    public function __construct(#[Autowire(env: 'AUTH_MODE')] private readonly string $mode)
    {
        if (!\in_array($mode, [self::FORM, self::OIDC], true)) {
            throw new \LogicException(\sprintf('AUTH_MODE must be "form" or "oidc", got "%s".', $mode));
        }
    }

    public function isOidc(): bool
    {
        return self::OIDC === $this->mode;
    }

    public function isForm(): bool
    {
        return self::FORM === $this->mode;
    }
}

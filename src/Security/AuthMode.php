<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class AuthMode
{
    public const string FORM = 'form';
    public const string OIDC = 'oidc';
    public const string BOTH = 'both';

    public function __construct(#[Autowire(env: 'AUTH_MODE')] private readonly string $mode)
    {
        if (!\in_array($mode, [self::FORM, self::OIDC, self::BOTH], true)) {
            throw new \LogicException(\sprintf('AUTH_MODE must be "form", "oidc" or "both", got "%s".', $mode));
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

    public function isBoth(): bool
    {
        return self::BOTH === $this->mode;
    }
}

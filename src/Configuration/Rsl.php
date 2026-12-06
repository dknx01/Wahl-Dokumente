<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Configuration;

readonly class Rsl
{
    public function __construct(
        public ?string $copyrightType = null,
        public ?string $copyrightName = null,
        public ?string $copyrightContactUrl = null,
        public ?string $terms = null,
    ) {
    }
}

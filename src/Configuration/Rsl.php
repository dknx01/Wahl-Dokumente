<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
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

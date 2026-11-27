<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Tracking;

readonly class MatomoConfig
{
    public function __construct(
        public bool $enabled,
        public string $matomoDomain = '',
        public string $siteId = '',
        public bool $serverSide = true,
    ) {
    }
}

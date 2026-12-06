<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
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

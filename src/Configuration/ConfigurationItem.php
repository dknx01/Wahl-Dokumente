<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Configuration;

final readonly class ConfigurationItem
{
    /**
     * @param string[]|null $resultAsStart
     */
    public function __construct(
        public string $pageTitle,
        public string $impress,
        public string $logoPath,
        public string $organisationLogoPath,
        public string $uuHelpWk,
        public string $uuHelpLl,
        public string $privacy,
        public ?array $resultAsStart,
        public Rsl $rsl,
        public string $version,
        public ?string $faqFile,
    ) {
    }
}

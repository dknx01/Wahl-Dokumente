<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Twig\Extension;

use App\Configuration\Configuration;
use App\Tracking\MatomoConfig;
use Twig\Attribute\AsTwigFunction;

readonly class LayoutExtension
{
    public function __construct(
        private Configuration $configuration,
        private MatomoConfig $matomoConfig,
    ) {
    }

    #[AsTwigFunction('pageLogo')]
    public function logo(): string
    {
        return $this->configuration->getLogo();
    }

    #[AsTwigFunction('organisationLogo')]
    public function organisationLogo(): string
    {
        return $this->configuration->getOrganisationLogo();
    }

    #[AsTwigFunction('version')]
    public function version(): string
    {
        return $this->configuration->getVersion();
    }

    #[AsTwigFunction('faqContent')]
    public function faq(): string
    {
        return $this->configuration->faqFile();
    }

    #[AsTwigFunction('help')]
    public function help(string $type): string
    {
        return $this->configuration->getUuHelp($type);
    }

    #[AsTwigFunction('trackingStatus')]
    public function trackingStatus(): bool
    {
        return $this->matomoConfig->enabled;
    }
}

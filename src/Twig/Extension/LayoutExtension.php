<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Twig\Extension;

use App\Configuration\Configuration;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFunction;

class LayoutExtension
{
    public function __construct(
        private readonly Configuration $configuration,
        #[Autowire('%version%')] private readonly string $version,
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
        return $this->version;
    }
}

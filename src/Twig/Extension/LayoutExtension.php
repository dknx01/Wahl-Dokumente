<?php

namespace App\Twig\Extension;

use App\Configuration\Configuration;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFunction;

class LayoutExtension
{
    public function __construct(
        private readonly Configuration $configuration,
        #[Autowire('%version%')] private readonly string $version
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

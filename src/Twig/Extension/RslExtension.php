<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Twig\Extension;

use App\Configuration\Configuration;
use Dknx01\RslLib\Elements\Assets\UsageAssets;
use Dknx01\RslLib\Elements\Content\Content;
use Dknx01\RslLib\Elements\Copyright\Copyright;
use Dknx01\RslLib\Elements\License\License;
use Dknx01\RslLib\Elements\Probihits\Usage;
use Dknx01\RslLib\Elements\Terms\Terms;
use Dknx01\RslLib\RslBuilder;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

readonly class RslExtension
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private Configuration $configuration,
    ) {
    }

    #[AsTwigFunction('rsl')]
    public function __invoke(): string
    {
        $builder = new RslBuilder();
        $root = new Content('/');
        $root->addLicense(
            new License(prohibits: [
                Usage::new(UsageAssets::AI_ALL),
            ])
        )->addCopyright(new Copyright(
            $this->configuration->rsl()->copyrightName ?? $this->configuration->getPageTitle(),
            type: 'Organisation',
            contactUrl: $this->urlGenerator->generate('impress')
        ));
        $root->addTerms(new Terms($this->urlGenerator->generate('impress')));
        $builder->addContent($root);

        return $builder->getXml();
    }
}

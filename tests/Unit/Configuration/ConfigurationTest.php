<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Tests\Unit\Configuration;

use App\Configuration\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

class ConfigurationTest extends TestCase
{
    public function testNeededDataWithDefault(): void
    {
        $cache = new ArrayAdapter();
        $configuration = new Configuration(
            $cache,
            realpath(__DIR__.'/../../Data/wsa.config.example.php'),
            realpath(__DIR__.'/../../../'),
            'test'
        );

        $this->assertEquals('Das Impressum', $configuration->getImpress());
        $this->assertStringContainsString('Wahldokumente', $configuration->getVersion());
        $this->assertEquals('Dokumente', $configuration->getPageTitle());
        $this->assertStringContainsString('data:image/png;base64', $configuration->getUuHelp('ll'));
        $this->assertStringContainsString('data:image/png;base64', $configuration->getUuHelp('wk'));
        $this->assertStringContainsString('svg', $configuration->getLogo());
        $this->assertStringContainsString('svg', $configuration->getOrganisationLogo());
        $this->assertEquals('Datenschutz und Tracking Hinweis', $configuration->getPrivacy());
        $this->assertNull($configuration->rsl()->terms);
        $this->assertNull($configuration->rsl()->copyrightContactUrl);
        $this->assertNull($configuration->rsl()->copyrightName);
        $this->assertNull($configuration->rsl()->copyrightType);
        $this->assertFalse($configuration->resultsAsStart());
        $this->assertEquals('/home/faq-default.html.twig', $configuration->faqFile());
    }

    public function testNeededDataWithCustomSettings(): void
    {
        $cache = new ArrayAdapter();
        $configuration = new Configuration(
            $cache,
            realpath(__DIR__.'/../../Data/wsa.config.custom.php'),
            realpath(__DIR__.'/../../../'),
            'test'
        );

        $this->assertEquals('Das Impressum', $configuration->getImpress());
        $this->assertStringContainsString('Wahldokumente', $configuration->getVersion());
        $this->assertEquals('Dokumente', $configuration->getPageTitle());
        $this->assertStringContainsString('data:image/png;base64', $configuration->getUuHelp('ll'));
        $this->assertStringContainsString('data:image/png;base64', $configuration->getUuHelp('wk'));
        $this->assertStringContainsString('svg', $configuration->getLogo());
        $this->assertStringContainsString('svg', $configuration->getOrganisationLogo());
        $this->assertEquals('Datenschutz und Tracking Hinweis', $configuration->getPrivacy());
        $this->assertEquals('/terms', $configuration->rsl()->terms);
        $this->assertEquals('/contact', $configuration->rsl()->copyrightContactUrl);
        $this->assertEquals('Seite', $configuration->rsl()->copyrightName);
        $this->assertEquals('Organisation', $configuration->rsl()->copyrightType);
        $this->assertTrue($configuration->resultsAsStart());
        $this->assertEquals('/custom/faq.html.twig', $configuration->faqFile());
    }
}

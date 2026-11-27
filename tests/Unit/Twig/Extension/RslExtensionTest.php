<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Tests\Unit\Twig\Extension;

use App\Configuration\Configuration;
use App\Configuration\Rsl;
use App\Twig\Extension\RslExtension;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class RslExtensionTest extends TestCase
{
    use ProphecyTrait;

    public function testExtensionWithDefaultValues(): void
    {
        $urlGenerator = $this->prophesize(UrlGeneratorInterface::class);
        $urlGenerator->generate('impress')->shouldBeCalledTimes(2)->willReturn('http://example.com/impress');
        $configuration = $this->prophesize(Configuration::class);
        $rsl = new Rsl();

        $configuration->rsl()->willReturn($rsl);
        $configuration->getPageTitle()->willReturn('Test');

        $extension = new RslExtension(
            $urlGenerator->reveal(),
            $configuration->reveal()
        );

        $xml = $extension();
        $this->assertXmlStringEqualsXmlString(<<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<rsl xmlns="https://rslstandard.org/rsl">
  <content url="/">
    <license>
      <prohibits type="usage">ai-all</prohibits>
    </license>
    <copyright type="Organisation" contactUrl="http://example.com/impress">Test</copyright>
    <terms>http://example.com/impress</terms>
  </content>
</rsl>
XML,
            trim($xml));
    }
}

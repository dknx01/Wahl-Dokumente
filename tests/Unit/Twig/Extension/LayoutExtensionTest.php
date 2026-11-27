<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Tests\Unit\Twig\Extension;

use App\Configuration\Configuration;
use App\Tests\FakerTrait;
use App\Tracking\MatomoConfig;
use App\Twig\Extension\LayoutExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Twig\Attribute\AsTwigFunction;

#[CoversClass(LayoutExtension::class)]
class LayoutExtensionTest extends TestCase
{
    use FakerTrait;
    use ProphecyTrait;

    /** @var ObjectProphecy<Configuration> */
    private ObjectProphecy $configuration;
    private string $version;
    private LayoutExtension $extension;
    private MatomoConfig $matomoConfig;

    protected function setUp(): void
    {
        $this->loadFaker();
        $this->configuration = $this->prophesize(Configuration::class);
        $this->version = $this->faker->numerify('#.##.#');
        $this->matomoConfig = new MatomoConfig(false);

        $this->extension = new LayoutExtension($this->configuration->reveal(), $this->matomoConfig);
    }

    public function testLogoReturnsLogoFromConfiguration(): void
    {
        $logo = $this->faker->slug().'.png';

        $this->configuration
            ->getLogo()
            ->willReturn($logo)
            ->shouldBeCalledOnce();

        $this->assertSame($logo, $this->extension->logo());
    }

    public function testOrganisationLogoReturnsOrganisationLogoFromConfiguration(): void
    {
        $organisationLogo = $this->faker->slug().'.svg';

        $this->configuration
            ->getOrganisationLogo()
            ->willReturn($organisationLogo)
            ->shouldBeCalledOnce();

        $this->assertSame($organisationLogo, $this->extension->organisationLogo());
    }

    public function testLogoAndOrganisationLogoAreIndependent(): void
    {
        $logo = $this->faker->unique()->slug().'.png';
        $organisationLogo = $this->faker->unique()->slug().'.svg';

        $this->configuration->getLogo()->willReturn($logo);
        $this->configuration->getOrganisationLogo()->willReturn($organisationLogo);

        $this->assertSame($logo, $this->extension->logo());
        $this->assertSame($organisationLogo, $this->extension->organisationLogo());
        $this->assertNotSame($this->extension->logo(), $this->extension->organisationLogo());
    }

    public function testVersionReturnsInjectedVersion(): void
    {
        $this->configuration->getLogo()->shouldNotBeCalled();
        $this->configuration->getOrganisationLogo()->shouldNotBeCalled();
        $this->configuration->getVersion()->shouldBeCalledOnce()->willReturn($this->version);

        $this->assertSame($this->version, $this->extension->version());
    }

    public function testVersionDoesNotChangeBetweenCalls(): void
    {
        $this->configuration->getVersion()->shouldBeCalledTimes(2)->willReturn($this->version);

        $this->assertSame($this->extension->version(), $this->extension->version());
    }

    /**
     * @throws \ReflectionException
     */
    public function testTwigFunctionsAreRegisteredWithExpectedNames(): void
    {
        $expected = [
            'logo' => 'pageLogo',
            'organisationLogo' => 'organisationLogo',
            'version' => 'version',
            'faq' => 'faqContent',
            'help' => 'help',
        ];

        foreach ($expected as $method => $twigName) {
            $attributes = new \ReflectionMethod(LayoutExtension::class, $method)
                ->getAttributes(AsTwigFunction::class);

            $this->assertCount(1, $attributes, \sprintf('Method %s needs one AsTwigFunction attribute', $method));
            $this->assertSame($twigName, $attributes[0]->newInstance()->name);
        }
    }

    public function testFaq(): void
    {
        $this->configuration->faqFile()->shouldBeCalledOnce()->willReturn('faqContent');
        $this->assertEquals('faqContent', $this->extension->faq());
    }

    public function testHelp(): void
    {
        $this->configuration->getUuHelp('foo')->shouldBeCalledOnce()->willReturn('SomeContent');
        $this->assertEquals('SomeContent', $this->extension->help('foo'));
    }

    public function testTrackingStatus(): void
    {
        $this->assertFalse($this->extension->trackingStatus());
    }
}

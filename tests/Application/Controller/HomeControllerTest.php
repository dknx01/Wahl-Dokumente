<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Application\Controller;

use App\Tests\Fixtures\DocumentFixture;
use Dknx01\DataFixturesPhpUnit\Attributes\DataFixture;
use Dknx01\DataFixturesPhpUnit\Fixture\DataFixtureTrait;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HomeControllerTest extends WebTestCase
{
    use DataFixtureTrait;

    public function testPrivacy(): void
    {
        $client = static::createClient(['environment' => 'test']);
        $this->createDatabase();

        $client->request('GET', '/privacy');
        self::assertResponseIsSuccessful();
        $this->assertWindowTitleBar('Datenschutz');
    }

    #[DataFixture(DocumentFixture::class)]
    public function testIndex(): void
    {
        $client = static::createClient(['environment' => 'test']);
        $this->createDatabase();
        $this->loadFixtures();
        $crawler = $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        $this->assertCount(10, $crawler->filter('#documents > div'));
    }

    public function testFaq(): void
    {
        $client = static::createClient(['environment' => 'test']);
        $this->createDatabase();
        $client->request('GET', '/faq');
        self::assertResponseIsSuccessful();
        $this->assertWindowTitleBar('Häufig gestellte Fragen');
    }

    public function testHelp(): void
    {
        $client = static::createClient(['environment' => 'test']);
        $this->createDatabase();
        $client->request('GET', '/help');
        self::assertResponseIsSuccessful();
        $this->assertWindowTitleBar('Hilfe beim Ausfüllen');
    }

    public function testImpress(): void
    {
        $client = static::createClient(['environment' => 'test']);
        $this->createDatabase();
        $client->request('GET', '/impress');
        self::assertResponseIsSuccessful();
        $this->assertWindowTitleBar('Impressum');
    }

    public function createDatabase(): void
    {
        $em = KernelTestCase::getContainer()->get('doctrine')->getManager();

        $schemaTool = new SchemaTool($em);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($em->getMetadataFactory()->getAllMetadata());
    }

    public function assertWindowTitleBar(string $content): void
    {
        self::assertSelectorTextContains('body > main > section > div.window-titlebar', $content);
    }
}

<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration;

use Dknx01\DataFixturesPhpUnit\Faker\FakerTrait;
use Dknx01\DataFixturesPhpUnit\Fixture\DataFixtureTrait;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class IntegrationTestCase extends KernelTestCase
{
    use DataFixtureTrait;
    use FakerTrait;

    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        KernelTestCase::bootKernel(['environment' => 'test']);

        $this->em = KernelTestCase::getContainer()->get('doctrine')->getManager();

        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());
    }

    protected function tearDown(): void
    {
        $this->em->close();
        KernelTestCase::tearDown();
    }
}

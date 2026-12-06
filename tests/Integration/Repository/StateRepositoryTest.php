<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Repository;

use App\Entity\State;
use App\Repository\StateRepository;
use App\Tests\Fixtures\DocumentFixture;
use App\Tests\Fixtures\SignatureCountFixture;
use App\Tests\Fixtures\StateFixture;
use App\Tests\Integration\IntegrationTestCase;
use Dknx01\DataFixturesPhpUnit\Attributes\DataFixture;

class StateRepositoryTest extends IntegrationTestCase
{
    #[DataFixture(StateFixture::class)]
    public function testFindAll(): void
    {
        $this->loadFixtures();
        $container = static::getContainer();
        /** @var StateRepository $stateRepo */
        $stateRepo = $container->get(StateRepository::class);
        $this->assertCount(17, $stateRepo->findAll());
    }

    #[DataFixture(StateFixture::class)]
    public function testAddNewEntry(): void
    {
        $container = static::getContainer();
        /** @var StateRepository $stateRepo */
        $stateRepo = $container->get(StateRepository::class);
        $state = new State();
        $state->setName('Foo');
        $stateRepo->save($state, true);
        $this->assertSame($state, $stateRepo->findOneBy(['name' => 'Foo']));
    }

    #[DataFixture(DocumentFixture::class)]
    public function testFindAllStatesWithActiveDocuments(): void
    {
        $this->loadFixtures();
        $this->assertNotEmpty(static::getContainer()->get(StateRepository::class)->findAllStatesWithActiveDocuments());
    }

    #[DataFixture(SignatureCountFixture::class)]
    public function testFindAllStatesWithSignatureCounts(): void
    {
        $this->loadFixtures();
        $this->assertNotEmpty(static::getContainer()->get(StateRepository::class)->findAllStatesWithSignatureCounts());
    }
}

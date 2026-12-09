<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Fixtures;

use App\Entity\State;
use App\Tests\Faker\CustomFaker;
use Dknx01\DataFixturesPhpUnit\Contract\FakerAware;
use Doctrine\Common\DataFixtures\FixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Generator;

class StateFixture implements FixtureInterface, FakerAware
{
    /** @var Generator&CustomFaker */
    private Generator $faker;

    /**
     * @param Generator&CustomFaker $faker
     */
    public function setFaker(Generator $faker): void
    {
        $this->faker = $faker;
    }

    public function load(ObjectManager $manager): void
    {
        foreach ($this->faker->allStates() as $stateName) {
            $state = new State();
            $state->setName($stateName);
            $manager->persist($state);
            $manager->flush();
        }
    }
}

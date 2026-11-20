<?php

namespace App\Tests\Fixtures;

use App\Entity\State;
use Dknx01\DataFixturesPhpUnit\Contract\FakerAware;
use Doctrine\Common\DataFixtures\FixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Generator;

class StateFixture implements FixtureInterface, FakerAware
{
    private Generator $faker;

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

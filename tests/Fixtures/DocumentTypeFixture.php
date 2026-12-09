<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Fixtures;

use App\Entity\DocumentType;
use App\Tests\Faker\CustomFaker;
use Dknx01\DataFixturesPhpUnit\Contract\FakerAware;
use Doctrine\Common\DataFixtures\FixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Generator;

class DocumentTypeFixture implements FixtureInterface, FakerAware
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
        $i = 0;
        while ($i < 5) {
            $type = new DocumentType();
            $type->setName($this->faker->documentType());
            $type->setYear($this->faker->numberBetween(2026, 2035));
            $type->setSignatureThreshold($this->faker->numberBetween(0, 10000));

            $manager->persist($type);
            ++$i;
        }
        $manager->flush();
    }
}

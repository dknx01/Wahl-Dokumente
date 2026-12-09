<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Fixtures;

use App\Entity\Document;
use App\Entity\SignatureCount;
use App\Entity\User;
use App\Tests\Faker\CustomFaker;
use Dknx01\DataFixturesPhpUnit\Attributes\DependFixture;
use Dknx01\DataFixturesPhpUnit\Contract\FakerAware;
use Doctrine\Common\DataFixtures\FixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Generator;

#[DependFixture(DocumentFixture::class)]
#[DependFixture(UserFixture::class)]
class SignatureCountFixture implements FixtureInterface, FakerAware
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
        $user = $manager->getRepository(User::class)->findAll()[0];
        $document = $manager->getRepository(Document::class)->findAll();
        $i = 0;
        while ($i < 5) {
            $count = new SignatureCount();
            $count->setDocument($this->faker->randomElement($document));
            $count->setAmount($this->faker->numberBetween(1, 100));
            $count->setConfirmed(true);
            $count->setRecordedBy($user);
            $manager->persist($count);
            ++$i;
        }
        $manager->flush();
    }
}

<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Fixtures;

use App\Entity\Document;
use App\Entity\DocumentType;
use App\Entity\State;
use App\Tests\Faker\CustomFaker;
use Dknx01\DataFixturesPhpUnit\Attributes\DependFixture;
use Dknx01\DataFixturesPhpUnit\Contract\FakerAware;
use Doctrine\Common\DataFixtures\FixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Generator;

#[DependFixture(StateFixture::class)]
#[DependFixture(DocumentTypeFixture::class)]
class DocumentFixture implements FixtureInterface, FakerAware
{
    /** @var Generator&CustomFaker */
    private Generator $faker;

    /**
     * @param callable|null $callback
     */
    public function __construct(private $callback = null, private readonly int $max = 10)
    {
    }

    /**
     * @param Generator&CustomFaker $faker
     */
    public function setFaker(Generator $faker): void
    {
        $this->faker = $faker;
    }

    public function load(ObjectManager $manager): void
    {
        $states = $manager->getRepository(State::class)->findAll();
        $documentTypes = $manager->getRepository(DocumentType::class)->findAll();

        $i = $this->max;
        while ($i > 0) {
            $document = new Document();
            if (\is_callable($this->callback)) {
                $document = \call_user_func($this->callback, ...['document' => $document, 'states' => $states, 'types' => $documentTypes]);
            } else {
                $document->setState($this->faker->randomElement($states));
                $document->setTitle($this->faker->sentence());
                $document->setDescription($this->faker->text());
                $document->setType($this->faker->randomElement($documentTypes));
                $document->setFileName('test_Dokument_'.$this->faker->randomNumber().'.pdf');
                $document->setArchived(false);
            }
            $manager->persist($document);
            --$i;
        }
        $manager->flush();
    }
}

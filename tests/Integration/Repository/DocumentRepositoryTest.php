<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Repository;

use App\Entity\Document;
use App\Entity\DocumentType;
use App\Entity\State;
use App\Repository\DocumentRepository;
use App\Repository\DocumentTypeRepository;
use App\Repository\StateRepository;
use App\Tests\Builder\DocumentBuilder;
use App\Tests\Fixtures\DocumentFixture;
use App\Tests\Fixtures\DocumentTypeFixture;
use App\Tests\Fixtures\SignatureCountFixture;
use App\Tests\Fixtures\StateFixture;
use App\Tests\Integration\IntegrationTestCase;
use Dknx01\DataFixturesPhpUnit\Attributes\DataFixture;

use function Symfony\Component\String\u;

class DocumentRepositoryTest extends IntegrationTestCase
{
    /**
     * @param State[]        $states
     * @param DocumentType[] $types
     *
     * @throws \Random\RandomException
     */
    public static function createActiveDocuments(Document $document, array $states, array $types): Document
    {
        $document->setState($states[random_int(0, \count($states) - 1)]);
        $document->setType($types[random_int(0, \count($types) - 1)]);
        $document->setArchived(false);
        $document->setTitle('test Document');
        $document->setDescription('test Document');
        $document->setFileName('test.pdf');

        return $document;
    }

    #[DataFixture(new DocumentFixture(self::createActiveDocuments(...), 1))]
    public function testFindActive(): void
    {
        $this->loadFixtures();
        $this->assertCount(1, static::getContainer()->get(DocumentRepository::class)->findActive());
    }

    #[DataFixture(SignatureCountFixture::class)]
    public function testFindOverview(): void
    {
        $this->loadFixtures();
        $repo = static::getContainer()->get(DocumentRepository::class);
        $overview = $repo->findOverview();
        $this->assertGreaterThanOrEqual(1, \count($overview));
        $overview = $repo->findOverview('e');
        $this->assertGreaterThanOrEqual(1, \count($overview));
        $all = $repo->findAll();
        $overview = $repo->findOverview(state: $all[0]->getState()->getName());
        $this->assertGreaterThanOrEqual(1, \count($overview));
    }

    #[DataFixture(StateFixture::class)]
    #[DataFixture(DocumentTypeFixture::class)]
    public function testFindByStateId(): void
    {
        $this->loadFixtures();
        $this->createDocumentsForStates();
        $state = self::getContainer()->get(StateRepository::class)->findOneBy(['name' => 'Berlin']);
        $type = self::getContainer()->get(DocumentTypeRepository::class)->findAll()[0];
        $repo = static::getContainer()->get(DocumentRepository::class);
        $repo->save(
            new DocumentBuilder($this->getFaker())
                ->withState($state)
                ->withType($type)
                ->build()
        );

        $this->assertGreaterThanOrEqual(1, $repo->findByStateId($state->getName()));
    }

    #[DataFixture(new DocumentFixture(max: 1))]
    public function testDelete(): void
    {
        $this->loadFixtures();
        $repo = static::getContainer()->get(DocumentRepository::class);
        $all = $repo->findAll();
        $this->assertCount(1, $all, 'One document should exists');
        $repo->delete($all[0]);
        $this->assertEmpty($repo->findAll(), 'No documents should be existing');
    }

    #[DataFixture(StateFixture::class)]
    #[DataFixture(DocumentTypeFixture::class)]
    public function testFindByTitle(): void
    {
        $this->loadFixtures();
        $this->createDocumentsForStates();
        $repo = static::getContainer()->get(DocumentRepository::class);
        $this->assertCount(1, $repo->findByTitle('Document', 'Berlin'));
    }

    public function testSaveShouldFail(): void
    {
        $class = u(Document::class)->replace('\\', '\\\\');
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches("#^Instances of .+ are not supported, only {$class}.$#");

        static::getContainer()->get(DocumentRepository::class)->save(new class {});
    }

    #[DataFixture(StateFixture::class)]
    #[DataFixture(DocumentTypeFixture::class)]
    public function testSave(): void
    {
        $this->loadFixtures();

        $repo = static::getContainer()->get(DocumentRepository::class);
        $this->assertCount(0, $repo->findAll(), 'Document table should be empty');

        $stateRepo = static::getContainer()->get(StateRepository::class);
        $states = $stateRepo->findAll();

        $document = new Document();
        $document->setTitle('Test Document');
        $document->setArchived(false);
        $document->setFileName('Test Document.pdf');
        $document->setState($states[0]);
        $document->setType(static::getContainer()->get(DocumentTypeRepository::class)->findAll()[0]);
        $repo->save($document);

        $this->assertCount(1, $repo->findAll(), 'Document table NOT should be empty');
    }

    private function createDocumentsForStates(): void
    {
        $repo = static::getContainer()->get(DocumentRepository::class);
        $states = self::getContainer()->get(StateRepository::class)->findAll();
        $types = self::getContainer()->get(DocumentTypeRepository::class)->findAll();
        foreach ($states as $state) {
            $document = new Document();
            $document->setTitle($this->getFaker()->company().' Document');
            $document->setArchived(false);
            $document->setFileName('Test Document.pdf');
            $document->setState($state);
            $document->setDescription(implode(' ', $this->getFaker()->words()));
            $document->setType($this->getFaker()->randomElement($types));
            $repo->save($document);
        }
    }
}

<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Repository;

use App\Entity\Document;
use App\Entity\SignatureCount;
use App\Repository\DocumentRepository;
use App\Repository\SignatureCountRepository;
use App\Repository\UserRepository;
use App\Tests\Fixtures\DocumentFixture;
use App\Tests\Fixtures\UserFixture;
use App\Tests\Integration\IntegrationTestCase;
use Dknx01\DataFixturesPhpUnit\Attributes\DataFixture;

class SignatureCountRepositoryTest extends IntegrationTestCase
{
    #[DataFixture(DocumentFixture::class)]
    #[DataFixture(UserFixture::class)]
    public function testSumForDocument(): void
    {
        $this->loadFixtures();
        $user = static::getContainer()->get(UserRepository::class)->findAll()[0];
        $documents = static::getContainer()->get(DocumentRepository::class)->findAll();
        $document = $documents[0];

        $signatureCount = new SignatureCount();
        $signatureCount->setDocument($document);
        $signatureCount->setRecordedBy($user);
        $signatureCount->setConfirmed(false);
        $signatureCount->setAmount(10);

        /** @var SignatureCountRepository $repo */
        $repo = static::getContainer()->get(SignatureCountRepository::class);
        $repo->save($signatureCount);

        $sumForDocument = $repo->sumForDocument($document, false);
        $this->assertEquals(10, $sumForDocument);
    }

    #[DataFixture(DocumentFixture::class)]
    #[DataFixture(UserFixture::class)]
    public function testSumForDocumentOnlyConfirmed(): void
    {
        $this->loadFixtures();
        $user = static::getContainer()->get(UserRepository::class)->findAll()[0];
        $documents = static::getContainer()->get(DocumentRepository::class)->findAll();
        $document = $documents[0];

        $signatureCount = new SignatureCount();
        $signatureCount->setDocument($document);
        $signatureCount->setRecordedBy($user);
        $signatureCount->setConfirmed(false);
        $signatureCount->setAmount(10);

        /** @var SignatureCountRepository $repo */
        $repo = static::getContainer()->get(SignatureCountRepository::class);
        $repo->save($signatureCount);
        $signatureCount = new SignatureCount();
        $signatureCount->setDocument($document);
        $signatureCount->setRecordedBy($user);
        $signatureCount->setConfirmed(true);
        $signatureCount->setAmount(20);
        $repo->save($signatureCount);

        $sumForDocument = $repo->sumForDocument($document);
        $this->assertEquals(20, $sumForDocument);
    }

    #[DataFixture(DocumentFixture::class)]
    #[DataFixture(UserFixture::class)]
    public function testFindAllOrderedByTime(): void
    {
        $this->loadFixtures();
        /** @var SignatureCountRepository $repo */
        $repo = static::getContainer()->get(SignatureCountRepository::class);
        $user = static::getContainer()->get(UserRepository::class)->findAll()[0];
        $documents = static::getContainer()->get(DocumentRepository::class)->findAll();
        $document = $documents[0];

        $signatureCount = new SignatureCount();
        $signatureCount->setDocument($document);
        $signatureCount->setRecordedBy($user);
        $signatureCount->setConfirmed(true);
        $signatureCount->setAmount(10);
        $signatureCount->setRecordedAt(new \DateTimeImmutable('-1 day'));

        $repo->save($signatureCount);
        $signatureCount2 = new SignatureCount();
        $signatureCount2->setDocument($document);
        $signatureCount2->setRecordedBy($user);
        $signatureCount2->setConfirmed(true);
        $signatureCount2->setAmount(20);
        $repo->save($signatureCount2);

        $results = $repo->findAllOrderedByTime();
        $this->assertCount(2, $results);
        $this->assertEquals($signatureCount2, $results[0]);
        $this->assertEquals($signatureCount, $results[1]);
    }

    #[DataFixture(DocumentFixture::class)]
    #[DataFixture(UserFixture::class)]
    public function testSumsPerDocument(): void
    {
        $this->loadFixtures();
        $repo = static::getContainer()->get(SignatureCountRepository::class);
        $user = static::getContainer()->get(UserRepository::class)->findAll()[0];
        /** @var Document[] $documents */
        $documents = static::getContainer()->get(DocumentRepository::class)->findAll();
        $document = $documents[0];

        $signatureCount = new SignatureCount();
        $signatureCount->setDocument($document);
        $signatureCount->setRecordedBy($user);
        $signatureCount->setConfirmed(true);
        $signatureCount->setAmount(10);
        $repo->save($signatureCount);
        $signatureCount2 = new SignatureCount();
        $signatureCount2->setDocument($documents[1]);
        $signatureCount2->setRecordedBy($user);
        $signatureCount2->setConfirmed(true);
        $signatureCount2->setAmount(20);
        $repo->save($signatureCount2);

        $results = $repo->sumsPerDocument();
        $this->assertCount(2, $results);
    }

    #[DataFixture(DocumentFixture::class)]
    #[DataFixture(UserFixture::class)]
    public function testSumsPerDocumentForState(): void
    {
        $this->loadFixtures();
        $repo = static::getContainer()->get(SignatureCountRepository::class);
        $user = static::getContainer()->get(UserRepository::class)->findAll()[0];
        /** @var Document[] $documents */
        $documents = static::getContainer()->get(DocumentRepository::class)->findAll();
        $document = $documents[0];

        $signatureCount = new SignatureCount();
        $signatureCount->setDocument($document);
        $signatureCount->setRecordedBy($user);
        $signatureCount->setConfirmed(true);
        $signatureCount->setAmount(10);
        $repo->save($signatureCount);
        $signatureCount2 = new SignatureCount();
        $signatureCount2->setDocument($documents[1]);
        $signatureCount2->setRecordedBy($user);
        $signatureCount2->setConfirmed(true);
        $signatureCount2->setAmount(20);
        $repo->save($signatureCount2);

        $results = $repo->sumsPerDocument(state: $documents[1]->getState()->getName());
        $this->assertCount(1, $results);
    }

    #[DataFixture(DocumentFixture::class)]
    #[DataFixture(UserFixture::class)]
    public function testSumsPerDocumentForSearch(): void
    {
        $this->loadFixtures();
        $repo = static::getContainer()->get(SignatureCountRepository::class);
        $user = static::getContainer()->get(UserRepository::class)->findAll()[0];
        /** @var Document[] $documents */
        $documents = static::getContainer()->get(DocumentRepository::class)->findAll();
        $document = $documents[0];

        $signatureCount = new SignatureCount();
        $signatureCount->setDocument($document);
        $signatureCount->setRecordedBy($user);
        $signatureCount->setConfirmed(true);
        $signatureCount->setAmount(10);
        $repo->save($signatureCount);
        $signatureCount2 = new SignatureCount();
        $signatureCount2->setDocument($documents[1]);
        $signatureCount2->setRecordedBy($user);
        $signatureCount2->setConfirmed(true);
        $signatureCount2->setAmount(20);
        $repo->save($signatureCount2);

        $results = $repo->sumsPerDocument(substr($documents[1]->getTitle(), 1, 2));
        $this->assertNotEmpty($results);
    }
}

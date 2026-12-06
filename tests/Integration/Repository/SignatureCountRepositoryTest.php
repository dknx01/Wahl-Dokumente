<?php

namespace App\Tests\Integration\Repository;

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

    public function testFindAllOrderedByTime()
    {

    }

    public function testSumsPerDocument()
    {

    }
}

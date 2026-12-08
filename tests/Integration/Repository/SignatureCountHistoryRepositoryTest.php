<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Repository;

use App\Repository\SignatureCountHistoryRepository;
use App\Repository\SignatureCountRepository;
use App\Tests\Fixtures\SignatureCountFixture;
use App\Tests\Integration\IntegrationTestCase;
use Dknx01\DataFixturesPhpUnit\Attributes\DataFixture;

class SignatureCountHistoryRepositoryTest extends IntegrationTestCase
{
    #[DataFixture(SignatureCountFixture::class)]
    public function testFindForSignatureCount(): void
    {
        $this->loadFixtures();
        $scRepo = static::getContainer()->get(SignatureCountRepository::class);

        $signatureCounts = $scRepo->findAll();
        $sc = $signatureCounts[0];
        $beforeCount = $sc->getAmount();
        $sc->setAmount($beforeCount + 20);
        $scRepo->save($sc);

        /** @var SignatureCountHistoryRepository $repo */
        $repo = static::getContainer()->get(SignatureCountHistoryRepository::class);
        $result = $repo->findForSignatureCount($sc->getId());
        $this->assertCount(1, $result);

        $this->assertArraysAreEqual([
            'amount' => [
                'old' => $beforeCount,
                'new' => $beforeCount + 20,
            ],
        ], $result[0]->getChanges());
    }
}

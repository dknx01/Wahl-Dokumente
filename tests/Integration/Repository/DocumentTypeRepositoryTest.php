<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Repository;

use App\Repository\DocumentTypeRepository;
use App\Tests\Integration\IntegrationTestCase;
use Doctrine\ORM\Query\Expr\OrderBy;

class DocumentTypeRepositoryTest extends IntegrationTestCase
{
    public function testFetchAllOrderedByNameAsQueryBuilder(): void
    {
        $repo = static::getContainer()->get(DocumentTypeRepository::class);
        $qb = $repo->fetchAllOrderedByNameAsQueryBuilder();

        /** @var OrderBy $orderedBy */
        $orderedBy = $qb->getDQLPart('orderBy')[0];

        $this->assertEquals('documentType.name ASC', $orderedBy->getParts()[0]);
    }
}

<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Repository;

use App\Entity\Document;
use App\Entity\SignatureCount;
use App\Entity\State;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;

/**
 * @extends BaseRepository<SignatureCount>
 */
class SignatureCountRepository extends BaseRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SignatureCount::class);
    }

    /**
     * Summe der erfassten Unterschriften eines Dokuments.
     */
    public function sumForDocument(Document $document, bool $onlyConfirmed = true): int
    {
        $qb = $this->createQueryBuilder('s')
            ->select('COALESCE(SUM(s.amount), 0)')
            ->where('s.document = :document')
            ->setParameter('document', $document->getId(), type: UuidType::NAME);

        if ($onlyConfirmed) {
            $qb->andWhere('s.confirmed = true');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return SignatureCount[]
     */
    public function findAllOrderedByTime(): array
    {
        $qb = $this->createQueryBuilder('s')
            ->orderBy('s.recordedAt', 'DESC')
            ->addOrderBy('s.id', 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * @return list<array{title: string, state: ?string, confirmedSum: int, unconfirmedSum: int, threshold: int}>
     */
    public function sumsPerDocument(?string $search = null, ?string $state = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->select('d.title AS title', 'st.name AS state', 't.signatureThreshold AS threshold')
            ->addSelect('COALESCE(SUM(CASE WHEN s.confirmed = true THEN s.amount ELSE 0 END), 0) AS confirmedSum')
            ->addSelect('COALESCE(SUM(CASE WHEN s.confirmed = false THEN s.amount ELSE 0 END), 0) AS unconfirmedSum')
            ->innerJoin('s.document', 'd')
            ->leftJoin('d.type', 't')
            ->leftJoin('d.state', 'st')
            ->groupBy('d.id')
            ->addGroupBy('d.title')
            ->addGroupBy('st.name')
            ->orderBy('d.title', 'ASC');

        if (null !== $search && '' !== $search) {
            $qb->andWhere('d.title LIKE :search OR d.file_name LIKE :search')
                ->setParameter('search', '%'.addcslashes($search, '%_\\').'%');
        }
        if ($state) {
            $qb->andWhere($qb->expr()->like('st.name', ':state'))
                ->setParameter('state', '%'.$state.'%');
        }

        return array_map(static fn (array $row): array => [
            'title' => (string) $row['title'],
            'state' => $row['state'],
            'confirmedSum' => (int) $row['confirmedSum'],
            'unconfirmedSum' => (int) $row['unconfirmedSum'],
            'threshold' => (int) $row['threshold'],
        ], $qb->getQuery()->getArrayResult());
    }
}

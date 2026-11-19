<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Repository;

use App\Dto\DocumentOverviewRow;
use App\Entity\Document;
use App\Entity\DocumentType;
use App\Entity\State;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Document>
 */
class DocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Document::class);
    }

    /**
     * @return array<Document>
     */
    public function findByStateId(string $name): array
    {
        $qb = $this->createQueryBuilder('d');
        $qb->select('d');
        $qb->join(State::class, 's', 'ON', 'd.state = s.id');
        $qb->where('s.name = :name')
            ->andWhere('d.archived = :archived')
            ->setParameter('name', $name)
            ->setParameter('archived', false)
            ->orderBy('d.title', 'ASC');

        return $qb->getQuery()->getResult();
    }

    public function findActive(): array
    {
        $qb = $this->createQueryBuilder('d');
        $qb->where('d.archived = :archived')
            ->orderBy('d.title', 'ASC');
        $qb->setParameter('archived', false);

        return $qb->getQuery()->getResult();
    }

    public function findByTitle(string $title, ?string $state): array
    {
        $qb = $this->createQueryBuilder('d');
        $qb->select('d');
        $qb->where($qb->expr()->like('d.title', ':title'))
            ->orWhere($qb->expr()->like('s.name', ':title'))
            ->orWhere($qb->expr()->like('dt.name', ':title'))
            ->andWhere('d.archived = :archived')
            ->join(State::class, 's', 'ON', 'd.state = s.id')
            ->join(DocumentType::class, 'dt', 'ON', 'd.type = dt.id')
            ->orderBy('s.id', 'ASC');
        if ($state) {
            $qb->andWhere('s.name = :state');
            $qb->setParameter('state', $state);
        }
        $qb->setParameter('title', '%'.$title.'%');
        $qb->setParameter('archived', false);

        return $qb->getQuery()->getResult();
    }

    public function delete(Document $document): void
    {
        $this->getEntityManager()->remove($document);
        $this->getEntityManager()->flush();
    }

    public function save(Document $document): void
    {
        $this->getEntityManager()->persist($document);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<DocumentOverviewRow>
     */
    public function findOverview(?string $search = null, ?string $state = null): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('d.title AS title', 'st.name AS stateName', 'ty.name AS typeName', 'ty.signatureThreshold AS threshold')
            ->addSelect('COALESCE(SUM(CASE WHEN s.confirmed = true THEN s.amount ELSE 0 END), 0) AS confirmedSum')
            ->addSelect('COALESCE(SUM(CASE WHEN s.confirmed = false THEN s.amount ELSE 0 END), 0) AS unconfirmedSum')
            ->innerJoin('d.state', 'st')
            ->innerJoin('d.type', 'ty')
            ->leftJoin('d.signatureCounts', 's')
            ->groupBy('d.id')
            ->addGroupBy('d.title')
            ->addGroupBy('st.name')
            ->addGroupBy('ty.name')
            ->addGroupBy('ty.signatureThreshold')
            ->orderBy('d.title', 'ASC');

        if (null !== $search && '' !== $search) {
            $qb->andWhere('d.title LIKE :search OR ty.name LIKE :search')
                ->setParameter('search', '%'.addcslashes($search, '%_\\').'%');
        }
        if (null !== $state && '' !== $state) {
            $qb->andWhere('st.name = :state')
                ->setParameter('state', $state);
        }

        return array_map(
            static fn (array $row): DocumentOverviewRow => new DocumentOverviewRow(
                title: (string) $row['title'],
                stateName: (string) $row['stateName'],
                typeName: (string) $row['typeName'],
                threshold: null !== $row['threshold'] ? (int) $row['threshold'] : 0,
                confirmed: (int) $row['confirmedSum'],
                unconfirmed: (int) $row['unconfirmedSum'],
            ),
            $qb->getQuery()->getArrayResult(),
        );
    }
}

<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Repository;

use App\Entity\Document;
use App\Entity\SignatureCount;
use App\Entity\State;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<State>
 */
class StateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, State::class);
    }

    /**
     * @return State[]
     */
    public function findAllStatesWithActiveDocuments(): array
    {
        $qb = $this->createQueryBuilder('s');
        $qb->select('s')->distinct();
        $qb->join(Document::class, 'd', 'ON', 's.id = d.state')
            ->where('d.archived = :archived')
            ->setParameter('archived', false)
            ->orderBy('s.name', 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * @return State[]
     */
    public function findAllStatesWithSignatureCounts(): array
    {
        $qb = $this->createQueryBuilder('s');
        $qb->select('s')->distinct();
        $qb->join(Document::class, 'd', 'ON', 's.id = d.state')
            ->leftJoin(SignatureCount::class, 'sc', 'ON', 'd.id = sc.document')
            ->where('d.archived = :archived')
            ->setParameter('archived', false)
            ->orderBy('s.name', 'ASC');

        return $qb->getQuery()->getResult();
    }

    public function save(State $state, bool $flush = false): void
    {
        $this->getEntityManager()->persist($state);
        if ($flush) {
            $this->flush();
        }
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }
}

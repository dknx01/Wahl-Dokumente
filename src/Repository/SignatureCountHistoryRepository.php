<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Repository;

use App\Entity\SignatureCountHistory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<SignatureCountHistory>
 */
class SignatureCountHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SignatureCountHistory::class);
    }

    /**
     * @return list<SignatureCountHistory> neueste Änderung zuerst
     */
    public function findForSignatureCount(Uuid $signatureCountId): array
    {
        return $this->createQueryBuilder('h')
            ->where('h.signatureCountId = :id')
            ->setParameter('id', $signatureCountId, 'uuid')
            ->orderBy('h.changedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}

<?php

namespace App\Repository;

use App\Entity\Document;
use App\Entity\DocumentType;
use App\Entity\State;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Collection;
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

    //    /**
    //     * @return Document[] Returns an array of Document objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('d.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Document
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * @param int $id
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

    /**
     * @param string $title
     * @param string|null $state
     * @return array
     */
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
        $qb->setParameter('title', '%' . $title . '%');
        $qb->setParameter('archived', false);
        return $qb->getQuery()->getResult();
    }
}

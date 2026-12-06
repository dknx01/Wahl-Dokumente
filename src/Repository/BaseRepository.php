<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @template T object
 *
 * @extends ServiceEntityRepository<T>
 */
abstract class BaseRepository extends ServiceEntityRepository
{
    /**
     * @param object<T> $object
     */
    public function save(object $object): void
    {
        if ($object::class !== $this->getEntityName()) {
            throw new \InvalidArgumentException(\sprintf('Instances of "%s" are not supported, only %s.', $object::class, $this->getEntityName()));
        }
        $this->getEntityManager()->persist($object);
        $this->getEntityManager()->flush();
    }
}

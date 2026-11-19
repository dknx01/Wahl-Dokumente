<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\EventListener;

use App\Entity\Document;
use App\Entity\SignatureCount;
use App\Entity\SignatureCountHistory;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Uid\Uuid;

#[AsDoctrineListener(event: Events::onFlush)]
class SignatureCountAuditListener
{
    public function __construct(private readonly TokenStorageInterface $tokenStorage)
    {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();
        $historyMeta = $em->getClassMetadata(SignatureCountHistory::class);

        $user = $this->tokenStorage->getToken()?->getUser();
        $changedBy = $user instanceof User ? $user : null;
        $identifier = $user instanceof User ? $user->getUserIdentifier() : 'system';

        foreach ($uow->getScheduledEntityUpdates() as $entity) {
            if (!$entity instanceof SignatureCount) {
                continue;
            }

            $changeSet = $uow->getEntityChangeSet($entity);

            $changes = [];
            foreach ($changeSet as $field => [$old, $new]) {
                $oldNormalized = $this->normalize($old);
                $newNormalized = $this->normalize($new);
                if ($oldNormalized !== $newNormalized) {
                    $changes[$field] = ['old' => $oldNormalized, 'new' => $newNormalized];
                }
            }

            if ([] === $changes) {
                continue;
            }

            $history = new SignatureCountHistory(
                $entity->getId(),
                SignatureCountHistory::ACTION_UPDATE,
                $this->snapshotBeforeChange($entity, $changeSet),
                $changes,
                $changedBy,
                $identifier,
                $entity,
            );

            $em->persist($history);
            $uow->computeChangeSet($historyMeta, $history);
        }

        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            if (!$entity instanceof SignatureCount) {
                continue;
            }

            $history = new SignatureCountHistory(
                $entity->getId(),
                SignatureCountHistory::ACTION_DELETE,
                $this->snapshotBeforeChange($entity, []),
                [],
                $changedBy,
                $identifier,
            );

            $em->persist($history);
            $uow->computeChangeSet($historyMeta, $history);
        }
    }

    /**
     * @param array<string, array{0: mixed, 1: mixed}> $changeSet
     *
     * @return array<string, mixed>
     */
    private function snapshotBeforeChange(SignatureCount $entity, array $changeSet): array
    {
        $current = [
            'document' => $entity->getDocument(),
            'amount' => $entity->getAmount(),
            'recordedAt' => $entity->getRecordedAt(),
            'recordedBy' => $entity->getRecordedBy(),
            'comment' => $entity->getComment(),
            'confirmed' => $entity->isConfirmed(),
        ];

        $snapshot = [];
        foreach ($current as $field => $value) {
            $snapshot[$field] = $this->normalize(
                \array_key_exists($field, $changeSet) ? $changeSet[$field][0] : $value
            );
        }

        return $snapshot;
    }

    private function normalize(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DATE_ATOM);
        }

        if ($value instanceof Document || $value instanceof User) {
            $id = $value->getId();

            return $id instanceof Uuid ? $id->toRfc4122() : $id;
        }

        return $value;
    }
}

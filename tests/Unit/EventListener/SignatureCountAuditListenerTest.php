<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\EventListener;

use App\Entity\Document;
use App\Entity\SignatureCount;
use App\Entity\SignatureCountHistory;
use App\Entity\User;
use App\EventListener\SignatureCountAuditListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\UnitOfWork;
use Faker\Factory;
use Faker\Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Uid\Uuid;

#[CoversClass(SignatureCountAuditListener::class)]
class SignatureCountAuditListenerTest extends TestCase
{
    private Generator $faker;

    private Stub&TokenStorageInterface $tokenStorage;
    private Stub&EntityManagerInterface $entityManager;
    private Stub&UnitOfWork $unitOfWork;
    /** @var ClassMetadata<SignatureCountHistory> */
    private ClassMetadata $historyMetadata;

    private ?TokenInterface $token = null;

    /** @var list<object> */
    private array $updates = [];

    /** @var list<object> */
    private array $deletions = [];

    /** @var array<int, array<string, array{0: mixed, 1: mixed}>> change sets, keyed by spl_object_id() */
    private array $changeSets = [];

    /** @var \ArrayObject<int, SignatureCountHistory> history entries that were persisted */
    private \ArrayObject $persisted;

    /** @var \ArrayObject<int, array{0: mixed, 1: mixed}> arguments of computeChangeSet() */
    private \ArrayObject $computed;

    protected function setUp(): void
    {
        $this->faker = Factory::create();
        $this->persisted = new \ArrayObject();
        $this->computed = new \ArrayObject();
        $persisted = $this->persisted;
        $computed = $this->computed;

        $this->tokenStorage = $this->createStub(TokenStorageInterface::class);
        $this->tokenStorage->method('getToken')->willReturnCallback(fn (): ?TokenInterface => $this->token);

        $this->historyMetadata = new ClassMetadata(SignatureCountHistory::class);

        $this->unitOfWork = $this->createStub(UnitOfWork::class);
        $this->unitOfWork->method('getScheduledEntityUpdates')->willReturnCallback(fn (): array => $this->updates);
        $this->unitOfWork->method('getScheduledEntityDeletions')->willReturnCallback(fn (): array => $this->deletions);
        $this->unitOfWork->method('getEntityChangeSet')->willReturnCallback(
            fn (object $entity): array => $this->changeSets[spl_object_id($entity)] ?? [],
        );
        // record what the listener hands to Doctrine
        $this->unitOfWork->method('computeChangeSet')->willReturnCallback(
            static function (ClassMetadata $metadata, object $entity) use ($computed): void {
                $computed[] = [$metadata, $entity];
            },
        );

        $this->entityManager = $this->createStub(EntityManagerInterface::class);
        $this->entityManager->method('getUnitOfWork')->willReturn($this->unitOfWork);
        $this->entityManager->method('getClassMetadata')->willReturn($this->historyMetadata);
        $this->entityManager->method('persist')->willReturnCallback(
            static function (object $entity) use ($persisted): void {
                if ($entity instanceof SignatureCountHistory) {
                    $persisted[] = $entity;
                }
            },
        );
    }

    /**
     * Runs the listener for the given scheduled entities.
     *
     * @param list<object>                                         $updates
     * @param list<object>                                         $deletions
     * @param array<int, array<string, array{0: mixed, 1: mixed}>> $changeSets change sets, keyed by the index in $updates
     */
    private function flush(array $updates = [], array $deletions = [], array $changeSets = []): void
    {
        $this->updates = $updates;
        $this->deletions = $deletions;
        foreach ($updates as $index => $entity) {
            $this->changeSets[spl_object_id($entity)] = $changeSets[$index] ?? [];
        }

        $listener = new SignatureCountAuditListener($this->tokenStorage);
        $listener->onFlush(new OnFlushEventArgs($this->entityManager));
    }

    private function loginAs(?object $user): void
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);
        $this->token = $token;
    }

    private function assignId(object $entity): void
    {
        $property = new \ReflectionProperty($entity, 'id');
        $type = $property->getType();

        $names = match (true) {
            $type instanceof \ReflectionNamedType => [$type->getName()],
            $type instanceof \ReflectionUnionType => array_map(
                static fn (\ReflectionNamedType $t): string => $t->getName(),
                array_filter($type->getTypes(), static fn ($t): bool => $t instanceof \ReflectionNamedType),
            ),
            default => [],
        };

        $property->setValue(
            $entity,
            \in_array(Uuid::class, $names, true) ? Uuid::v7() : $this->faker->unique()->numberBetween(1, 1_000_000),
        );
    }

    private function normalizedId(object $entity): int|string|null
    {
        $id = $entity->getId();

        return $id instanceof Uuid ? $id->toRfc4122() : $id;
    }

    private function createDocument(): Document
    {
        $document = new Document()->setTitle($this->faker->sentence(3));
        $this->assignId($document);

        return $document;
    }

    private function createUser(): User
    {
        $user = new User()->setEmail($this->faker->unique()->safeEmail());
        $this->assignId($user);

        return $user;
    }

    private function createEntry(): SignatureCount
    {
        $entry = new SignatureCount()
            ->setDocument($this->createDocument())
            ->setRecordedBy($this->createUser())
            ->setAmount($this->faker->numberBetween(1, 500))
            ->setComment($this->faker->sentence())
            ->setConfirmed($this->faker->boolean());
        $this->assignId($entry);

        return $entry;
    }

    private function onlyHistory(): SignatureCountHistory
    {
        $this->assertCount(1, $this->persisted, 'exactly one history entry expected');

        return $this->persisted[0];
    }

    public function testNothingScheduledWritesNoHistory(): void
    {
        $this->flush();

        $this->assertCount(0, $this->persisted);
        $this->assertCount(0, $this->computed);
    }

    public function testOtherEntitiesAreIgnored(): void
    {
        $this->flush(updates: [$this->createDocument()], deletions: [$this->createUser()]);

        $this->assertCount(0, $this->persisted);
        $this->assertCount(0, $this->computed);
    }

    public function testUpdateWritesAHistoryEntry(): void
    {
        $entry = $this->createEntry();

        $this->flush([$entry], changeSets: [0 => ['amount' => [10, 25]]]);

        $history = $this->onlyHistory();
        $this->assertSame(SignatureCountHistory::ACTION_UPDATE, $history->getAction());
        $this->assertTrue($entry->getId()->equals($history->getSignatureCountId()));
        $this->assertSame($entry, $history->getSignatureCount(), 'the history is linked to the entry');
        $this->assertSame(['amount' => ['old' => 10, 'new' => 25]], $history->getChanges());
        $this->assertEqualsWithDelta(time(), $history->getChangedAt()->getTimestamp(), 5);
    }

    public function testHistoryIsRegisteredWithTheMetadataOfTheHistoryEntity(): void
    {
        $this->flush([$this->createEntry()], changeSets: [0 => ['amount' => [1, 2]]]);

        $this->assertCount(1, $this->computed);
        $this->assertSame($this->historyMetadata, $this->computed[0][0]);
        $this->assertSame($this->persisted[0], $this->computed[0][1]);
    }

    #[DataProvider('scalarChangeProvider')]
    public function testScalarChangesAreRecordedAsTheyAre(string $field, mixed $old, mixed $new): void
    {
        $this->flush([$this->createEntry()], changeSets: [0 => [$field => [$old, $new]]]);

        $this->assertSame([$field => ['old' => $old, 'new' => $new]], $this->onlyHistory()->getChanges());
    }

    public static function scalarChangeProvider(): \Generator
    {
        yield 'amount' => ['amount', 10, 25];
        yield 'amount to zero' => ['amount', 10, 0];
        yield 'comment set' => ['comment', null, 'a new comment'];
        yield 'comment cleared' => ['comment', 'old comment', null];
        yield 'comment changed' => ['comment', 'before', 'after'];
        yield 'confirmed' => ['confirmed', false, true];
        yield 'unconfirmed' => ['confirmed', true, false];
    }

    public function testDatesAreRecordedInAtomFormat(): void
    {
        $old = new \DateTimeImmutable('2026-01-02 03:04:05', new \DateTimeZone('UTC'));
        $new = new \DateTimeImmutable('2026-02-03 04:05:06', new \DateTimeZone('Europe/Berlin'));

        $this->flush([$this->createEntry()], changeSets: [0 => ['recordedAt' => [$old, $new]]]);

        $this->assertSame(
            ['recordedAt' => ['old' => '2026-01-02T03:04:05+00:00', 'new' => '2026-02-03T04:05:06+01:00']],
            $this->onlyHistory()->getChanges(),
        );
    }

    public function testRelatedEntitiesAreRecordedByTheirId(): void
    {
        $oldDocument = $this->createDocument();
        $newDocument = $this->createDocument();
        $oldUser = $this->createUser();
        $newUser = $this->createUser();

        $this->flush([$this->createEntry()], changeSets: [0 => [
            'document' => [$oldDocument, $newDocument],
            'recordedBy' => [$oldUser, $newUser],
        ]]);

        $changes = $this->onlyHistory()->getChanges();
        $this->assertSame($oldDocument->getId()->toRfc4122(), $changes['document']['old']);
        $this->assertSame($newDocument->getId()->toRfc4122(), $changes['document']['new']);
        $this->assertSame($this->normalizedId($oldUser), $changes['recordedBy']['old']);
        $this->assertSame($this->normalizedId($newUser), $changes['recordedBy']['new']);
    }

    public function testChangeSetWithoutRealChangeWritesNothing(): void
    {
        $document = $this->createDocument();
        $moment = $this->faker->dateTimeBetween('-1 year', '-1 month');

        $this->flush([$this->createEntry()], changeSets: [0 => [
            'amount' => [10, 10],
            'comment' => ['same', 'same'],
            'confirmed' => [true, true],
            'document' => [$document, $document],
            // two different instances of the same moment
            'recordedAt' => [\DateTimeImmutable::createFromMutable($moment), \DateTimeImmutable::createFromMutable($moment)],
        ]]);

        $this->assertCount(0, $this->persisted);
        $this->assertCount(0, $this->computed);
    }

    public function testOnlyRealChangesAreListed(): void
    {
        $this->flush([$this->createEntry()], changeSets: [0 => [
            'amount' => [10, 20],
            'comment' => ['same', 'same'],
            'confirmed' => [false, false],
        ]]);

        $this->assertSame(['amount'], array_keys($this->onlyHistory()->getChanges()));
    }

    public function testEmptyChangeSetWritesNothing(): void
    {
        $this->flush([$this->createEntry()], changeSets: [0 => []]);

        $this->assertCount(0, $this->persisted);
    }

    public function testSnapshotHoldsTheOldValueForChangedFieldsAndTheCurrentOnesForTheRest(): void
    {
        $entry = $this->createEntry();   // already holds the NEW state
        $oldAmount = $entry->getAmount() + $this->faker->numberBetween(1, 100);

        $this->flush([$entry], changeSets: [0 => ['amount' => [$oldAmount, $entry->getAmount()]]]);

        $snapshot = $this->onlyHistory()->getOldValues();
        $this->assertSame($oldAmount, $snapshot['amount'], 'changed field: value before the change');
        $this->assertSame($entry->getComment(), $snapshot['comment'], 'unchanged field: current value');
        $this->assertSame($entry->isConfirmed(), $snapshot['confirmed']);
        $this->assertSame($entry->getRecordedAt()->format(\DATE_ATOM), $snapshot['recordedAt']);
        $this->assertSame($entry->getDocument()->getId()->toRfc4122(), $snapshot['document']);
        $this->assertSame($this->normalizedId($entry->getRecordedBy()), $snapshot['recordedBy']);
    }

    public function testSnapshotContainsAllTrackedFields(): void
    {
        $this->flush([$this->createEntry()], changeSets: [0 => ['amount' => [1, 2]]]);

        $keys = array_keys($this->onlyHistory()->getOldValues());
        sort($keys);

        $this->assertSame(['amount', 'comment', 'confirmed', 'document', 'recordedAt', 'recordedBy'], $keys);
    }

    public function testEveryEntryGetsItsOwnHistoryEntry(): void
    {
        $first = $this->createEntry();
        $second = $this->createEntry();

        $this->flush([$first, $second], changeSets: [
            0 => ['amount' => [1, 2]],
            1 => ['comment' => [null, 'note']],
        ]);

        $this->assertCount(2, $this->persisted);
        $this->assertCount(2, $this->computed);
        $this->assertSame($first, $this->persisted[0]->getSignatureCount());
        $this->assertSame($second, $this->persisted[1]->getSignatureCount());
        $this->assertSame(['amount'], array_keys($this->persisted[0]->getChanges()));
        $this->assertSame(['comment'], array_keys($this->persisted[1]->getChanges()));
    }

    public function testEntriesWithoutRealChangeAreSkippedWhileOthersAreKept(): void
    {
        $unchanged = $this->createEntry();
        $changed = $this->createEntry();

        $this->flush([$unchanged, $changed], changeSets: [
            0 => ['amount' => [5, 5]],
            1 => ['amount' => [5, 6]],
        ]);

        $this->assertSame($changed, $this->onlyHistory()->getSignatureCount());
    }

    public function testLoggedInUserIsRecorded(): void
    {
        $user = $this->createUser();
        $this->loginAs($user);

        $this->flush([$this->createEntry()], changeSets: [0 => ['amount' => [1, 2]]]);

        $history = $this->onlyHistory();
        $this->assertSame($user, $history->getChangedBy());
        $this->assertSame($user->getUserIdentifier(), $history->getChangedByIdentifier());
    }

    public function testChangeWithoutTokenIsAttributedToSystem(): void
    {
        $this->flush([$this->createEntry()], changeSets: [0 => ['amount' => [1, 2]]]);

        $history = $this->onlyHistory();
        $this->assertNull($history->getChangedBy());
        $this->assertSame('system', $history->getChangedByIdentifier());
    }

    public function testTokenWithoutUserIsAttributedToSystem(): void
    {
        $this->loginAs(null);

        $this->flush([$this->createEntry()], changeSets: [0 => ['amount' => [1, 2]]]);

        $this->assertSame('system', $this->onlyHistory()->getChangedByIdentifier());
    }

    public function testForeignUserTypeIsAttributedToSystem(): void
    {
        $this->loginAs(new InMemoryUser($this->faker->userName(), 'secret'));

        $this->flush([$this->createEntry()], changeSets: [0 => ['amount' => [1, 2]]]);

        $history = $this->onlyHistory();
        $this->assertNull($history->getChangedBy());
        $this->assertSame('system', $history->getChangedByIdentifier());
    }

    public function testDeletionWritesAHistoryWithTheLastState(): void
    {
        $entry = $this->createEntry();

        $this->flush(deletions: [$entry]);

        $history = $this->onlyHistory();
        $this->assertSame(SignatureCountHistory::ACTION_DELETE, $history->getAction());
        $this->assertTrue($entry->getId()->equals($history->getSignatureCountId()));
        $this->assertSame([], $history->getChanges());
        $this->assertNull($history->getSignatureCount(), 'a deleted entry cannot stay linked');
        $this->assertSame($entry->getAmount(), $history->getOldValues()['amount']);
        $this->assertSame($entry->getComment(), $history->getOldValues()['comment']);
        $this->assertSame($entry->isConfirmed(), $history->getOldValues()['confirmed']);
        $this->assertSame($entry->getDocument()->getId()->toRfc4122(), $history->getOldValues()['document']);
    }

    public function testDeletionRecordsTheUser(): void
    {
        $user = $this->createUser();
        $this->loginAs($user);

        $this->flush(deletions: [$this->createEntry()]);

        $history = $this->onlyHistory();
        $this->assertSame($user, $history->getChangedBy());
        $this->assertSame($user->getUserIdentifier(), $history->getChangedByIdentifier());
    }

    public function testDeletionWithoutTokenIsAttributedToSystem(): void
    {
        $this->flush(deletions: [$this->createEntry()]);

        $this->assertSame('system', $this->onlyHistory()->getChangedByIdentifier());
    }

    public function testUpdateAndDeletionInTheSameFlush(): void
    {
        $updated = $this->createEntry();
        $deleted = $this->createEntry();

        $this->flush([$updated], [$deleted], [0 => ['amount' => [1, 2]]]);

        $this->assertCount(2, $this->persisted);
        $this->assertCount(2, $this->computed);

        $actions = array_map(static fn (SignatureCountHistory $h): string => $h->getAction(), $this->persisted->getArrayCopy());
        $this->assertSame([SignatureCountHistory::ACTION_UPDATE, SignatureCountHistory::ACTION_DELETE], $actions);
    }
}

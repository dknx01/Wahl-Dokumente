<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Builder;

use App\Entity\Document;
use App\Entity\DocumentType;
use App\Entity\SignatureCount;
use App\Entity\State;
use App\Tests\Faker\CustomFaker;
use Faker\Generator;
use Symfony\Component\Uid\Uuid;

final class DocumentBuilder
{
    /** Properties for which a Faker method can be configured. */
    private const array FAKER_PROPERTIES = ['id', 'title', 'fileName', 'description', 'archived'];

    /** @var Generator&CustomFaker */
    private Generator $faker;

    /** @var array<string, mixed> injected values (null is a valid value) */
    private array $values = [];

    /** @var array<string, array{0: string|\Closure, 1: list<mixed>}> */
    private array $fakers = [];

    /** @var list<SignatureCount> */
    private array $signatureCounts = [];

    /**
     * @param Generator&CustomFaker $faker
     */
    public function __construct(Generator $faker)
    {
        $this->faker = $faker;
    }

    /** null leaves the id unset (it is generated when the entity is persisted). */
    public function withId(?Uuid $id): self
    {
        return $this->with('id', $id);
    }

    public function withTitle(string $title): self
    {
        return $this->with('title', $title);
    }

    public function withFileName(string $fileName): self
    {
        return $this->with('fileName', $fileName);
    }

    public function withDescription(?string $description): self
    {
        return $this->with('description', $description);
    }

    public function withArchived(bool $archived): self
    {
        return $this->with('archived', $archived);
    }

    public function withState(State $state): self
    {
        return $this->with('state', $state);
    }

    public function withType(DocumentType $type): self
    {
        return $this->with('type', $type);
    }

    /**
     * Adds signature counts. The owning side (SignatureCount::document) is set on build().
     */
    public function withSignatureCounts(SignatureCount ...$signatureCounts): self
    {
        return clone($this, [
            'signatureCounts' => [...$this->signatureCounts, ...$signatureCounts],
        ]);
    }

    /**
     * Lets Faker create the value of a property.
     *
     * withFaker('title', 'sentence', 5)
     * withFaker('description', fn (Generator $faker) => $faker->optional(0.5)->paragraph())
     *
     * @param string|\Closure(Generator): mixed $method Faker method name or a closure that receives the generator
     */
    public function withFaker(string $property, string|\Closure $method, mixed ...$arguments): self
    {
        if (!\in_array($property, self::FAKER_PROPERTIES, true)) {
            throw new \InvalidArgumentException(\sprintf('No Faker method possible for "%s". Allowed: %s.', $property, implode(', ', self::FAKER_PROPERTIES)));
        }

        $clone = clone $this;
        $clone->fakers[$property] = [$method, array_values($arguments)];
        unset($clone->values[$property]);

        return $clone;
    }

    public function build(): Document
    {
        $document = new Document();

        $id = $this->resolve('id', fn (): string => $this->faker->uuid());
        if (null !== $id) {
            new \ReflectionProperty(Document::class, 'id')
                ->setValue($document, $id instanceof Uuid ? $id : Uuid::fromString((string) $id));
        }

        $description = $this->resolve('description', fn (): string => $this->faker->paragraph());

        $document
            ->setTitle((string) $this->resolve('title', fn (): string => $this->faker->sentence(3)))
            ->setFileName((string) $this->resolve('fileName', fn (): string => $this->faker->slug(3)))
            ->setDescription(null === $description ? null : (string) $description)
            ->setArchived((bool) $this->resolve('archived', static fn (): bool => false))
            ->setState($this->resolve('state', fn (): State => $this->createState()))
            ->setType($this->resolve('type', fn (): DocumentType => $this->createType()));

        foreach ($this->signatureCounts as $signatureCount) {
            $signatureCount->setDocument($document);
            $document->getSignatureCounts()->add($signatureCount);
        }

        return $document;
    }

    /**
     * @return list<Document>
     */
    public function many(int $count): array
    {
        if ($count < 1) {
            throw new \InvalidArgumentException('The count must be at least 1.');
        }

        $documents = [];
        for ($i = 0; $i < $count; ++$i) {
            $documents[] = $this->build();
        }

        return $documents;
    }

    private function with(string $property, mixed $value): self
    {
        $clone = clone $this;
        $clone->values[$property] = $value;
        unset($clone->fakers[$property]);   // an injected value wins over a configured Faker method

        return $clone;
    }

    /**
     * @param callable(): mixed $default
     */
    private function resolve(string $property, callable $default): mixed
    {
        if (\array_key_exists($property, $this->values)) {
            return $this->values[$property];
        }

        if (isset($this->fakers[$property])) {
            [$method, $arguments] = $this->fakers[$property];

            return $method instanceof \Closure
                ? $method($this->faker)
                : $this->faker->{$method}(...$arguments);
        }

        return $default();
    }

    private function createState(): State
    {
        return new State()->setName($this->faker->state());
    }

    private function createType(): DocumentType
    {
        $type = new DocumentType();
        $type->setName($this->faker->word());
        $type->setSignatureThreshold($this->faker->numberBetween(100, 5000));

        return $type;
    }
}

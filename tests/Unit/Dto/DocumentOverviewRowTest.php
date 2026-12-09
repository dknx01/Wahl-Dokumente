<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Dto;

use App\Dto\DocumentOverviewRow;
use App\Tests\FakerTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DocumentOverviewRowTest extends TestCase
{
    use FakerTrait;

    protected function setUp(): void
    {
        $this->loadFaker();
    }

    public function testExposesAllConstructorValues(): void
    {
        $title = $this->faker->sentence(3);
        $stateName = $this->faker->city();
        $typeName = $this->faker->word();
        $threshold = $this->faker->numberBetween(1, 5000);
        $confirmed = $this->faker->numberBetween(0, 5000);
        $unconfirmed = $this->faker->numberBetween(0, 5000);

        $row = new DocumentOverviewRow($title, $stateName, $typeName, $threshold, $confirmed, $unconfirmed);

        $this->assertSame($title, $row->title);
        $this->assertSame($stateName, $row->stateName);
        $this->assertSame($typeName, $row->typeName);
        $this->assertSame($threshold, $row->threshold);
        $this->assertSame($confirmed, $row->confirmed);
        $this->assertSame($unconfirmed, $row->unconfirmed);
    }

    public function testThresholdCanBeNull(): void
    {
        $row = new DocumentOverviewRow('Title', 'State', 'Type', null, 10, 5);

        $this->assertNull($row->threshold);
    }

    #[DataProvider('reachedProvider')]
    public function testIsReached(?int $threshold, int $confirmed, int $unconfirmed, bool $expected): void
    {
        $row = new DocumentOverviewRow('Title', 'State', 'Type', $threshold, $confirmed, $unconfirmed);

        $this->assertSame($expected, $row->isReached());
    }

    public static function reachedProvider(): \Generator
    {
        yield 'no threshold (null)' => [null, 500, 0, false];
        yield 'threshold zero' => [0, 500, 0, false];
        yield 'negative threshold' => [-10, 500, 0, false];
        yield 'confirmed exactly at the threshold' => [100, 100, 0, true];
        yield 'confirmed above the threshold' => [100, 101, 0, true];
        yield 'confirmed one below the threshold' => [100, 99, 0, false];
        yield 'nothing confirmed' => [100, 0, 0, false];
        yield 'unconfirmed do not count' => [100, 90, 50, false];
        yield 'only unconfirmed' => [100, 0, 1000, false];
        yield 'smallest possible threshold' => [1, 1, 0, true];
    }

    public function testIsReachedForRandomValues(): void
    {
        for ($i = 0; $i < 25; ++$i) {
            $threshold = $this->faker->numberBetween(1, 100_000);
            $message = \sprintf('threshold=%d', $threshold);

            $atThreshold = new DocumentOverviewRow('T', 'S', 'D', $threshold, $threshold, 0);
            $below = new DocumentOverviewRow('T', 'S', 'D', $threshold, $threshold - 1, $this->faker->numberBetween(0, 1_000_000));
            $above = new DocumentOverviewRow('T', 'S', 'D', $threshold, $threshold + $this->faker->numberBetween(1, 1000), 0);

            $this->assertTrue($atThreshold->isReached(), $message);
            $this->assertFalse($below->isReached(), $message.' (unconfirmed must not help)');
            $this->assertTrue($above->isReached(), $message);
        }
    }
}

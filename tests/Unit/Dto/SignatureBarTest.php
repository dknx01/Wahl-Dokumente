<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Dto;

use App\Dto\SignatureBar;
use App\Tests\FakerTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function sprintf;

class SignatureBarTest extends TestCase
{
    use FakerTrait;

    protected function setUp(): void
    {
        $this->loadFaker();
    }

    public function testNearlyReached(): void
    {
        $bar = new SignatureBar(90, 100);
        $this->assertTrue($bar->nearlyReached());
    }

    public function testLevelConstantsMatchTheCssClassNames(): void
    {
        $this->assertSame('red', SignatureBar::LEVEL_RED);
        $this->assertSame('orange', SignatureBar::LEVEL_ORANGE);
        $this->assertSame('yellow', SignatureBar::LEVEL_YELLOW);
        $this->assertSame('green', SignatureBar::LEVEL_GREEN);
        $this->assertSame('light-green', SignatureBar::LEVEL_LIGHT_GREEN);
        $this->assertSame(0.10, SignatureBar::RESERVE);
    }

    public function testKeepsValueAndPositiveThreshold(): void
    {
        $value = $this->faker->numberBetween(0, 5000);
        $threshold = $this->faker->numberBetween(1, 5000);

        $bar = new SignatureBar($value, $threshold);

        $this->assertSame($value, $bar->value);
        $this->assertSame($threshold, $bar->threshold);
    }

    #[DataProvider('invalidThresholdProvider')]
    public function testThresholdIsClampedToOne(int $threshold): void
    {
        $this->assertSame(1, new SignatureBar(5, $threshold)->threshold);
    }

    public static function invalidThresholdProvider(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
        yield 'very negative' => [-100000];
    }

    #[DataProvider('scaleMaxProvider')]
    public function testScaleMaxIsThresholdPlusTenPercent(int $threshold, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, new SignatureBar(0, $threshold)->scaleMax(), 0.0001);
    }

    public static function scaleMaxProvider(): iterable
    {
        yield 'threshold 1000' => [1000, 1100.0];
        yield 'threshold 100' => [100, 110.0];
        yield 'threshold 200' => [200, 220.0];
        yield 'threshold 1' => [1, 1.1];
        yield 'clamped threshold 0' => [0, 1.1];
    }

    #[DataProvider('widthProvider')]
    public function testWidthIsPercentOfTheScale(int $value, int $threshold, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, new SignatureBar($value, $threshold)->width(), 0.001);
    }

    public static function widthProvider(): iterable
    {
        yield 'empty bar' => [0, 1000, 0.0];
        yield 'half of the scale' => [550, 1000, 50.0];
        yield 'threshold sits at 90.9 percent' => [1000, 1000, 100 / 1.1];
        yield 'scale maximum fills the bar' => [1100, 1000, 100.0];
        yield 'above the scale is capped' => [5000, 1000, 100.0];
        yield 'tiny value' => [1, 1000, 100 / 1100];
    }

    public function testWidthStaysBetweenZeroAndHundred(): void
    {
        for ($i = 0; $i < 25; ++$i) {
            $value = $this->faker->numberBetween(0, 1_000_000);
            $threshold = $this->faker->numberBetween(1, 10_000);

            $width = new SignatureBar($value, $threshold)->width();

            $this->assertGreaterThanOrEqual(0.0, $width, sprintf('value=%d threshold=%d', $value, $threshold));
            $this->assertLessThanOrEqual(100.0, $width, sprintf('value=%d threshold=%d', $value, $threshold));
        }
    }

    #[DataProvider('percentProvider')]
    public function testPercentOfThreshold(int $value, int $threshold, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, new SignatureBar($value, $threshold)->percentOfThreshold(), 0.0001);
    }

    public static function percentProvider(): iterable
    {
        yield 'zero' => [0, 1000, 0.0];
        yield 'half' => [500, 1000, 50.0];
        yield 'exactly the threshold' => [1000, 1000, 100.0];
        yield 'above the threshold' => [1500, 1000, 150.0];
        yield 'clamped threshold of 0 counts as 1' => [1, 0, 100.0];
    }

    #[DataProvider('overflowProvider')]
    public function testIsOverflow(int $value, int $threshold, bool $expected): void
    {
        $this->assertSame($expected, new SignatureBar($value, $threshold)->isOverflow());
    }

    public static function overflowProvider(): iterable
    {
        yield 'empty' => [0, 1000, false];
        yield 'at the threshold' => [1000, 1000, false];
        yield 'one below the scale maximum' => [1099, 1000, false];
        yield 'exactly the scale maximum' => [1100, 1000, false];
        yield 'one above the scale maximum' => [1101, 1000, true];
        yield 'small threshold, at maximum' => [110, 100, false];
        yield 'small threshold, above maximum' => [111, 100, true];
    }

    #[DataProvider('levelProvider')]
    public function testLevelBoundaries(int $value, int $threshold, string $expected): void
    {
        $this->assertSame($expected, new SignatureBar($value, $threshold)->level());
    }

    public static function levelProvider(): iterable
    {
        // Schwellwert 1000: orange ab 500, gelb ab 900, hellgrün ab 1000
        yield '1000: zero' => [0, 1000, SignatureBar::LEVEL_RED];
        yield '1000: 499' => [499, 1000, SignatureBar::LEVEL_RED];
        yield '1000: 500 (50 %)' => [500, 1000, SignatureBar::LEVEL_ORANGE];
        yield '1000: 899' => [899, 1000, SignatureBar::LEVEL_ORANGE];
        yield '1000: 900 (90 %)' => [900, 1000, SignatureBar::LEVEL_YELLOW];
        yield '1000: 999' => [999, 1000, SignatureBar::LEVEL_YELLOW];
        yield '1000: 1000 (100 %)' => [1000, 1000, SignatureBar::LEVEL_LIGHT_GREEN];
        yield '1000: 1100 (scale maximum)' => [1100, 1000, SignatureBar::LEVEL_LIGHT_GREEN];
        yield '1000: far above' => [5000, 1000, SignatureBar::LEVEL_LIGHT_GREEN];

        // Schwellwert 10
        yield '10: 4' => [4, 10, SignatureBar::LEVEL_RED];
        yield '10: 5' => [5, 10, SignatureBar::LEVEL_ORANGE];
        yield '10: 8' => [8, 10, SignatureBar::LEVEL_ORANGE];
        yield '10: 9' => [9, 10, SignatureBar::LEVEL_YELLOW];
        yield '10: 10' => [10, 10, SignatureBar::LEVEL_LIGHT_GREEN];

        // ungerade Schwellwerte: 50 % von 7 sind 3,5 und 90 % sind 6,3
        yield '7: 3 is below half' => [3, 7, SignatureBar::LEVEL_RED];
        yield '7: 4 is above half' => [4, 7, SignatureBar::LEVEL_ORANGE];
        yield '7: 6 has no yellow stage yet' => [6, 7, SignatureBar::LEVEL_ORANGE];
        yield '7: 7 reaches the threshold' => [7, 7, SignatureBar::LEVEL_LIGHT_GREEN];

        // Schwellwert wird auf 1 angehoben
        yield 'clamped: 0' => [0, 0, SignatureBar::LEVEL_RED];
        yield 'clamped: 1' => [1, 0, SignatureBar::LEVEL_LIGHT_GREEN];
    }

    public function testLevelUsesOnlyTheFourStages(): void
    {
        $levels = [];
        for ($value = 0; $value <= 1500; ++$value) {
            $levels[] = new SignatureBar($value, 1000)->level();
        }

        $this->assertEqualsCanonicalizing(
            [
                SignatureBar::LEVEL_RED,
                SignatureBar::LEVEL_ORANGE,
                SignatureBar::LEVEL_YELLOW,
                SignatureBar::LEVEL_LIGHT_GREEN,
            ],
            array_values(array_unique($levels)),
            'LEVEL_GREEN is currently never returned by level().',
        );
    }

    public function testLevelNeverDecreasesWithGrowingValue(): void
    {
        $rank = [
            SignatureBar::LEVEL_RED => 0,
            SignatureBar::LEVEL_ORANGE => 1,
            SignatureBar::LEVEL_YELLOW => 2,
            SignatureBar::LEVEL_LIGHT_GREEN => 3,
        ];

        $threshold = $this->faker->numberBetween(1, 2000);
        $previous = 0;

        for ($value = 0; $value <= $threshold * 2; ++$value) {
            $level = new SignatureBar($value, $threshold)->level();

            $this->assertArrayHasKey($level, $rank);
            $this->assertGreaterThanOrEqual(
                $previous,
                $rank[$level],
                sprintf('level fell back at value=%d threshold=%d', $value, $threshold),
            );
            $previous = $rank[$level];
        }
    }

    public function testLevelBoundariesForRandomThresholds(): void
    {
        // ab Schwellwert 10 sind alle vier Stufen verschieden groß
        for ($i = 0; $i < 25; ++$i) {
            $threshold = $this->faker->numberBetween(10, 100_000);

            $orangeFrom = intdiv($threshold + 1, 2);          // kleinster Wert mit 2 * v >= t
            $yellowFrom = intdiv(9 * $threshold + 9, 10);     // kleinster Wert mit 10 * v >= 9 * t

            $message = sprintf('threshold=%d', $threshold);

            $this->assertSame(SignatureBar::LEVEL_RED, new SignatureBar($orangeFrom - 1, $threshold)->level(), $message);
            $this->assertSame(SignatureBar::LEVEL_ORANGE, new SignatureBar($orangeFrom, $threshold)->level(), $message);
            $this->assertSame(SignatureBar::LEVEL_ORANGE, new SignatureBar($yellowFrom - 1, $threshold)->level(), $message);
            $this->assertSame(SignatureBar::LEVEL_YELLOW, new SignatureBar($yellowFrom, $threshold)->level(), $message);
            $this->assertSame(SignatureBar::LEVEL_YELLOW, new SignatureBar($threshold - 1, $threshold)->level(), $message);
            $this->assertSame(SignatureBar::LEVEL_LIGHT_GREEN, new SignatureBar($threshold, $threshold)->level(), $message);
        }
    }
}

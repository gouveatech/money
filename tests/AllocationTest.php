<?php
declare(strict_types=1);

namespace GouveaTech\Money\Tests;

use GouveaTech\Money\Exception\InvalidAllocationException;
use GouveaTech\Money\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AllocationTest extends TestCase
{
    public function testEqualAllocationDistributesRemainderInInputOrder(): void
    {
        $result = Money::of('10.00', 'BRL')->allocateEqual(3);

        self::assertSame(['3.34', '3.33', '3.33'], array_map(static fn (Money $part): string => $part->decimal(), $result->parts()));
        self::assertSame('10.00', $result->total()->decimal());
        self::assertSame(3, $result->count());
    }

    public function testEqualAllocationConservesNegativeTotal(): void
    {
        $result = Money::of('-10.00', 'BRL')->allocateEqual(3);

        self::assertSame(['-3.34', '-3.33', '-3.33'], array_map(static fn (Money $part): string => $part->decimal(), $result->parts()));
        self::assertTrue(array_reduce($result->parts(), static fn (Money $sum, Money $part): Money => $sum->add($part), Money::zero('BRL'))->equals($result->total()));
    }

    public function testWeightedAllocationUsesLargestRemainderAndStableTies(): void
    {
        $result = Money::of('100.00', 'BRL')->allocateWeighted([1, 2, 3]);
        self::assertSame(['16.67', '33.33', '50.00'], array_map(static fn (Money $part): string => $part->decimal(), $result->parts()));

        $tie = Money::of('0.02', 'USD')->allocateWeighted([1, 1, 1]);
        self::assertSame(['0.01', '0.01', '0.00'], array_map(static fn (Money $part): string => $part->decimal(), $tie->parts()));
    }

    public function testWeightedAllocationConservesNegativeTotalAndAcceptsLargeWeights(): void
    {
        $result = Money::of('-1.00', 'USD')->allocateWeighted(['100000000000000000000000000001', '2']);

        self::assertTrue(array_reduce($result->parts(), static fn (Money $sum, Money $part): Money => $sum->add($part), Money::zero('USD'))->equals($result->total()));
        self::assertSame('-1.00', $result->total()->decimal());
    }

    #[DataProvider('invalidEqualCounts')]
    public function testInvalidEqualParticipantCountIsRejected(int $participants): void
    {
        $this->expectException(InvalidAllocationException::class);
        Money::zero('USD')->allocateEqual($participants);
    }

    public static function invalidEqualCounts(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
        yield 'too many' => [Money::MAX_ALLOCATION_PARTICIPANTS + 1];
    }

    #[DataProvider('invalidWeights')]
    public function testInvalidWeightsAreRejected(array $weights): void
    {
        $this->expectException(InvalidAllocationException::class);
        Money::of('1.00', 'USD')->allocateWeighted($weights);
    }

    public static function invalidWeights(): iterable
    {
        yield 'empty' => [[]];
        yield 'zero weight' => [[1, 0]];
        yield 'negative weight' => [[1, -2]];
        yield 'fraction string' => [['1', '2.5']];
        yield 'float' => [[1, 2.0]];
        yield 'keyed values' => [['first' => 1, 'second' => 2]];
        yield 'too many digits' => [[str_repeat('9', 257)]];
        yield 'too many participants' => [array_fill(0, Money::MAX_ALLOCATION_PARTICIPANTS + 1, 1)];
    }

    public function testSmallestUnitDistributionIsExactForZeroAndSingleParticipant(): void
    {
        self::assertSame(['0.01', '0.00', '0.00'], array_map(
            static fn (Money $part): string => $part->decimal(),
            Money::of('0.01', 'USD')->allocateEqual(3)->parts(),
        ));
        self::assertSame(['-7.00'], array_map(
            static fn (Money $part): string => $part->decimal(),
            Money::of('-7.00', 'USD')->allocateEqual(1)->parts(),
        ));
    }

    public function testDeterministicAllocationConservationPropertyAcrossSignedTotals(): void
    {
        for ($units = -40; $units <= 40; $units++) {
            for ($participants = 1; $participants <= 7; $participants++) {
                $total = Money::fromMinorUnits((string) $units, 'JPY');
                $result = $total->allocateEqual($participants);
                $sum = array_reduce($result->parts(), static fn (Money $carry, Money $part): Money => $carry->add($part), Money::zero('JPY'));
                self::assertTrue($sum->equals($total), "Failed to conserve {$units} units across {$participants} parts.");
                self::assertLessThanOrEqual(1, max(array_map(
                    static fn (Money $part): int => (int) ltrim($part->minorUnits(), '-'),
                    $result->parts(),
                )) - min(array_map(
                    static fn (Money $part): int => (int) ltrim($part->minorUnits(), '-'),
                    $result->parts(),
                )));
            }
        }
    }
}

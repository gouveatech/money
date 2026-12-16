<?php
declare(strict_types=1);

namespace GouveaTech\Money\Tests;

use GouveaTech\Money\Currency;
use GouveaTech\Money\Exception\DivisionByZeroException;
use GouveaTech\Money\Exception\IncompatibleCurrencyException;
use GouveaTech\Money\Exception\InvalidMoneyAmountException;
use GouveaTech\Money\Exception\MoneyLimitException;
use GouveaTech\Money\Exception\InvalidRoundingModeException;
use GouveaTech\Money\Money;
use GouveaTech\Money\RoundingMode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testClassicDecimalAdditionAvoidsBinaryFloatError(): void
    {
        self::assertSame('0.30', Money::of('0.1', 'USD')->add(Money::of('0.2', 'USD'))->decimal());
    }

    public function testValuesCanExceedNativeIntegerAndFloatSafeRanges(): void
    {
        $money = Money::fromMinorUnits('900719925474099312345678901234567890', 'USD');

        self::assertSame('9007199254740993123456789012345678.90', $money->decimal());
        self::assertSame('900719925474099312345678901234567890', $money->minorUnits());
    }

    public function testCurrencyScalesAreRespected(): void
    {
        self::assertSame('123', Money::of('123', 'JPY')->decimal());
        self::assertSame('123.45', Money::of('123.45', 'USD')->decimal());
        self::assertSame('123.456', Money::of('123.456', 'KWD')->decimal());
    }

    public function testFloatIsRejectedExplicitly(): void
    {
        $this->expectException(InvalidMoneyAmountException::class);
        Money::of(0.1, 'USD');
    }

    #[DataProvider('invalidDecimalInputs')]
    public function testAmbiguousOrMalformedInputsAreRejected(string $amount): void
    {
        $this->expectException(InvalidMoneyAmountException::class);
        Money::of($amount, 'USD');
    }

    public static function invalidDecimalInputs(): iterable
    {
        yield 'empty' => [''];
        yield 'space' => [' 1.00'];
        yield 'comma decimal' => ['1,00'];
        yield 'exponent' => ['1e3'];
        yield 'nan' => ['NAN'];
        yield 'infinity' => ['INF'];
        yield 'missing fractional digits' => ['1.'];
        yield 'multiple points' => ['1.2.3'];
    }

    public function testNonZeroExcessScaleNeedsExplicitRounding(): void
    {
        $this->expectException(InvalidMoneyAmountException::class);
        Money::of('2.675', 'USD');
    }

    public function testZeroExcessDigitsAreAcceptedWithoutRounding(): void
    {
        self::assertSame('2.67', Money::of('2.6700', 'USD')->decimal());
    }

    public function testExplicitInputRoundingHandlesPositiveAndNegativeTies(): void
    {
        self::assertSame('2.68', Money::of('2.675', 'USD', RoundingMode::HALF_UP)->decimal());
        self::assertSame('-2.68', Money::of('-2.675', 'USD', RoundingMode::HALF_UP)->decimal());
        self::assertSame('-2.66', Money::of('-2.665', 'USD', RoundingMode::HALF_EVEN)->decimal());
    }

    public function testIntegerMinorUnitsAreCanonicalized(): void
    {
        self::assertSame('0', Money::fromMinorUnits('-0000', 'JPY')->minorUnits());
        self::assertSame('-123', Money::fromMinorUnits('-00123', 'JPY')->minorUnits());
    }

    public function testAdditionSubtractionNegationAndAbsoluteValue(): void
    {
        $a = Money::of('10.25', 'BRL');
        $b = Money::of('-2.10', 'BRL');

        self::assertSame('8.15', $a->add($b)->decimal());
        self::assertSame('12.35', $a->subtract($b)->decimal());
        self::assertSame('-10.25', $a->negate()->decimal());
        self::assertSame('10.25', $a->negate()->absolute()->decimal());
        self::assertSame('10.25', $a->decimal(), 'Operations must leave the input object unchanged.');
    }

    public function testCurrenciesMustMatchForArithmeticAndComparison(): void
    {
        $this->expectException(IncompatibleCurrencyException::class);
        Money::of('1.00', 'USD')->add(Money::of('1.00', 'EUR'));
    }

    public function testCompareEqualityMinimumAndMaximum(): void
    {
        $one = Money::of('1.00', 'USD');
        $two = Money::of('2.00', 'USD');

        self::assertSame(-1, $one->compare($two));
        self::assertSame(1, $two->compare($one));
        self::assertSame(0, $one->compare(Money::from($one)));
        self::assertTrue($one->equals(Money::from($one)));
        self::assertSame('1.00', Money::minimum($one, $two)->decimal());
        self::assertSame('2.00', Money::maximum($one, $two)->decimal());
    }

    public function testSignQueries(): void
    {
        self::assertTrue(Money::zero('USD')->isZero());
        self::assertFalse(Money::zero('USD')->isPositive());
        self::assertTrue(Money::of('0.01', 'USD')->isPositive());
        self::assertTrue(Money::of('-0.01', 'USD')->isNegative());
    }

    public function testMultiplicationByIntegerUsesExactArithmetic(): void
    {
        self::assertSame('0.30', Money::of('0.10', 'USD')->multiplyByInteger(3)->decimal());
        self::assertSame('-0.30', Money::of('0.10', 'USD')->multiplyByInteger(-3)->decimal());
    }

    public function testDecimalMultiplicationRoundsOnlyAtTheEnd(): void
    {
        $oneCent = Money::of('0.01', 'USD');

        self::assertSame('0.02', $oneCent->multiplyByDecimal('2.5')->decimal());
        self::assertSame('0.03', $oneCent->multiplyByDecimal('2.5', RoundingMode::HALF_UP)->decimal());
        self::assertSame('-0.03', $oneCent->negate()->multiplyByDecimal('2.5', RoundingMode::HALF_UP)->decimal());
    }

    public function testExactAndRoundedDivision(): void
    {
        self::assertSame('3.00', Money::of('9.00', 'USD')->divideBy(3, RoundingMode::HALF_UP)->decimal());
        self::assertSame('3.33', Money::of('10.00', 'USD')->divideBy('3', RoundingMode::HALF_UP)->decimal());
        self::assertSame('3.33', Money::of('10.00', 'USD')->divideBy('3.0', RoundingMode::HALF_UP)->decimal());
    }

    #[DataProvider('roundingCases')]
    public function testDivisionRoundingModesForPositiveAndNegativeValues(
        string $amount,
        RoundingMode $mode,
        string $expected,
    ): void {
        self::assertSame($expected, Money::of($amount, 'USD')->divideBy(8, $mode)->decimal());
    }

    public static function roundingCases(): iterable
    {
        yield 'half up positive tie' => ['0.20', RoundingMode::HALF_UP, '0.03'];
        yield 'half up negative tie' => ['-0.20', RoundingMode::HALF_UP, '-0.03'];
        yield 'half down tie' => ['0.20', RoundingMode::HALF_DOWN, '0.02'];
        yield 'half even odd lower' => ['0.20', RoundingMode::HALF_EVEN, '0.02'];
        yield 'half even odd upper' => ['0.28', RoundingMode::HALF_EVEN, '0.04'];
        yield 'up positive' => ['0.01', RoundingMode::UP, '0.01'];
        yield 'up negative' => ['-0.01', RoundingMode::UP, '-0.01'];
        yield 'down positive' => ['0.01', RoundingMode::DOWN, '0.00'];
        yield 'down negative' => ['-0.01', RoundingMode::DOWN, '0.00'];
        yield 'ceiling positive' => ['0.01', RoundingMode::CEILING, '0.01'];
        yield 'ceiling negative' => ['-0.01', RoundingMode::CEILING, '0.00'];
        yield 'floor positive' => ['0.01', RoundingMode::FLOOR, '0.00'];
        yield 'floor negative' => ['-0.01', RoundingMode::FLOOR, '-0.01'];
    }

    public function testDivisionByZeroIsRejected(): void
    {
        $this->expectException(DivisionByZeroException::class);
        Money::of('1.00', 'USD')->divideBy('0.0', RoundingMode::HALF_UP);
    }

    public function testPercentageSyntaxAndFractionalRate(): void
    {
        $subtotal = Money::of('100.00', 'USD');
        self::assertSame('12.50', $subtotal->percentage('12.5')->decimal());
        self::assertSame('0.75', $subtotal->percentage('0.75')->decimal());
        self::assertSame('17.38', $subtotal->percentage('17.375')->decimal());
        self::assertSame('112.50', $subtotal->withPercentage('12.5')->decimal());
    }

    public function testPercentageRoundsNegativeTieWithNamedMode(): void
    {
        self::assertSame('-0.03', Money::of('-0.10', 'USD')->percentage('25', RoundingMode::HALF_UP)->decimal());
    }

    public function testCustomCurrencyUsesItsDeclaredScale(): void
    {
        $currency = Currency::custom('TOK', 4);
        self::assertSame('12.3400', Money::of('12.3400', $currency)->decimal());
    }

    public function testMonetaryDigitLimitIsEnforced(): void
    {
        $this->expectException(MoneyLimitException::class);
        Money::fromMinorUnits(str_repeat('9', 1025), 'JPY');
    }

    public function testOperandScaleLimitIsEnforced(): void
    {
        $this->expectException(MoneyLimitException::class);
        Money::of('1.' . str_repeat('0', 129), 'USD');
    }

    public function testAdditionRefusesToExceedDocumentedMagnitude(): void
    {
        $this->expectException(MoneyLimitException::class);
        Money::fromMinorUnits(str_repeat('9', 1024), 'JPY')->add(Money::fromMinorUnits('1', 'JPY'));
    }

    public function testRoundingModeNamesAreValidated(): void
    {
        self::assertSame(RoundingMode::HALF_EVEN, RoundingMode::fromName('half_even'));
        $this->expectException(InvalidRoundingModeException::class);
        RoundingMode::fromName('BANKERS');
    }

    public function testDeterministicAdditivePropertyAcrossSignedMinorUnits(): void
    {
        for ($value = -50; $value <= 50; $value++) {
            $money = Money::fromMinorUnits((string) $value, 'JPY');
            self::assertTrue($money->add(Money::zero('JPY'))->equals($money));
            self::assertTrue($money->add($money->negate())->isZero());
        }
    }
}

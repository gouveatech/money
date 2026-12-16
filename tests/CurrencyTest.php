<?php
declare(strict_types=1);

namespace GouveaTech\Money\Tests;

use GouveaTech\Money\Currency;
use GouveaTech\Money\Exception\InvalidCurrencyException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CurrencyTest extends TestCase
{
    #[DataProvider('catalogScales')]
    public function testCatalogUsesExpectedMinorUnitScales(string $code, int $scale): void
    {
        self::assertSame($scale, Currency::of($code)->minorUnit());
    }

    public static function catalogScales(): iterable
    {
        yield 'BRL' => ['BRL', 2];
        yield 'USD' => ['USD', 2];
        yield 'EUR' => ['EUR', 2];
        yield 'GBP' => ['GBP', 2];
        yield 'JPY' => ['JPY', 0];
        yield 'KWD' => ['KWD', 3];
    }

    public function testCodeIsNormalizedToUppercase(): void
    {
        self::assertSame('BRL', Currency::of('brl')->code());
    }

    public function testUnknownCodeIsRejected(): void
    {
        $this->expectException(InvalidCurrencyException::class);
        Currency::of('ZZZ');
    }

    public function testCustomCurrencyIsImmutableAndDoesNotMutateCatalog(): void
    {
        $before = Currency::catalog();
        $custom = Currency::custom('tok', 4);

        self::assertSame('TOK', $custom->code());
        self::assertSame(4, $custom->minorUnit());
        self::assertSame($before, Currency::catalog());
    }

    public function testCatalogCurrencyCannotBeRedefined(): void
    {
        $this->expectException(InvalidCurrencyException::class);
        Currency::custom('BRL', 3);
    }

    #[DataProvider('invalidCustomCurrencies')]
    public function testInvalidCustomCurrencyIsRejected(string $code, int $scale): void
    {
        $this->expectException(InvalidCurrencyException::class);
        Currency::custom($code, $scale);
    }

    public static function invalidCustomCurrencies(): iterable
    {
        yield 'short code' => ['AB', 2];
        yield 'long code' => ['TOKN', 2];
        yield 'negative scale' => ['TOK', -1];
        yield 'too large scale' => ['TOK', 19];
    }
}

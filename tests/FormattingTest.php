<?php
declare(strict_types=1);

namespace GouveaTech\Money\Tests;

use GouveaTech\Money\Exception\InvalidOperationException;
use GouveaTech\Money\Money;
use PHPUnit\Framework\TestCase;

final class FormattingTest extends TestCase
{
    public function testBrazilianFormattingUsesExplicitSeparators(): void
    {
        self::assertSame('R$ 1.234,56', Money::of('1234.56', 'BRL')->format('pt_BR'));
        self::assertSame('-R$ 1.234,56', Money::of('-1234.56', 'BRL')->format('pt_BR'));
    }

    public function testUsFormattingUsesExplicitSeparators(): void
    {
        self::assertSame('$1,234.56', Money::of('1234.56', 'USD')->format('en_US'));
        self::assertSame('¥1,234', Money::of('1234', 'JPY')->format('en_US'));
    }

    public function testUnsupportedLocaleIsRejected(): void
    {
        $this->expectException(InvalidOperationException::class);
        Money::of('1.00', 'USD')->format('fr_FR');
    }
}

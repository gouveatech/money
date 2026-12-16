<?php
declare(strict_types=1);

namespace GouveaTech\Money\Tests;

use GouveaTech\Money\Currency;
use GouveaTech\Money\Exception\InvalidMoneyAmountException;
use GouveaTech\Money\Money;
use PHPUnit\Framework\TestCase;

final class SerializationTest extends TestCase
{
    public function testArrayAndJsonRoundTripPreserveLargeValues(): void
    {
        $original = Money::fromMinorUnits('90071992547409931234567890', 'KWD');
        $json = json_encode($original, JSON_THROW_ON_ERROR);
        $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('{"currency":"KWD","minor_unit":3,"amount":"90071992547409931234567.890","minor_units":"90071992547409931234567890"}', $json);
        self::assertTrue(Money::fromArray($decoded)->equals($original));
    }

    public function testCustomCurrencyScaleRoundTrips(): void
    {
        $original = Money::of('1.2345', Currency::custom('TOK', 4));
        self::assertTrue(Money::fromArray($original->toArray())->equals($original));
    }

    public function testInconsistentSerializedFieldsAreRejected(): void
    {
        $this->expectException(InvalidMoneyAmountException::class);
        Money::fromArray(['currency' => 'USD', 'minor_unit' => 2, 'amount' => '1.01', 'minor_units' => '100']);
    }

    public function testNonCanonicalDecimalInSerializedInputIsRejected(): void
    {
        $this->expectException(InvalidMoneyAmountException::class);
        Money::fromArray(['currency' => 'USD', 'minor_unit' => 2, 'amount' => '1.0', 'minor_units' => '100']);
    }
}

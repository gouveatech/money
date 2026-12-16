<?php
declare(strict_types=1);

namespace GouveaTech\Money;

use GouveaTech\Money\Exception\InvalidCurrencyException;

final class Currency
{
    /** @var array<string, int> ISO 4217 minor-unit exponents for the initial catalog. */
    private const CATALOG = [
        'BRL' => 2,
        'USD' => 2,
        'EUR' => 2,
        'GBP' => 2,
        'JPY' => 0,
        'KWD' => 3,
    ];

    private function __construct(
        private readonly string $code,
        private readonly int $minorUnit,
    ) {
    }

    public static function of(string $code): self
    {
        $code = strtoupper($code);
        if (!isset(self::CATALOG[$code])) {
            throw new InvalidCurrencyException('Unknown currency code. Use Currency::custom() for an application-defined code.');
        }

        return new self($code, self::CATALOG[$code]);
    }

    /** Create an application-defined three-letter currency without changing global state. */
    public static function custom(string $code, int $minorUnit): self
    {
        $code = strtoupper($code);
        if (!preg_match('/^[A-Z]{3}$/D', $code) || isset(self::CATALOG[$code])) {
            throw new InvalidCurrencyException('A custom currency needs a non-catalog three-letter code.');
        }
        if ($minorUnit < 0 || $minorUnit > 18) {
            throw new InvalidCurrencyException('A currency scale must be between 0 and 18.');
        }

        return new self($code, $minorUnit);
    }

    /** @return array<string, int> */
    public static function catalog(): array
    {
        return self::CATALOG;
    }

    public function code(): string
    {
        return $this->code;
    }

    public function minorUnit(): int
    {
        return $this->minorUnit;
    }

    public function isCompatibleWith(self $other): bool
    {
        return $this->code === $other->code && $this->minorUnit === $other->minorUnit;
    }

    /** @return array{code: string, minor_unit: int} */
    public function toArray(): array
    {
        return ['code' => $this->code, 'minor_unit' => $this->minorUnit];
    }
}

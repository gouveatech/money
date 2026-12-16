<?php
declare(strict_types=1);

namespace GouveaTech\Money;

use GouveaTech\Money\Exception\DivisionByZeroException;
use GouveaTech\Money\Exception\IncompatibleCurrencyException;
use GouveaTech\Money\Exception\InvalidAllocationException;
use GouveaTech\Money\Exception\InvalidMoneyAmountException;
use GouveaTech\Money\Exception\InvalidOperationException;
use GouveaTech\Money\Exception\MoneyLimitException;
use GouveaTech\Money\Internal\Decimal;
use JsonSerializable;

final class Money implements JsonSerializable
{
    public const MAX_ALLOCATION_PARTICIPANTS = 10000;
    public const MAX_WEIGHT_DIGITS = 256;

    private function __construct(
        private readonly Currency $currency,
        private readonly string $minorUnits,
    ) {
    }

    /** Create from a plain decimal string. Excess non-zero fractional digits require an explicit rounding mode. */
    public static function of(mixed $amount, Currency|string $currency, ?RoundingMode $rounding = null): self
    {
        if (!is_string($amount)) {
            throw new InvalidMoneyAmountException('Money::of() accepts a decimal string; floats and integers are not accepted.');
        }
        $currency = self::resolveCurrency($currency);
        $parsed = Decimal::parse($amount);
        $shift = $currency->minorUnit() - $parsed['scale'];
        if ($shift >= 0) {
            $units = $parsed['digits'] . str_repeat('0', $shift);
            $minorUnits = $parsed['sign'] < 0 && $units !== '0' ? '-' . $units : $units;
        } else {
            $denominator = Decimal::powerOfTen(-$shift);
            $division = Decimal::divideUnsigned($parsed['digits'], $denominator);
            if ($division['remainder'] !== '0' && $rounding === null) {
                throw new InvalidMoneyAmountException('The amount has non-zero digits beyond the currency scale; pass an explicit rounding mode.');
            }
            $minorUnits = $rounding === null
                ? $division['quotient']
                : Decimal::roundedQuotient($parsed['digits'], $denominator, $parsed['sign'], $rounding);
            if ($rounding === null && $parsed['sign'] < 0 && $minorUnits !== '0') {
                $minorUnits = '-' . $minorUnits;
            }
        }

        return new self($currency, Decimal::assertAmount($minorUnits));
    }

    /** Create from the integer count of minor units without converting through a native integer. */
    public static function fromMinorUnits(mixed $minorUnits, Currency|string $currency): self
    {
        if (!is_string($minorUnits) && !is_int($minorUnits)) {
            throw new InvalidMoneyAmountException('Minor units must be an integer or an integer string.');
        }

        return new self(self::resolveCurrency($currency), Decimal::assertAmount((string) $minorUnits));
    }

    public static function zero(Currency|string $currency): self
    {
        return new self(self::resolveCurrency($currency), '0');
    }

    public static function from(self $money): self
    {
        return new self($money->currency, $money->minorUnits);
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    /** Canonical decimal string with exactly the currency's minor-unit scale. */
    public function decimal(): string
    {
        return Decimal::scaledDecimal($this->minorUnits, $this->currency->minorUnit());
    }

    /** Canonical signed integer string; never converted to float. */
    public function minorUnits(): string
    {
        return $this->minorUnits;
    }

    public function add(self $other): self
    {
        $this->assertCompatible($other);
        return new self($this->currency, Decimal::assertAmount(Decimal::add($this->minorUnits, $other->minorUnits)));
    }

    public function subtract(self $other): self
    {
        $this->assertCompatible($other);
        return new self($this->currency, Decimal::assertAmount(Decimal::add($this->minorUnits, Decimal::negate($other->minorUnits))));
    }

    public function negate(): self
    {
        return new self($this->currency, Decimal::negate($this->minorUnits));
    }

    public function absolute(): self
    {
        return new self($this->currency, Decimal::abs($this->minorUnits));
    }

    public function compare(self $other): int
    {
        $this->assertCompatible($other);
        return Decimal::compare($this->minorUnits, $other->minorUnits);
    }

    public function equals(self $other): bool
    {
        return $this->currency->isCompatibleWith($other->currency) && $this->minorUnits === $other->minorUnits;
    }

    public static function minimum(self $left, self $right): self
    {
        return $left->compare($right) <= 0 ? self::from($left) : self::from($right);
    }

    public static function maximum(self $left, self $right): self
    {
        return $left->compare($right) >= 0 ? self::from($left) : self::from($right);
    }

    public function multiplyByInteger(int $factor): self
    {
        return new self($this->currency, Decimal::assertAmount(Decimal::multiply($this->minorUnits, (string) $factor)));
    }

    /** Multiply by an exact decimal factor and round once to the currency scale. */
    public function multiplyByDecimal(string $factor, RoundingMode $rounding = RoundingMode::HALF_EVEN): self
    {
        $parsed = Decimal::parse($factor, 256, Decimal::MAX_SCALE);
        $product = Decimal::multiply(Decimal::abs($this->minorUnits), $parsed['digits']);
        $minorUnits = Decimal::roundedQuotient(
            $product,
            Decimal::powerOfTen($parsed['scale']),
            Decimal::sign($this->minorUnits) * $parsed['sign'],
            $rounding,
        );

        return new self($this->currency, Decimal::assertAmount($minorUnits));
    }

    /** Divide by an exact integer or decimal string. A rounding policy is always required. */
    public function divideBy(int|string $divisor, RoundingMode $rounding): self
    {
        if (is_int($divisor)) {
            $divisor = (string) $divisor;
        }
        $parsed = Decimal::parse($divisor, 256, Decimal::MAX_SCALE);
        if ($parsed['sign'] === 0) {
            throw new DivisionByZeroException('Division by zero.');
        }

        $numerator = Decimal::multiply(Decimal::abs($this->minorUnits), Decimal::powerOfTen($parsed['scale']));
        $minorUnits = Decimal::roundedQuotient(
            $numerator,
            $parsed['digits'],
            Decimal::sign($this->minorUnits) * $parsed['sign'],
            $rounding,
        );

        return new self($this->currency, Decimal::assertAmount($minorUnits));
    }

    /** Return this amount multiplied by percent / 100, rounded once. Default policy: HALF_EVEN. */
    public function percentage(string $percent, RoundingMode $rounding = RoundingMode::HALF_EVEN): self
    {
        $parsed = Decimal::parse($percent, 256, Decimal::MAX_SCALE);
        $numerator = Decimal::multiply(Decimal::abs($this->minorUnits), $parsed['digits']);
        $denominator = Decimal::powerOfTen($parsed['scale'] + 2);
        $minorUnits = Decimal::roundedQuotient(
            $numerator,
            $denominator,
            Decimal::sign($this->minorUnits) * $parsed['sign'],
            $rounding,
        );

        return new self($this->currency, Decimal::assertAmount($minorUnits));
    }

    /** Return this amount plus an exact percentage of itself. */
    public function withPercentage(string $percent, RoundingMode $rounding = RoundingMode::HALF_EVEN): self
    {
        return $this->add($this->percentage($percent, $rounding));
    }

    public function isZero(): bool
    {
        return $this->minorUnits === '0';
    }

    public function isPositive(): bool
    {
        return $this->minorUnits !== '0' && $this->minorUnits[0] !== '-';
    }

    public function isNegative(): bool
    {
        return $this->minorUnits !== '0' && $this->minorUnits[0] === '-';
    }

    public function allocateEqual(int $participants): AllocationResult
    {
        if ($participants < 1 || $participants > self::MAX_ALLOCATION_PARTICIPANTS) {
            throw new InvalidAllocationException('Equal allocation needs 1 to 10000 participants.');
        }

        $absolute = Decimal::abs($this->minorUnits);
        $division = Decimal::divideUnsigned($absolute, (string) $participants);
        $leftover = (int) $division['remainder'];
        $parts = [];
        for ($index = 0; $index < $participants; $index++) {
            $units = $division['quotient'];
            if ($index < $leftover) {
                $units = Decimal::add($units, '1');
            }
            $parts[] = new self($this->currency, $this->signedForThis($units));
        }

        return AllocationResult::create($this, $parts);
    }

    /** @param array<mixed> $weights */
    public function allocateWeighted(array $weights): AllocationResult
    {
        if ($weights === [] || count($weights) > self::MAX_ALLOCATION_PARTICIPANTS || !array_is_list($weights)) {
            throw new InvalidAllocationException('Weighted allocation needs a non-empty list of at most 10000 weights.');
        }

        $normalized = [];
        $totalWeight = '0';
        foreach ($weights as $weight) {
            if (!is_int($weight) && !is_string($weight)) {
                throw new InvalidAllocationException('Each weight must be a positive integer or integer string.');
            }
            $weight = (string) $weight;
            if (strlen($weight) > self::MAX_WEIGHT_DIGITS + 1 || !preg_match('/^[0-9]+$/D', $weight)
                || strlen(ltrim($weight, '0')) > self::MAX_WEIGHT_DIGITS) {
                throw new InvalidAllocationException('Each weight must be positive and have at most 256 digits.');
            }
            $weight = ltrim($weight, '0');
            if ($weight === '') {
                throw new InvalidAllocationException('Weights must be greater than zero.');
            }
            $normalized[] = $weight;
            $totalWeight = Decimal::add($totalWeight, $weight);
        }

        $absolute = Decimal::abs($this->minorUnits);
        $units = [];
        $remainders = [];
        $allocated = '0';
        foreach ($normalized as $index => $weight) {
            $division = Decimal::divideUnsigned(Decimal::multiply($absolute, $weight), $totalWeight);
            $units[$index] = $division['quotient'];
            $remainders[$index] = $division['remainder'];
            $allocated = Decimal::add($allocated, $division['quotient']);
        }

        $leftover = (int) Decimal::subtract($absolute, $allocated);
        if ($leftover > count($weights)) {
            throw new InvalidAllocationException('The allocation remainder exceeded the participant count.');
        }
        $order = array_keys($weights);
        usort($order, static function (int $left, int $right) use ($remainders): int {
            $byRemainder = Decimal::compare($remainders[$right], $remainders[$left]);
            return $byRemainder !== 0 ? $byRemainder : ($left <=> $right);
        });
        for ($i = 0; $i < $leftover; $i++) {
            $winner = $order[$i];
            $units[$winner] = Decimal::add($units[$winner], '1');
        }

        $parts = [];
        foreach ($units as $partUnits) {
            $parts[] = new self($this->currency, $this->signedForThis($partUnits));
        }

        return AllocationResult::create($this, $parts);
    }

    /** Deterministic presentation formatting that does not use locale globals or floats. */
    public function format(string $locale = 'en_US'): string
    {
        if (!in_array($locale, ['en_US', 'pt_BR'], true)) {
            throw new InvalidOperationException('Only en_US and pt_BR formatting are supported without an external formatter.');
        }

        $decimal = $this->decimal();
        $negative = $decimal[0] === '-';
        $absolute = $negative ? substr($decimal, 1) : $decimal;
        [$whole, $fraction] = array_pad(explode('.', $absolute, 2), 2, '');
        $thousands = $locale === 'pt_BR' ? '.' : ',';
        $decimalMark = $locale === 'pt_BR' ? ',' : '.';
        $number = self::groupDigits($whole, $thousands);
        if ($fraction !== '') {
            $number .= $decimalMark . $fraction;
        }
        $symbol = self::symbol($this->currency->code());

        if ($locale === 'pt_BR') {
            return ($negative ? '-' : '') . $symbol . ' ' . $number;
        }

        $separator = preg_match('/^[A-Z]{3}$/D', $symbol) ? ' ' : '';

        return ($negative ? '-' : '') . $symbol . $separator . $number;
    }

    /** @return array{currency: string, minor_unit: int, amount: string, minor_units: string} */
    public function toArray(): array
    {
        return [
            'currency' => $this->currency->code(),
            'minor_unit' => $this->currency->minorUnit(),
            'amount' => $this->decimal(),
            'minor_units' => $this->minorUnits,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        if (!isset($data['currency'], $data['minor_unit'], $data['amount'], $data['minor_units'])
            || !is_string($data['currency']) || !is_int($data['minor_unit'])
            || !is_string($data['amount']) || !is_string($data['minor_units'])) {
            throw new InvalidMoneyAmountException('Serialized money needs currency, minor_unit, amount and minor_units fields.');
        }

        try {
            $currency = Currency::of($data['currency']);
        } catch (\GouveaTech\Money\Exception\InvalidCurrencyException) {
            $currency = Currency::custom($data['currency'], $data['minor_unit']);
        }
        if ($currency->minorUnit() !== $data['minor_unit']) {
            throw new InvalidMoneyAmountException('Serialized currency scale does not match the currency catalog.');
        }
        $fromUnits = self::fromMinorUnits($data['minor_units'], $currency);
        $fromAmount = self::of($data['amount'], $currency);
        if (!$fromUnits->equals($fromAmount) || $data['amount'] !== $fromUnits->decimal()) {
            throw new InvalidMoneyAmountException('Serialized amount and minor units do not describe the same canonical value.');
        }

        return $fromUnits;
    }

    /** @return array{currency: string, minor_unit: int, amount: string, minor_units: string} */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private static function resolveCurrency(Currency|string $currency): Currency
    {
        return is_string($currency) ? Currency::of($currency) : $currency;
    }

    private function assertCompatible(self $other): void
    {
        if (!$this->currency->isCompatibleWith($other->currency)) {
            throw new IncompatibleCurrencyException('Money values can only be combined when their currency code and scale match.');
        }
    }

    private function signedForThis(string $units): string
    {
        if ($this->isNegative() && $units !== '0') {
            return '-' . $units;
        }

        return $units;
    }

    private static function groupDigits(string $digits, string $separator): string
    {
        $first = strlen($digits) % 3;
        if ($first === 0) {
            $first = 3;
        }
        $groups = [substr($digits, 0, $first)];
        for ($offset = $first; $offset < strlen($digits); $offset += 3) {
            $groups[] = substr($digits, $offset, 3);
        }

        return implode($separator, array_filter($groups, static fn (string $group): bool => $group !== ''));
    }

    private static function symbol(string $currency): string
    {
        return match ($currency) {
            'BRL' => 'R$',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥',
            'KWD' => 'KWD',
            default => $currency,
        };
    }
}

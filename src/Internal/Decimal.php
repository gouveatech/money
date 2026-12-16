<?php
declare(strict_types=1);

namespace GouveaTech\Money\Internal;

use GouveaTech\Money\Exception\DivisionByZeroException;
use GouveaTech\Money\Exception\InvalidMoneyAmountException;
use GouveaTech\Money\Exception\MoneyLimitException;
use GouveaTech\Money\RoundingMode;

/** String-only, base-10 integer arithmetic. All returned integers are canonical. */
final class Decimal
{
    public const MAX_DIGITS = 1024;
    public const MAX_SCALE = 128;
    public const MAX_INTERMEDIATE_DIGITS = 2048;

    /** @return array{sign: int, digits: string, scale: int} */
    public static function parse(string $value, int $maxDigits = self::MAX_DIGITS, int $maxScale = self::MAX_SCALE): array
    {
        if (strlen($value) > $maxDigits + $maxScale + 3
            || !preg_match('/^([+-]?)([0-9]+)(?:\.([0-9]+))?$/D', $value, $matches)) {
            throw new InvalidMoneyAmountException('Amount must be a plain decimal string using a dot as its decimal separator.');
        }

        $whole = $matches[2];
        $fraction = $matches[3] ?? '';
        $scale = strlen($fraction);
        if ($scale > $maxScale || strlen($whole) + $scale > $maxDigits) {
            throw new MoneyLimitException('The decimal operand exceeds the documented digit or scale limit.');
        }

        $digits = self::normalizeUnsigned($whole . $fraction);
        $sign = $digits === '0' ? 0 : ($matches[1] === '-' ? -1 : 1);

        return ['sign' => $sign, 'digits' => $digits, 'scale' => $scale];
    }

    public static function normalizeSigned(string $value): string
    {
        if (!preg_match('/^([+-]?)([0-9]+)$/D', $value, $matches)) {
            throw new InvalidMoneyAmountException('Minor units must be an integer string.');
        }
        $digits = self::normalizeUnsigned($matches[2]);
        if (strlen($digits) > self::MAX_DIGITS) {
            throw new MoneyLimitException('The monetary value exceeds the 1024-digit limit.');
        }
        if ($digits === '0') {
            return '0';
        }

        return $matches[1] === '-' ? '-' . $digits : $digits;
    }

    public static function sign(string $value): int
    {
        $value = self::normalizeSigned($value);
        if ($value === '0') {
            return 0;
        }

        return $value[0] === '-' ? -1 : 1;
    }

    public static function abs(string $value): string
    {
        $value = self::normalizeSigned($value);

        return $value[0] === '-' ? substr($value, 1) : $value;
    }

    public static function negate(string $value): string
    {
        $value = self::normalizeSigned($value);
        if ($value === '0') {
            return '0';
        }

        return $value[0] === '-' ? substr($value, 1) : '-' . $value;
    }

    public static function compare(string $left, string $right): int
    {
        $left = self::normalizeSigned($left);
        $right = self::normalizeSigned($right);
        $leftSign = self::sign($left);
        $rightSign = self::sign($right);
        if ($leftSign !== $rightSign) {
            return $leftSign <=> $rightSign;
        }
        if ($leftSign === 0) {
            return 0;
        }
        $absolute = self::compareUnsigned(self::abs($left), self::abs($right));

        return $leftSign < 0 ? -$absolute : $absolute;
    }

    public static function add(string $left, string $right): string
    {
        $left = self::normalizeSigned($left);
        $right = self::normalizeSigned($right);
        $leftSign = self::sign($left);
        $rightSign = self::sign($right);
        if ($leftSign === 0) {
            return $right;
        }
        if ($rightSign === 0) {
            return $left;
        }

        $leftAbs = self::abs($left);
        $rightAbs = self::abs($right);
        if ($leftSign === $rightSign) {
            $sum = self::addUnsigned($leftAbs, $rightAbs);
            return self::signed($sum, $leftSign);
        }

        $comparison = self::compareUnsigned($leftAbs, $rightAbs);
        if ($comparison === 0) {
            return '0';
        }
        if ($comparison > 0) {
            return self::signed(self::subtractUnsigned($leftAbs, $rightAbs), $leftSign);
        }

        return self::signed(self::subtractUnsigned($rightAbs, $leftAbs), $rightSign);
    }

    public static function subtract(string $left, string $right): string
    {
        return self::add($left, self::negate($right));
    }

    public static function multiply(string $left, string $right): string
    {
        $left = self::normalizeSigned($left);
        $right = self::normalizeSigned($right);
        if ($left === '0' || $right === '0') {
            return '0';
        }
        $digits = self::multiplyUnsigned(self::abs($left), self::abs($right));
        self::assertIntermediate($digits);

        return self::signed($digits, self::sign($left) * self::sign($right));
    }

    /** @return array{quotient: string, remainder: string} */
    public static function divideUnsigned(string $numerator, string $denominator): array
    {
        $numerator = self::normalizeUnsigned($numerator);
        $denominator = self::normalizeUnsigned($denominator);
        if ($denominator === '0') {
            throw new DivisionByZeroException('Division by zero.');
        }
        $quotient = '';
        $remainder = '0';
        $length = strlen($numerator);
        for ($i = 0; $i < $length; $i++) {
            $remainder = self::normalizeUnsigned(($remainder === '0' ? '' : $remainder) . $numerator[$i]);
            $digit = 0;
            while (self::compareUnsigned($remainder, $denominator) >= 0) {
                $remainder = self::subtractUnsigned($remainder, $denominator);
                $digit++;
            }
            $quotient .= (string) $digit;
        }

        return ['quotient' => self::normalizeUnsigned($quotient), 'remainder' => $remainder];
    }

    public static function roundedQuotient(string $numerator, string $denominator, int $sign, RoundingMode $mode): string
    {
        $division = self::divideUnsigned($numerator, $denominator);
        $quotient = $division['quotient'];
        $remainder = $division['remainder'];
        if ($remainder === '0') {
            return self::signed($quotient, $sign);
        }

        $increment = match ($mode) {
            RoundingMode::UP => true,
            RoundingMode::DOWN => false,
            RoundingMode::CEILING => $sign > 0,
            RoundingMode::FLOOR => $sign < 0,
            RoundingMode::HALF_UP, RoundingMode::HALF_EVEN, RoundingMode::HALF_DOWN => self::roundHalf($quotient, $remainder, $denominator, $mode),
        };
        if ($increment) {
            $quotient = self::addUnsigned($quotient, '1');
        }

        return self::signed($quotient, $sign);
    }

    public static function scaledDecimal(string $minorUnits, int $scale): string
    {
        $minorUnits = self::normalizeSigned($minorUnits);
        if ($scale < 0 || $scale > 18) {
            throw new MoneyLimitException('Currency scale must be between 0 and 18.');
        }
        $negative = $minorUnits[0] === '-';
        $digits = self::abs($minorUnits);
        if ($scale === 0) {
            return ($negative ? '-' : '') . $digits;
        }

        $digits = str_pad($digits, $scale + 1, '0', STR_PAD_LEFT);
        $whole = substr($digits, 0, -$scale);
        $fraction = substr($digits, -$scale);

        return ($negative ? '-' : '') . self::normalizeUnsigned($whole) . '.' . $fraction;
    }

    public static function powerOfTen(int $scale): string
    {
        if ($scale < 0 || $scale > self::MAX_SCALE + 18) {
            throw new MoneyLimitException('Requested decimal precision exceeds the configured limit.');
        }

        return '1' . str_repeat('0', $scale);
    }

    public static function assertAmount(string $value): string
    {
        $value = self::normalizeSigned($value);
        if (strlen(self::abs($value)) > self::MAX_DIGITS) {
            throw new MoneyLimitException('The monetary value exceeds the 1024-digit limit.');
        }

        return $value;
    }

    private static function roundHalf(string $quotient, string $remainder, string $denominator, RoundingMode $mode): bool
    {
        $twice = self::multiplyUnsigned($remainder, '2');
        $comparison = self::compareUnsigned($twice, $denominator);
        if ($comparison > 0) {
            return true;
        }
        if ($comparison < 0 || $mode === RoundingMode::HALF_DOWN) {
            return false;
        }
        if ($mode === RoundingMode::HALF_UP) {
            return true;
        }

        return ((int) substr($quotient, -1)) % 2 === 1;
    }

    private static function signed(string $digits, int $sign): string
    {
        $digits = self::normalizeUnsigned($digits);
        if ($digits === '0' || $sign === 0) {
            return '0';
        }

        return $sign < 0 ? '-' . $digits : $digits;
    }

    private static function normalizeUnsigned(string $value): string
    {
        $normalized = ltrim($value, '0');
        return $normalized === '' ? '0' : $normalized;
    }

    private static function compareUnsigned(string $left, string $right): int
    {
        $left = self::normalizeUnsigned($left);
        $right = self::normalizeUnsigned($right);
        $lengthComparison = strlen($left) <=> strlen($right);

        return $lengthComparison !== 0 ? $lengthComparison : strcmp($left, $right) <=> 0;
    }

    private static function addUnsigned(string $left, string $right): string
    {
        $i = strlen($left) - 1;
        $j = strlen($right) - 1;
        $carry = 0;
        $result = '';
        while ($i >= 0 || $j >= 0 || $carry > 0) {
            $sum = ($i >= 0 ? (int) $left[$i--] : 0) + ($j >= 0 ? (int) $right[$j--] : 0) + $carry;
            $result = (string) ($sum % 10) . $result;
            $carry = intdiv($sum, 10);
        }

        return self::normalizeUnsigned($result);
    }

    /** left must be greater than or equal to right. */
    private static function subtractUnsigned(string $left, string $right): string
    {
        $i = strlen($left) - 1;
        $j = strlen($right) - 1;
        $borrow = 0;
        $result = '';
        while ($i >= 0) {
            $digit = (int) $left[$i--] - $borrow - ($j >= 0 ? (int) $right[$j--] : 0);
            if ($digit < 0) {
                $digit += 10;
                $borrow = 1;
            } else {
                $borrow = 0;
            }
            $result = (string) $digit . $result;
        }

        return self::normalizeUnsigned($result);
    }

    private static function multiplyUnsigned(string $left, string $right): string
    {
        $left = self::normalizeUnsigned($left);
        $right = self::normalizeUnsigned($right);
        if ($left === '0' || $right === '0') {
            return '0';
        }
        if (strlen($left) + strlen($right) > self::MAX_INTERMEDIATE_DIGITS + 1) {
            throw new MoneyLimitException('Intermediate multiplication exceeds the 2048-digit processing limit.');
        }

        $leftLength = strlen($left);
        $rightLength = strlen($right);
        $digits = array_fill(0, $leftLength + $rightLength, 0);
        for ($i = $leftLength - 1; $i >= 0; $i--) {
            for ($j = $rightLength - 1; $j >= 0; $j--) {
                $position = $i + $j + 1;
                $product = (int) $left[$i] * (int) $right[$j] + $digits[$position];
                $digits[$position] = $product % 10;
                $digits[$position - 1] += intdiv($product, 10);
            }
        }

        return self::normalizeUnsigned(implode('', $digits));
    }

    private static function assertIntermediate(string $value): void
    {
        if (strlen(self::normalizeUnsigned($value)) > self::MAX_INTERMEDIATE_DIGITS) {
            throw new MoneyLimitException('Intermediate calculation exceeds the 2048-digit processing limit.');
        }
    }
}

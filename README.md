# GouveaTech Money

[![CI](https://github.com/gouveatech/money/actions/workflows/ci.yml/badge.svg)](https://github.com/gouveatech/money/actions/workflows/ci.yml)
[![License: source-available](https://img.shields.io/badge/license-source--available-orange.svg)](LICENSE)

A lightweight, precise and framework-agnostic PHP library for immutable monetary values, currency-aware arithmetic, exact decimal calculations, configurable rounding, percentages and fair allocation. It has zero runtime package dependencies and does not require BCMath, GMP or intl.

[Leia em português](README.pt-BR.md)

- PHP 8.1 through 8.5; Composer 2.
- Decimal strings and integer minor units only. Money arithmetic never converts to floating point.
- Immutable values with explicit currency compatibility checks.
- BRL, USD, EUR, GBP, JPY and KWD catalog entries, plus application-defined currencies.
- Explicit rounding, exact percentage calculations, deterministic equal and weighted allocation.
- Canonical decimal, JSON and array representations; deterministic `pt_BR` and `en_US` formatting.

> **Status:** This package remains in the 0.x release line. Public APIs may change before 1.0.

## Installation

```bash
composer require gouveatech/money
```

## Quick start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\Money\Money;
use GouveaTech\Money\RoundingMode;

$price = Money::of('19.90', 'BRL');
$quantity = $price->multiplyByInteger(3);
$discount = $quantity->percentage('10');
$total = $quantity->subtract($discount);

echo $total->decimal();          // 53.73
echo $total->format('pt_BR');   // R$ 53,73

$shares = Money::of('10.00', 'BRL')->allocateEqual(3)->parts();
echo implode(', ', array_map(static fn (Money $part): string => $part->decimal(), $shares));
// 3.34, 3.33, 3.33

$third = Money::of('10.00', 'BRL')->divideBy(3, RoundingMode::HALF_UP);
echo $third->decimal(); // 3.33; use allocateEqual() when parts must conserve the original total
```

The API accepts decimal strings. `Money::of(19.90, 'BRL')` is rejected, including values that PHP could otherwise coerce from a float. Currency conversion is never implicit.

## Money model

`Money` stores a signed integer string in the currency's minor unit. It does not use native integer arithmetic for monetary values, so values can exceed `PHP_INT_MAX` and the safe integer range of IEEE-754 doubles. Arithmetic results are checked before they become a `Money` object.

The implementation has abuse-prevention limits:

| Input or result | Limit |
|---|---:|
| Monetary minor-unit integer | 1,024 digits |
| Decimal operand | 1,024 total digits and at most 128 fractional digits |
| Intermediate multiplication | 2,048 digits |
| Custom currency scale | 0 to 18 digits |
| Allocation | 10,000 participants |
| Individual allocation weight | 256 digits |

Inputs above these limits are refused before expensive arithmetic. These are library resource limits, not currency or account balance limits. PHP 32-bit and 64-bit builds use the same string representation.

## Currencies

The initial catalog is a deliberately small, offline snapshot of ISO 4217 minor-unit metadata:

| Code | Minor-unit scale | Example |
|---|---:|---|
| BRL | 2 | `123.45` |
| USD | 2 | `123.45` |
| EUR | 2 | `123.45` |
| GBP | 2 | `123.45` |
| JPY | 0 | `123` |
| KWD | 3 | `123.456` |

The catalog snapshot identifier is `SIX-ISO-4217-List-One-2026-12-16`: the six code and minor-unit pairs were checked against the current currency and funds list published by SIX, the standard's maintenance agency, on that date. See [SIX currency codes and current lists](https://www.six-group.com/en/products-services/financial-information/market-reference-data/data-standards.html). The catalog is versioned with this source snapshot; it is not fetched or updated at runtime. This list is not a complete ISO 4217 catalog.

Create a separate application-defined three-letter code without changing shared state:

```php
use GouveaTech\Money\Currency;
use GouveaTech\Money\Money;

$token = Currency::custom('TOK', 4);
$amount = Money::of('12.3400', $token);
```

The six built-in codes cannot be redefined with another scale. A custom currency is metadata supplied by the calling application; the library does not claim it is ISO 4217.

## Creating and reading values

```php
$price = Money::of('19.90', 'BRL');
$zero = Money::zero('JPY');
$fromMinor = Money::fromMinorUnits('12345678901234567890', 'USD');
$copy = Money::from($price);

$price->decimal();       // "19.90", fixed to the currency scale
$price->minorUnits();    // "1990", a canonical integer string
$price->currency()->code();
$price->currency()->minorUnit();
```

Accepted decimal syntax is a plain base-10 string with `.` as the decimal separator: an optional sign, digits, and an optional fractional part. Commas, whitespace, exponent notation, `NAN`, `INF`, and floats are rejected.

Creation never silently rounds non-zero digits beyond the currency scale. For example, `Money::of('2.675', 'USD')` throws. Choose a policy explicitly when quantizing input:

```php
$price = Money::of('2.675', 'USD', RoundingMode::HALF_EVEN); // 2.68
```

Extra fractional zeroes do not change the represented value and are accepted: `Money::of('2.6700', 'USD')` is `2.67`.

## Arithmetic

All operations return new objects. The original value is unchanged.

```php
$sum = $price->add(Money::of('0.10', 'USD'));
$difference = $sum->subtract(Money::of('0.20', 'USD'));
$negative = $difference->negate();
$positive = $negative->absolute();
$scaled = $price->multiplyByInteger(3);
$adjusted = $price->multiplyByDecimal('1.075', RoundingMode::HALF_EVEN);
$third = $price->divideBy('3', RoundingMode::HALF_UP);

Money::minimum($left, $right);
Money::maximum($left, $right);
$price->compare($other); // -1, 0 or 1
$price->equals($other);
$price->isZero();
$price->isPositive();
$price->isNegative();
```

The divisor may be an integer or a decimal string. Division always requires a rounding mode and rejects zero. Adding, subtracting or comparing different currencies throws `IncompatibleCurrencyException`; exchange rates and conversion are outside this library.

## Rounding

`RoundingMode` makes the policy part of the call. For non-tie values, half modes choose the nearest minor unit. At an exact tie:

| Mode | Tie behavior |
|---|---|
| `HALF_UP` | Away from zero |
| `HALF_EVEN` | Toward the nearest even minor unit |
| `HALF_DOWN` | Toward zero |
| `UP` | Away from zero whenever any remainder exists |
| `DOWN` | Toward zero |
| `CEILING` | Toward positive infinity |
| `FLOOR` | Toward negative infinity |

`HALF_EVEN` is the default for decimal multiplication and percentage operations. Division and creation that discards non-zero decimal digits require an explicit mode. For example, rounding `-2.675` to two decimal places gives `-2.68` with `HALF_UP` and `-2.66` with `HALF_EVEN`.

## Percentages

Percentages are plain decimal strings expressed in percentage points: `'12.5'` means 12.5%, and `'0.75'` means 0.75%. No percent sign or binary float is accepted.

```php
$subtotal = Money::of('59.70', 'BRL');
$discount = $subtotal->percentage('10');            // 5.97
$discounted = $subtotal->subtract($discount);       // 53.73
$commission = $subtotal->percentage('17.375');     // 10.37 (HALF_EVEN)
$withTax = $subtotal->withPercentage('12.5');      // adds 12.5% once rounded
```

The exact decimal numerator is carried through the calculation and rounded only when producing a monetary result. The default is `HALF_EVEN`; pass a different `RoundingMode` to choose another policy.

## Allocation

`allocateEqual()` distributes leftover minor units from the first participant onward. `allocateWeighted()` uses the largest remainder method, with ties resolved by original list order. Both use the absolute amount for the distribution and then restore its sign, so negative totals are conserved too.

```php
$expense = Money::of('10.00', 'BRL');
$equal = $expense->allocateEqual(3)->parts();
// 3.34, 3.33, 3.33

$revenue = Money::of('100.00', 'BRL');
$weighted = $revenue->allocateWeighted([1, 2, 3])->parts();
// 16.67, 33.33, 50.00
```

Weights must be positive integers (native integers or integer strings). Negative, zero, fractional, floating-point, empty or keyed weight collections are rejected. Each result exposes `parts()`, `total()` and `count()`. Its parts are checked to sum exactly to the original total.

## Formatting

`decimal()` is the canonical persistence value and always uses `.` with the currency scale. `format()` is for display only; it never parses input or changes locale globals.

```php
Money::of('1234.56', 'BRL')->format('pt_BR'); // R$ 1.234,56
Money::of('1234.56', 'USD')->format('en_US'); // $1,234.56
```

The built-in formatter supports `pt_BR` and `en_US`. Other locales can be formatted by an application-level formatter such as PHP's optional `intl` extension, using the canonical decimal string as the source. Do not convert a large value to float for display.

## Serialization and persistence

Money serializes to an object containing canonical decimal and minor units as strings. It is never serialized as a JSON number.

```php
$money = Money::of('19.90', 'BRL');
$json = json_encode($money, JSON_THROW_ON_ERROR);
$copy = Money::fromArray(json_decode($json, true, flags: JSON_THROW_ON_ERROR));
```

Example JSON:

```json
{"currency":"BRL","minor_unit":2,"amount":"19.90","minor_units":"1990"}
```

Persist `amount` in a sufficiently large `DECIMAL` column or `minor_units` in a text column. For example, a database adapter may bind `amount` to `DECIMAL(1024, 2)` where supported, or bind the integer string as text and store `currency` beside it. Confirm your database's precision limits: many databases support fewer than 1,024 digits. PostgreSQL users should bind a decimal string to `NUMERIC`; MySQL users should choose the precision their server supports. The library itself does not connect to a database.

For REST and JSON APIs, send amounts and minor units as strings, with the ISO or application-defined currency code as a separate field.

## Exceptions

All library exceptions extend `MoneyException`:

- `InvalidCurrencyException`: unknown or malformed currency metadata.
- `IncompatibleCurrencyException`: an operation mixes currencies or scales.
- `InvalidMoneyAmountException`: malformed input, implicit float, or inconsistent serialized data.
- `MoneyLimitException`: documented resource limit exceeded.
- `DivisionByZeroException`: zero divisor.
- `InvalidRoundingModeException`: unsupported name passed to `RoundingMode::fromName()`.
- `InvalidOperationException`: unsupported presentation locale or operation.
- `InvalidAllocationException`: invalid participant count, weights or allocation result.

## Examples

The repository includes runnable examples for a shopping cart, discount, commission, installments, shared expenses and revenue allocation in [`examples/`](examples/). `allocateEqual()` should be used when installment or participant shares must add back to the original total.

## Development

```bash
composer install
composer lint
composer test
composer analyse
composer audit --locked
```

Tests use only deterministic synthetic values. They do not connect to payment systems, banks or customer databases.

## Scope

This package is a value and arithmetic library. It is not a complete accounting, tax, payment, foreign-exchange or financial system, and it makes no regulatory-compliance claim. Tax rules, exchange rates, cash rounding, persistence limits and business policies belong to the consuming application.

## License

Version `0.2.1` continues the source-available terms introduced in `0.2.0` under the MIT License, Commons Clause 1.0 and GouveaTech Commercial Integration and Attribution Addendum 1.0. It permits free use, study, modification, redistribution and integration into commercial software and paid SaaS products with substantial independent functionality, including where Money contributes substantially to product value. Selling or hosting Money itself, or a substantially equivalent renamed or mechanically modified package, remains restricted. Preserve original notices and identify authorship accurately. The published `v0.1.0` release remains under its original MIT terms. This is not an OSI-approved Open Source license. See [LICENSE](LICENSE).

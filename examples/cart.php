<?php
declare(strict_types=1);

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    $autoload = dirname(__DIR__, 3) . '/autoload.php';
}
require $autoload;

use GouveaTech\Money\Money;
use GouveaTech\Money\RoundingMode;

$cart = Money::of('19.90', 'BRL')->multiplyByInteger(3);
$discount = $cart->percentage('10', RoundingMode::HALF_EVEN);
$afterDiscount = $cart->subtract($discount);
$commission = $afterDiscount->percentage('5.5');
$installmentParts = $afterDiscount->allocateEqual(3)->parts();

echo "Cart: {$cart->format('pt_BR')}\n";
echo "10% discount: {$discount->format('pt_BR')}\n";
echo "After discount: {$afterDiscount->format('pt_BR')}\n";
echo "5.5% commission: {$commission->format('pt_BR')}\n";
echo 'Three installments: ' . implode(', ', array_map(static fn (Money $part): string => $part->decimal(), $installmentParts)) . "\n";

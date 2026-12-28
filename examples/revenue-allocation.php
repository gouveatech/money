<?php
declare(strict_types=1);

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    $autoload = dirname(__DIR__, 3) . '/autoload.php';
}
require $autoload;

use GouveaTech\Money\Money;

$netRevenue = Money::of('1250.00', 'USD');
$shares = $netRevenue->allocateWeighted([5, 3, 2])->parts();

echo 'Net revenue: ' . $netRevenue->format('en_US') . "\n";
echo 'Weighted shares (5:3:2): ' . implode(', ', array_map(static fn (Money $share): string => $share->decimal(), $shares)) . "\n";
echo 'Conserved: ' . array_reduce($shares, static fn (Money $sum, Money $share): Money => $sum->add($share), Money::zero('USD'))->decimal() . "\n";

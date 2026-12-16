<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use GouveaTech\Money\Money;

$restaurantBill = Money::of('287.35', 'BRL');
$shares = $restaurantBill->allocateEqual(4)->parts();

echo 'Bill: ' . $restaurantBill->format('pt_BR') . "\n";
echo 'Shares: ' . implode(', ', array_map(static fn (Money $share): string => $share->format('pt_BR'), $shares)) . "\n";
echo 'Conserved: ' . array_reduce($shares, static fn (Money $sum, Money $share): Money => $sum->add($share), Money::zero('BRL'))->decimal() . "\n";

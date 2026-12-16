<?php
declare(strict_types=1);

namespace GouveaTech\Money;

use GouveaTech\Money\Exception\InvalidRoundingModeException;

enum RoundingMode: string
{
    case HALF_UP = 'HALF_UP';
    case HALF_EVEN = 'HALF_EVEN';
    case HALF_DOWN = 'HALF_DOWN';
    case UP = 'UP';
    case DOWN = 'DOWN';
    case CEILING = 'CEILING';
    case FLOOR = 'FLOOR';

    public static function fromName(string $name): self
    {
        $mode = self::tryFrom(strtoupper($name));
        if ($mode === null) {
            throw new InvalidRoundingModeException('Unsupported rounding mode.');
        }

        return $mode;
    }
}

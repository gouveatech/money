<?php
declare(strict_types=1);

namespace GouveaTech\Money;

use GouveaTech\Money\Exception\InvalidAllocationException;
use JsonSerializable;

final class AllocationResult implements JsonSerializable
{
    /** @param list<Money> $parts */
    private function __construct(
        private readonly Money $original,
        private readonly array $parts,
    ) {
    }

    /** @param array<mixed> $parts */
    public static function create(Money $original, array $parts): self
    {
        if ($parts === [] || count($parts) > Money::MAX_ALLOCATION_PARTICIPANTS || !array_is_list($parts)) {
            throw new InvalidAllocationException('Allocation result must contain 1 to 10000 values.');
        }
        $sum = Money::zero($original->currency());
        $validated = [];
        foreach ($parts as $part) {
            if (!$part instanceof Money || !$part->currency()->isCompatibleWith($original->currency())) {
                throw new InvalidAllocationException('Allocation values must use the original currency.');
            }
            $validated[] = $part;
            $sum = $sum->add($part);
        }
        if (!$sum->equals($original)) {
            throw new InvalidAllocationException('Allocation values must conserve the original total exactly.');
        }

        return new self(Money::from($original), $validated);
    }

    /** @return list<Money> */
    public function parts(): array
    {
        return $this->parts;
    }

    public function total(): Money
    {
        return Money::from($this->original);
    }

    public function count(): int
    {
        return count($this->parts);
    }

    /** @return array{total: Money, parts: list<Money>} */
    public function jsonSerialize(): array
    {
        return ['total' => $this->original, 'parts' => $this->parts];
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

/**
 * Keys in snake case for a parameter that is no public property.
 */
#[A\Keys(A\KeyCase::Snake)]
final class Voucher
{
    public function __construct(private int $orderNumber = 0) {}

    public function orderNumber(): int
    {
        return $this->orderNumber;
    }
}

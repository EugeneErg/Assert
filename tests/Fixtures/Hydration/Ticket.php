<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

/**
 * A parameter of the constructor at a key of its own, kept private.
 */
final class Ticket
{
    public function __construct(
        #[A\From('n')]
        private int $number = 0,
    ) {}

    public function number(): int
    {
        return $this->number;
    }
}

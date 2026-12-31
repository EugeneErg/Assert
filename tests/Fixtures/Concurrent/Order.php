<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Concurrent;

use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\Positive;

final readonly class Order
{
    /**
     * @param list<Part> $parts
     */
    public function __construct(
        #[Waits]
        public int $waits,
        #[Listed]
        public int $id,
        #[Positive]
        public int $count,
        #[Each(Part::class)]
        public array $parts = [],
    ) {}
}

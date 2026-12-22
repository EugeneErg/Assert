<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

/**
 * No other keys than those of its properties; the class inside takes any.
 */
#[A\Keys(A\KeyCase::Snake, extra: false)]
final readonly class Closed
{
    /**
     * @param list<ClosedLine> $lines
     */
    public function __construct(
        public string $orderId,
        #[A\From('prio')]
        public ?string $priority = null,
        public ?Pascal $open = null,
        #[A\Each(ClosedLine::class)]
        public array $lines = [],
        private int $secret = 0,
    ) {}

    public function secret(): int
    {
        return $this->secret;
    }
}

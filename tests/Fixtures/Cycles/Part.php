<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Cycles;

/**
 * Has two of its kind: with the same object in both, the ways to it double at each level.
 */
final class Part
{
    public function __construct(
        #[Counted]
        public string $name,
        public ?self $a = null,
        public ?self $b = null,
    ) {}
}

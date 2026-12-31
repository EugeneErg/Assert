<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Concurrent;

use EugeneErg\Assert\Attributes\FromData;
use Fiber;
use InvalidArgumentException;

/**
 * Made by a method that waits.
 */
final readonly class Amount
{
    private function __construct(public int $cents) {}

    #[FromData(refuses: InvalidArgumentException::class)]
    public static function of(int $cents): self
    {
        Fiber::suspend();

        return $cents < 0 ? throw new InvalidArgumentException('no debts') : new self($cents);
    }
}

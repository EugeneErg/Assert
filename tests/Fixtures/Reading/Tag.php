<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use DomainException;
use EugeneErg\Assert\Attributes\FromData;

/**
 * Its children are read by one method, each as itself; what it takes is made by a method too.
 */
class Tag
{
    final private function __construct(public readonly Money $price) {}

    #[FromData(refuses: DomainException::class)]
    final public static function of(Money $price): static
    {
        return new static($price);
    }
}

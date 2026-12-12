<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

/**
 * An attribute that fails as it is read.
 */
#[A\Keys(A\KeyCase::Snake)]
final readonly class BrokenSnakes
{
    public function __construct(
        #[A\Length]
        public string $minQty,
    ) {}
}

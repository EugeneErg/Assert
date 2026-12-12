<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

/**
 * Read once by a test: the keys of its properties are those of its fields while it is read, and only then.
 */
#[A\Keys(A\KeyCase::Snake)]
final readonly class Snakes
{
    public function __construct(
        public int $minQty,
        #[A\GreaterThanOrEqual(new A\Field('minQty'))]
        public int $maxQty,
    ) {}
}

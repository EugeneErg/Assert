<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

/**
 * Its data have other keys than its properties have names.
 */
#[A\Keys(A\KeyCase::Snake, extra: false)]
final readonly class Renamed
{
    public function __construct(
        #[A\From('LIMIT')]
        #[A\LessThanOrEqual(9)]
        public int $limit,
        public int $minQty,
        #[A\GreaterThan(new A\Field('minQty'))]
        public int $maxQty,
    ) {}
}

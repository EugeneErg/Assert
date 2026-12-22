<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Lookup;

use EugeneErg\Assert\Attributes\Positive;

final readonly class Item
{
    public function __construct(
        #[Existing('products')]
        #[Positive]
        public int $product,
        #[Existing('coupons')]
        public ?string $coupon = null,
    ) {}
}

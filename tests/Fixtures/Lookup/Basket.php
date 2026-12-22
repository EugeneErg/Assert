<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Lookup;

use EugeneErg\Assert\Attributes\Count;
use EugeneErg\Assert\Attributes\Each;

final readonly class Basket
{
    /**
     * @param list<Item> $items
     */
    public function __construct(#[Each(Item::class)] #[Count(max: 1)] public array $items) {}
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Lookup;

use EugeneErg\Assert\Attributes\Each;

final readonly class Cart
{
    /**
     * @param list<Item> $items
     * @param list<int>  $tags
     */
    public function __construct(
        #[Existing('users')]
        public int $user,
        #[Each(Item::class)]
        public array $items = [],
        #[Each(new Existing('tags'))]
        public array $tags = [],
    ) {}
}

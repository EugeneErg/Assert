<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use EugeneErg\Assert\Attributes\Equal;

final readonly class East
{
    public function __construct(
        // first, so that what is inside is met before the type tells the class
        public North|South|null $node = null,
        #[Counted]
        #[Equal('east')]
        public string $type = 'east',
    ) {}
}

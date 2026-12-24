<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use EugeneErg\Assert\Attributes\Equal;

final readonly class All
{
    public function __construct(
        // first, so that what is inside is met before the type tells the class
        public All|One|null $node = null,
        #[Counted]
        #[Equal('all')]
        public string $type = 'all',
    ) {}
}

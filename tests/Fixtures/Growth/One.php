<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use EugeneErg\Assert\Attributes\Equal;

final readonly class One
{
    public function __construct(
        // first, so that what is inside is met before the type tells the class
        public All|self|null $node = null,
        #[Counted]
        #[Equal('one')]
        public string $type = 'one',
    ) {}
}

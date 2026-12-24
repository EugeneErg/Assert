<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use EugeneErg\Assert\Attributes\Equal;

/**
 * Each class has a union of its own: nothing wrong is common to them.
 */
final readonly class North
{
    public function __construct(
        // first, so that what is inside is met before the type tells the class
        public North|East|null $node = null,
        #[Counted]
        #[Equal('north')]
        public string $type = 'north',
    ) {}
}

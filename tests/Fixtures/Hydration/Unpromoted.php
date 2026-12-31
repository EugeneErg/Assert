<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes\From;
use EugeneErg\Assert\Attributes\Positive;

/**
 * The parameter tells its key and its rules, and the property of the same name only keeps the value.
 */
final class Unpromoted
{
    public int $page;

    public function __construct(
        #[From('p')]
        #[Positive]
        int $page,
    ) {
        $this->page = $page;
    }
}

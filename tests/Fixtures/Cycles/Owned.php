<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Cycles;

use EugeneErg\Assert\Tests\Fixtures\Lookup\Existing;

/**
 * Asks a table, and may be met twice.
 */
final class Owned
{
    public function __construct(
        #[Existing('users')]
        public int $user,
        public ?self $a = null,
        public ?self $b = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes\Positive;

/**
 * Fills what its constructor does not take.
 */
final class Counter
{
    public bool $admin;

    #[Positive]
    public readonly int $next;

    public string $note = 'none';

    public function __construct(public readonly int $count)
    {
        $this->admin = false;
        $this->next = $count + 1;
    }
}

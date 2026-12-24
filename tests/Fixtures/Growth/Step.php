<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

/**
 * Each looks at the one that holds it, so what it says is asked anew each time.
 */
final readonly class Step
{
    public function __construct(#[Outward] public int $size, public int $limit, public ?self $step = null) {}
}

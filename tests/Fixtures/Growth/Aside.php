<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

/**
 * What it takes is not what it shows: the rules of its array and of its object differ.
 */
final class Aside
{
    #[Outward]
    public int $shown = 1;

    public function __construct(string $taken)
    {
        $this->shown = \strlen($taken);
    }
}

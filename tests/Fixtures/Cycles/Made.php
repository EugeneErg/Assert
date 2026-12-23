<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Cycles;

/**
 * Takes a name and holds an object with it: an array and an object of the class have rules of their own.
 */
final class Made
{
    public Part $part;

    public function __construct(string $part)
    {
        $this->part = new Part($part);
    }
}

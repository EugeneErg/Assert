<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

final class Rest
{
    /** @var array<string> */
    public readonly array $names;

    public function __construct(string ...$names)
    {
        $this->names = $names;
    }
}

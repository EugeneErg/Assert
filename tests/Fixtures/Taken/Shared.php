<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

/**
 * Its array and its object have the same rules.
 */
final class Shared
{
    public int $after = 0;

    public function __construct(public string $name, public ?int $count = null) {}
}

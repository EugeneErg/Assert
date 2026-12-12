<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

/**
 * A constructor that changes what it takes: the property is not set again after.
 */
final class Shout
{
    public function __construct(public string $name)
    {
        $this->name = strtoupper($name);
    }
}

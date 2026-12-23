<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

/**
 * Its constructor leaves a property with no value.
 */
final class Forgetful
{
    public string $filled;

    public string $forgotten; // @phpstan-ignore property.uninitialized (it is what is checked)

    public function __construct()
    {
        $this->filled = 'a';
    }
}

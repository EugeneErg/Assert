<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

/**
 * No constructor, and a property that needs a value.
 */
final class Loose
{
    public static int $made;

    public int $count; // @phpstan-ignore property.uninitialized (it is what is checked)
}

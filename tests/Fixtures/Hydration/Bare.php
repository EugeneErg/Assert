<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Tests\Fixtures\Attributes\Line;

/**
 * No constructor: the properties are its own to fill.
 */
final class Bare
{
    public int $count = 0;

    public ?Line $line = null;

    public static int $shared = 0;

    // @phpstan-ignore missingType.property
    public $any;
}

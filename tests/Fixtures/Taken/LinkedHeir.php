<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

/**
 * With the constructor of its parent.
 */
final class LinkedHeir extends LinkedBase
{
    // @phpstan-ignore property.uninitialized
    public string $own;
}

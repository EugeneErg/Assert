<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableList;

/**
 * A collection of itself.
 *
 * @extends ImmutableList<int|Tree>
 */
final readonly class Tree extends ImmutableList
{
    protected const TYPE = [self::class, 'int'];
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableSet;

/**
 * @extends ImmutableSet<int>
 */
final readonly class Ids extends ImmutableSet
{
    protected const TYPE = 'int';
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableList;

/**
 * Two classes and a type: any of them.
 *
 * @extends ImmutableList<int|Member|Role>
 */
final readonly class Picks extends ImmutableList
{
    protected const TYPE = [Role::class, Member::class, 'int'];
}

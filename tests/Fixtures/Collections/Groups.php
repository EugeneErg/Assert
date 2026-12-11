<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableList;

/**
 * Collections inside a collection.
 *
 * @extends ImmutableList<Members>
 */
final readonly class Groups extends ImmutableList
{
    protected const TYPE = Members::class;
}

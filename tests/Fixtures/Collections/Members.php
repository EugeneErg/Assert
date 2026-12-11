<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<Member>
 */
final readonly class Members extends ImmutableList
{
    protected const TYPE = Member::class;
}

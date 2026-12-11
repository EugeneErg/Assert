<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<null|Member>
 */
final readonly class Seats extends ImmutableList
{
    protected const TYPE = [Member::class, 'null'];
}

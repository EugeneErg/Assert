<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<Card|Cash>
 */
final readonly class Purse extends ImmutableList
{
    protected const TYPE = [Card::class, Cash::class];
}

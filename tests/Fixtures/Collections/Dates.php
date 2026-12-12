<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use DateTimeImmutable;
use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<DateTimeImmutable>
 */
final readonly class Dates extends ImmutableList
{
    protected const TYPE = DateTimeImmutable::class;
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableList;
use DateTimeImmutable;

/**
 * Elements of a class of PHP: data cannot hold them, nothing is checked.
 *
 * @extends ImmutableList<DateTimeImmutable|int>
 */
final readonly class Anything extends ImmutableList
{
    protected const TYPE = [DateTimeImmutable::class, 'int'];
}

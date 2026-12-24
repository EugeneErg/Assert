<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<Twig>
 */
final readonly class Twigs extends ImmutableList
{
    protected const TYPE = Twig::class;
}

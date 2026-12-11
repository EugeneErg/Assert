<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableMap;

/**
 * Keys by an enum, values a float or a member.
 *
 * @extends ImmutableMap<Role, float|Member>
 */
final readonly class Scores extends ImmutableMap
{
    protected const KEY_TYPE = Role::class;
    protected const VALUE_TYPE = ['float', Member::class];
}

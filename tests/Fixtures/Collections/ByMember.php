<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableMap;

/**
 * Keys that data cannot hold: objects, made from what it holds.
 *
 * @extends ImmutableMap<Member, null|int|string>
 */
final readonly class ByMember extends ImmutableMap
{
    protected const KEY_TYPE = Member::class;
    protected const VALUE_TYPE = ['int', 'string', 'null'];
}

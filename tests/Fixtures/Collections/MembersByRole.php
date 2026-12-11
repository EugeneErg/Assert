<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Collections\ImmutableMap;

/**
 * @extends ImmutableMap<string, Member>
 */
final readonly class MembersByRole extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = Member::class;
}

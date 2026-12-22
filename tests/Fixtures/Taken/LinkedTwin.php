<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

/**
 * With the constructor of its parent: its next is still a Linked.
 */
final class LinkedTwin extends Linked
{
    public string $tag = '';
}

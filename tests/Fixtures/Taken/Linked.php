<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

/**
 * Its next is of its own class, in a child class too.
 */
class Linked
{
    public function __construct(public string $name, public ?self $next = null) {}
}

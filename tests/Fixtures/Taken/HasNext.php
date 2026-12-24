<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

/**
 * "self" of a trait is the class that uses it; since PHP 8.5 only here the type still says "self".
 */
trait HasNext
{
    public function __construct(public readonly string $name, public readonly ?self $next = null) {}
}

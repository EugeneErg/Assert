<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

abstract class LinkedBase
{
    public function __construct(public string $name, public ?self $next = null) {}
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

#[A\Keys(extra: false)]
abstract readonly class ClosedBase
{
    public function __construct(#[A\Length(1)] public string $name) {}
}

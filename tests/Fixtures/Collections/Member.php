<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use EugeneErg\Assert\Attributes as A;

final readonly class Member
{
    public function __construct(#[A\Length(1, 10)] public string $name) {}
}

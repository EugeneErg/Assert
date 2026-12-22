<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Cycles;

use EugeneErg\Assert\Attributes\NotBlank;

class Person
{
    public ?Friend $self = null;

    public function __construct(#[NotBlank] public string $name) {}
}

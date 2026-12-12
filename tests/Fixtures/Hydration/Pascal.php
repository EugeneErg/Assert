<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

#[A\Keys(A\KeyCase::Pascal)]
final readonly class Pascal
{
    public function __construct(public string $userName) {}
}

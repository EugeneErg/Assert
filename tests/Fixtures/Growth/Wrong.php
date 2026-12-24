<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use EugeneErg\Assert\Attributes\FromData;

final readonly class Wrong
{
    public function __construct(#[FromData] public int $id) {}
}

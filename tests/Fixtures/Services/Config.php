<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Services;

use EugeneErg\Assert\Attributes\Between;

final readonly class Config
{
    public function __construct(#[Between(1, 100)] public int $limit = 10)
    {
        ++Made::$count;
    }
}

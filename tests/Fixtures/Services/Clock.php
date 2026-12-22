<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Services;

final class Clock
{
    public function __construct()
    {
        ++Made::$count;
    }

    public function __invoke(): int
    {
        return 0;
    }
}

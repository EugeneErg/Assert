<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures;

final class Point
{
    public function __construct(
        public int $x,
        private int $hidden = 0,
    ) {}

    public function hidden(): int
    {
        return $this->hidden;
    }
}

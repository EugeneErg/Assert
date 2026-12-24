<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

final readonly class Circle extends Shape
{
    public function __construct(public int $radius) {}
}

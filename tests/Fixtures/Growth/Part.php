<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

final readonly class Part
{
    public function __construct(#[Outward] public int $size) {}
}

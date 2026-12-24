<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

final readonly class Stairs
{
    public function __construct(public int $limit, public Step $step) {}
}

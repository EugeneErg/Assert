<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Observed;

final readonly class Drawing
{
    public function __construct(public Circle|Square $shape) {}
}

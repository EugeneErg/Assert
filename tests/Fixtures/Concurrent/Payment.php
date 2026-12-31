<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Concurrent;

final readonly class Payment
{
    public function __construct(public Amount $net, public Amount $tax) {}
}

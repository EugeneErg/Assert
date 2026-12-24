<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

final readonly class Deal
{
    public function __construct(public Client|Seller $with) {}
}

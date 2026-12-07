<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Attributes;

final readonly class Shipment
{
    public function __construct(public Line $line) {}
}

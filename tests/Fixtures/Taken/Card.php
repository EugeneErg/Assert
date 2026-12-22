<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

final readonly class Card
{
    public function __construct(public string $number) {}
}

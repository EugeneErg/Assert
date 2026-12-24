<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

final readonly class Whole
{
    public function __construct(public Part|Other $part, public int $limit = 5) {}
}

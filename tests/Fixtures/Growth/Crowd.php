<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use EugeneErg\Assert\Attributes\Each;

final readonly class Crowd
{
    /**
     * @param list<mixed> $members
     */
    public function __construct(#[Each(new Counted())] public array $members) {}
}

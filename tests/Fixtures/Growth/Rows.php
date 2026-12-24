<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\Unique;

final readonly class Rows
{
    /**
     * @param list<Other> $rows
     */
    public function __construct(#[Each(Other::class)] #[Unique] public array $rows) {}
}

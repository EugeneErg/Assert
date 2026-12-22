<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Lookup;

use Override;
use Stringable;

final readonly class Identifier implements Stringable
{
    public function __construct(private string $id) {}

    #[Override]
    public function __toString(): string
    {
        return $this->id;
    }
}

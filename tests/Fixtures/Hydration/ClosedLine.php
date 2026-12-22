<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

#[A\Keys(extra: false)]
final class ClosedLine
{
    public static int $made = 0;

    public ?string $note = null;

    public function __construct(public string $theSku) {}
}

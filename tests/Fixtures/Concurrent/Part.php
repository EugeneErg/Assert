<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Concurrent;

use EugeneErg\Assert\Attributes\Positive;

final class Part
{
    #[Waits]
    public int $waits = 1;

    #[Positive]
    public int $size = 1;
}

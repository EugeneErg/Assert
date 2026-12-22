<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

final readonly class ClosedChild extends ClosedBase
{
    public function __construct(string $name, public string $more)
    {
        parent::__construct($name);
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

final class LinkedChild extends Linked
{
    public function __construct(public int $more, string $name = 'child', ?Linked $next = null, public self|Cash|null $sibling = null)
    {
        parent::__construct($name, $next);
    }
}

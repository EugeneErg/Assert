<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Cycles;

use EugeneErg\Assert\Attributes\NotBlank;

/**
 * Has a rule more than its parent.
 */
final class Friend extends Person
{
    public function __construct(string $name, #[NotBlank] public string $nick)
    {
        parent::__construct($name);
    }
}

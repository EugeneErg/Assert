<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Cycles;

use EugeneErg\Assert\Attributes\NotBlank;

/**
 * Used by one test alone: it counts the checks of the class.
 */
final class Row
{
    public function __construct(#[NotBlank] public string $name) {}
}

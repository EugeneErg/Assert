<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Compilation;

use EugeneErg\Assert\Context;

/**
 * A node of the data as the compiled code knows it: code for its value, for its {@see Context}
 * (built only when a rule that cannot be compiled needs it), and for whether it exists.
 *
 * @internal
 */
final readonly class Slot
{
    public function __construct(
        public string $value,
        public string $context,
        public string $defined,
    ) {}
}

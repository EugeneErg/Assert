<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Messages;

use EugeneErg\Assert\Violation;

/**
 * Turns a violation into text in a language.
 */
interface MessageFormatter
{
    public function format(Violation $violation, string $locale): string;
}

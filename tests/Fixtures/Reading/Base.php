<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use EugeneErg\Assert\Attributes\FromData;

/**
 * Its children are read by the method too: it makes what it is called on.
 */
class Base
{
    final private function __construct(public string $text) {}

    #[FromData]
    final public static function parse(string $text): static
    {
        return new static($text);
    }
}

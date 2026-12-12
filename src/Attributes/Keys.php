<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;

/**
 * How a class writes the keys of its properties in the data: #[Keys(KeyCase::Snake)] reads $userId from "user_id".
 * A property with #[From] keeps its own key.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Keys
{
    public function __construct(public KeyCase $case) {}
}

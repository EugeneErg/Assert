<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;

/**
 * The keys of a class in the data. How its properties are written there: #[Keys(KeyCase::Snake)] reads $userId from
 * "user_id"; a property with #[From] keeps its own key. And whether an array may hold keys of no property:
 * #[Keys(extra: false)] reports each as "foo must not exist". The classes inside tell it for themselves.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Keys
{
    public function __construct(public ?KeyCase $case = null, public bool $extra = true) {}
}

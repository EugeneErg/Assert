<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;

/**
 * The key of the data a property stands at, when it is not the name of the property: #[From('user_name')].
 * The checks of data and their messages use the key, Assert::hydrate() reads it and Assert::extract() writes it.
 * An object that is made already is checked by the names of its properties.
 * It wins over the case of #[Keys] on the class.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class From
{
    public function __construct(public int|string $key) {}
}

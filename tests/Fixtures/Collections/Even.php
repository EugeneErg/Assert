<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Collections;

use Closure;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\Type\CallbackType;
use EugeneErg\Collections\Type\Type;
use Override;

/**
 * A type no constant says.
 *
 * @extends ImmutableList<int>
 */
final readonly class Even extends ImmutableList
{
    #[Override]
    protected static function elementType(): Type
    {
        return new CallbackType(Closure::fromCallable(static fn(mixed $value): bool => \is_int($value) && $value % 2 === 0), 'an even number');
    }
}

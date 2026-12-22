<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

/**
 * Nothing is built of it, so its readonly property is asked for.
 */
abstract class Base
{
    // @phpstan-ignore property.uninitializedReadonly
    public readonly string $slug;
}

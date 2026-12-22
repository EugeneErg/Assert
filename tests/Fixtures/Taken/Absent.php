<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

/**
 * A type names a class there is not.
 */
final class Absent
{
    public function __construct(public Missing|Cash|string $of) {} // @phpstan-ignore class.notFound, class.notFound
}

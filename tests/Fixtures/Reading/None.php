<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use EugeneErg\Assert\Attributes\Each;

/**
 * None of these.
 */
final class None extends Filter
{
    /**
     * @param list<Filter> $of
     */
    public function __construct(#[Each(Filter::class)] public readonly array $of) {}
}

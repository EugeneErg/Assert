<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

/**
 * What {@see Assert::inspect()} tells about data with promises.
 */
final readonly class Inspection
{
    /**
     * @param list<Violation> $violations what is wrong whatever the promised objects are
     * @param list<Unchecked> $unchecked  what only the objects themselves, or a database, could tell
     */
    public function __construct(public array $violations, public array $unchecked) {}
}

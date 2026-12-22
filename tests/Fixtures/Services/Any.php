<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Services;

use Closure;

/**
 * A constructor of any number of arguments: nothing is built of data for it.
 */
final class Any
{
    /** @var array<array-key, Closure(): void> */
    public array $handlers;

    /**
     * @param Closure(): void ...$handlers
     */
    public function __construct(Closure ...$handlers)
    {
        $this->handlers = $handlers;
    }
}

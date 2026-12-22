<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Promises;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use Override;
use EugeneErg\Assert\Violation;

/**
 * A rule as {@see Inspector} checks it.
 *
 * @internal
 */
final readonly class Step extends Rule
{
    /**
     * @param Closure(Context, bool): list<Violation> $check
     */
    public function __construct(private Closure $check) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        return ($this->check)($context, $negated);
    }
}

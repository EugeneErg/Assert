<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * A rule of the programmer: holds when the function given does.
 */
final readonly class CountedRule extends Rule
{
    /**
     * @param Closure(mixed): bool $test
     */
    public function __construct(private Closure $test) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        return ($this->test)($context->value) !== $negated ? [] : [Violation::of('counted', $context->path, (new Message('be counted'))->about('value', $negated))];
    }
}

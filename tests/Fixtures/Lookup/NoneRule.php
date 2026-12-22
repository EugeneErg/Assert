<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Lookup;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * A combinator of the programmer: decides by whether the rule inside has violations.
 */
final readonly class NoneRule extends Rule
{
    public function __construct(private Rule $rule) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        return ($this->rule->check($context) !== []) !== $negated
            ? []
            : [Violation::of('none', $context->path, (new Message('be none'))->about($context->label(), $negated))];
    }
}

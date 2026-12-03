<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use Override;

/**
 * If the condition holds, $then must hold; otherwise $else must hold (when given).
 *
 * The condition is never negated. Negated, the rule reads "the condition holds and $then does not"
 * (or, with $else, "otherwise $else does not"); without $else, a failed condition is then reported.
 */
final readonly class When extends Rule
{
    public function __construct(
        public Rule $condition,
        public Rule $then,
        public ?Rule $else = null,
    ) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $failures = $this->condition->check($context);

        if ($failures === []) {
            return $this->then->check($context, $negated);
        }

        if ($this->else !== null) {
            return $this->else->check($context, $negated);
        }

        return $negated ? $failures : [];
    }
}

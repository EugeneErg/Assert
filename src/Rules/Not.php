<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use Override;

final readonly class Not extends Rule
{
    public function __construct(public Rule $rule) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        return $this->rule->check($context, !$negated);
    }
}

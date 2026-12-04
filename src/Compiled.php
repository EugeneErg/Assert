<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use EugeneErg\Assert\Compilation\Compiler;
use Override;

/**
 * A rule with its check written as plain PHP code: valid data pass many times faster.
 *
 * The code only answers whether the data pass; when they do not, the rule itself is asked for the violations,
 * so messages are exactly those of the rule. Build it once and reuse it: compiling takes longer than a check.
 */
final readonly class Compiled extends Rule
{
    /** @var Closure(Context): bool */
    private Closure $passes;

    public function __construct(public Rule $rule)
    {
        $this->passes = Compiler::closure($rule);
    }

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        return !$negated && ($this->passes)($context) ? [] : $this->rule->check($context, $negated);
    }
}

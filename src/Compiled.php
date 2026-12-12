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
    /** @var Closure(mixed, ?Context=): bool */
    private Closure $passes;

    public function __construct(public Rule $rule)
    {
        $this->passes = Compiler::closure($rule);
    }

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        return !$negated && ($this->passes)($context->value, $context) ? [] : $this->rule->check($context, $negated);
    }

    #[Override]
    protected function violationsOf(mixed $data): array
    {
        // no context for data that pass: most of the cost of a check
        return ($this->passes)($data) ? [] : $this->rule->violations($data);
    }

    /**
     * The check as a plain function, the fastest way to ask whether data pass:
     *
     *     $valid = Assert::compile($rule)->closure();
     *     $valid($data) || throw new InvalidArgumentException('...');
     *
     * @return Closure(mixed): bool
     */
    public function closure(): Closure
    {
        return $this->passes;
    }
}

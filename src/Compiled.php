<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Calls;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Lookup\Questions;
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

    /** whether the code asks a question of known(): the rule asks it once about all the data, the code of each value */
    private bool $asks;

    /** whether the code calls the rules of a class, which may meet an object twice */
    private bool $walks;

    public function __construct(public Rule $rule)
    {
        [$code, $objects] = Compiler::compile($rule);
        $this->passes = Compiler::evaluate($code, $objects);
        $calls = Calls::of($objects);
        $this->walks = $calls->classes;
        $this->asks = array_filter($calls->objects, static fn(mixed $object): bool => $object instanceof Rule && Questions::in($object)->asked()) !== [];
    }

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $passes = !$negated && ($this->walks
            ? Walk::quietly(fn(): bool => ($this->passes)($context->value, $context))
            : ($this->passes)($context->value, $context));

        return $passes ? [] : $this->rule->check($context, $negated);
    }

    #[Override]
    protected function violationsOf(mixed $data): array
    {
        // no context for data that pass: most of the cost of a check
        return !$this->asks && $this->closure()($data) ? [] : $this->rule->violationsOf($data);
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
        return $this->walks
            ? fn(mixed $data): bool => Walk::apart(fn(): bool => ($this->passes)($data))
            : $this->passes;
    }
}

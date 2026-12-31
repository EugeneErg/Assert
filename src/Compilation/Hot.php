<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Compilation;

use Closure;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Violation;
use WeakMap;

/**
 * Compiles a rule once it has been checked often enough for the code to pay for itself: compiling takes about as long
 * as that many checks, whatever the rule, so a rule checked a few times is never compiled, and one checked for every
 * row of a table is soon.
 *
 * What fails the code is checked by the rule again, for the violations. So a rule that calls code of the programmer, a
 * callback or a rule of their own, is left as it is: that code may remember what it has seen, or ask a database.
 *
 * @internal
 */
final class Hot
{
    /** how many checks compiling costs, see benchmarks/hydrate.php */
    public const int CHECKS = 40;

    /** @var null|WeakMap<Rule, (Closure(mixed, Context): bool)|false|int> the checks of each rule so far, its code, or false for one left as it is */
    private static ?WeakMap $rules = null;

    /** at how many levels, one inside another, what code does not pass is checked by code further down */
    private const int LEVELS = 8;

    /** whether code runs now that needs no violations, only whether there are any */
    private bool $asking = false;

    /** inside how many levels that did not pass their code the rules are checked now */
    private int $failed = 0;

    /**
     * The violations of the node: by the code of the rule, once there is one, and by the rule for what does not pass.
     *
     * Data may be deep, a tree in a request: checked by code and then by the rule at each level, what is at the bottom
     * would be checked twice as many times at each next one. So while code only asks whether data pass, what fails
     * the code inside is not checked again; and far enough inside what has failed there is only the rule.
     *
     * @return list<Violation>
     */
    public function check(Rule $rule, Context $node): array
    {
        $code = $this->failed < self::LEVELS ? self::code($rule) : null;

        if ($code === null) {
            return $rule->check($node);
        }

        if ($code($node->value, $node)) {
            return [];
        }

        if ($this->asking) {
            return [Violation::of(Violation::INVALID, $node->path, (new Message('be valid'))->about($node->label()))];
        }

        ++$this->failed;

        try {
            return $rule->check($node);
        } finally {
            --$this->failed;
        }
    }

    /**
     * Whether the violations are not asked for now, only whether there are any.
     */
    public function isAsking(): bool
    {
        return $this->asking;
    }

    /**
     * The code that tells whether data pass the rule; null while the rule is quicker to check as it is.
     *
     * @return null|(Closure(mixed, Context): bool)
     */
    public static function code(Rule $rule): ?Closure
    {
        /** @var WeakMap<Rule, (Closure(mixed, Context): bool)|false|int> $rules */
        $rules = self::$rules ??= new WeakMap();
        $known = $rules[$rule] ?? 0;

        if (!\is_int($known)) {
            return $known === false ? null : $known;
        }

        if ($known < self::CHECKS) {
            $rules[$rule] = $known + 1;

            return null;
        }

        [$code, $objects] = Compiler::compile($rule);
        $calls = Calls::of($objects);

        if (!self::known($calls->objects)) {
            $rules[$rule] = false;

            return null;
        }

        $passes = Compiler::evaluate($code, $objects);

        return $rules[$rule] = $calls->classes
            ? static fn(mixed $value, Context $context): bool => $context->session->hot()->ask(static fn(): bool => $passes($value, $context), $context->session->walk())
            : $passes;
    }

    /**
     * Runs code that needs no violations.
     *
     * @param Closure(): bool $passes
     */
    private function ask(Closure $passes, Walk $walk): bool
    {
        $outer = $this->asking;
        $this->asking = true;

        try {
            return $walk->quietly($passes);
        } finally {
            $this->asking = $outer;
        }
    }

    /**
     * Whether what the code calls is all of this library: called twice, it answers the same.
     *
     * @param list<mixed> $objects
     */
    private static function known(array $objects): bool
    {
        foreach ($objects as $object) {
            $known = match (true) {
                $object instanceof Predicate => Builtins::has($object) && Builtins::callbackOf($object) === null,
                // the rule for the keys is among the objects too
                $object instanceof EachKey, $object instanceof Keys => true,
                default => !$object instanceof Rule && !$object instanceof Closure,
            };

            if (!$known) {
                return false;
            }
        }

        return true;
    }
}

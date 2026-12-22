<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Lookup;

use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Rules\Known;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use WeakMap;

/**
 * The questions of Assert::known() in a rule that may wait for the rest of the data, and the classes in it, whose
 * rules may have some. Found once for each rule.
 *
 * @internal
 */
final class Questions
{
    /** @var null|WeakMap<Rule, self> */
    private static ?WeakMap $all = null;

    /**
     * @param list<Known|Nested> $rules
     */
    private function __construct(public readonly array $rules) {}

    public static function in(Rule $rule): self
    {
        /** @var WeakMap<Rule, self> $all */
        $all = self::$all ??= new WeakMap();

        return $all[$rule] ??= new self(self::find($rule));
    }

    /**
     * Whether the rule asks anything itself; what the classes in it ask is not told.
     */
    public function asked(): bool
    {
        return array_filter($this->rules, static fn(Rule $rule): bool => $rule instanceof Known) !== [];
    }

    /**
     * @return list<Known|Nested>
     */
    private static function find(Rule $rule): array
    {
        return $rule instanceof Known || $rule instanceof Nested
            ? [$rule]
            : array_merge(...array_map(self::find(...), self::inside($rule)));
    }

    /**
     * The rules inside a rule whose violations it passes on as they are.
     *
     * @return list<Rule>
     */
    private static function inside(Rule $rule): array
    {
        return match (true) {
            $rule instanceof AllOf, $rule instanceof AnyOf => $rule->rules,
            // the next rule is checked when the one before holds: only the last may wait
            $rule instanceof Sequence, $rule instanceof Chain => \array_slice($rule->rules, -1),
            $rule instanceof Not, $rule instanceof Each, $rule instanceof EachKey, $rule instanceof Compiled => [$rule->rule],
            // the condition chooses the branch: it has to be known
            $rule instanceof When => $rule->else === null ? [$rule->then] : [$rule->then, $rule->else],
            default => [],
        };
    }
}

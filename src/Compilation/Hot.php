<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Compilation;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Predicate;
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

    /** @var null|WeakMap<Rule, (Closure(mixed, ?Context=): bool)|false|int> the checks of each rule so far, its code, or false for one left as it is */
    private static ?WeakMap $rules = null;

    /**
     * The code that tells whether data pass the rule; null while the rule is quicker to check as it is.
     *
     * @return null|(Closure(mixed, ?Context=): bool)
     */
    public static function code(Rule $rule): ?Closure
    {
        /** @var WeakMap<Rule, (Closure(mixed, ?Context=): bool)|false|int> $rules */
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
        $rules[$rule] = self::known($objects) ? Compiler::evaluate($code, $objects) : false;

        return $rules[$rule] === false ? null : $rules[$rule];
    }

    /**
     * Whether what the code calls is all of this library: called twice, it answers the same.
     *
     * @param array<int, mixed> $objects
     */
    private static function known(array $objects): bool
    {
        foreach ($objects as $object) {
            $known = match (true) {
                $object instanceof Predicate => Builtins::has($object) && Builtins::callbackOf($object) === null,
                $object instanceof EachKey => self::known(Compiler::compile($object->rule)[1]),
                // the rules inside a class that holds itself are those written already
                $object instanceof Nested, $object instanceof Keys => true,
                default => !$object instanceof Rule && !$object instanceof Closure,
            };

            if (!$known) {
                return false;
            }
        }

        return true;
    }
}

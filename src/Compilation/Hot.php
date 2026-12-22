<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Compilation;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use WeakMap;

/**
 * Compiles a rule once it has been checked often enough for the code to pay for itself: compiling takes about as long
 * as that many checks, whatever the rule, so a rule checked a few times is never compiled, and one checked for every
 * row of a table is soon.
 *
 * @internal
 */
final class Hot
{
    /** how many checks compiling costs, see benchmarks/hydrate.php */
    public const int CHECKS = 40;

    /** @var null|WeakMap<Rule, (Closure(mixed, ?Context=): bool)|int> the checks of each rule so far, or its code */
    private static ?WeakMap $rules = null;

    /**
     * The code that tells whether data pass the rule; null while the rule is quicker to check as it is.
     *
     * @return null|(Closure(mixed, ?Context=): bool)
     */
    public static function code(Rule $rule): ?Closure
    {
        /** @var WeakMap<Rule, (Closure(mixed, ?Context=): bool)|int> $rules */
        $rules = self::$rules ??= new WeakMap();
        $known = $rules[$rule] ?? 0;

        if ($known instanceof Closure) {
            return $known;
        }

        if ($known < self::CHECKS) {
            $rules[$rule] = $known + 1;

            return null;
        }

        return $rules[$rule] = Compiler::closure($rule);
    }
}

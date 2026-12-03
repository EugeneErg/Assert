<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use Closure;
use EugeneErg\Assert\Violation;

/**
 * Conjunction and disjunction over deferred checks.
 *
 * @internal
 */
final class Logic
{
    /**
     * Every check must pass; violations of all failed checks are reported.
     *
     * @param iterable<Closure(): list<Violation>> $checks
     *
     * @return list<Violation>
     */
    public static function all(iterable $checks): array
    {
        $violations = [];

        foreach ($checks as $check) {
            $violations = [...$violations, ...$check()];
        }

        return $violations;
    }

    /**
     * At least one check must pass; stops at the first that does.
     *
     * @param iterable<Closure(): list<Violation>> $checks
     *
     * @return null|list<non-empty-list<Violation>> null when a check passed, otherwise the violations of each check
     */
    public static function any(iterable $checks): ?array
    {
        $alternatives = [];

        foreach ($checks as $check) {
            $violations = $check();

            if ($violations === []) {
                return null;
            }

            $alternatives[] = $violations;
        }

        return $alternatives;
    }
}

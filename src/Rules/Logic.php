<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;

/**
 * Conjunction and disjunction over rules, each checked in its own node of the data.
 *
 * @internal
 */
final class Logic
{
    /**
     * Every check must pass; violations of all failed checks are reported.
     *
     * @param iterable<array{Rule, Context}> $checks
     *
     * @return list<Violation>
     */
    public static function all(iterable $checks, bool $negated): array
    {
        $violations = [];

        foreach ($checks as [$rule, $context]) {
            foreach ($rule->check($context, $negated) as $violation) {
                $violations[] = $violation;
            }
        }

        return $violations;
    }

    /**
     * At least one check must pass; stops at the first that does.
     *
     * @param iterable<array{Rule, Context}> $checks
     *
     * @return null|list<non-empty-list<Violation>> null when a check passed, otherwise the violations of each check
     */
    public static function any(iterable $checks, bool $negated): ?array
    {
        $alternatives = [];

        foreach ($checks as [$rule, $context]) {
            $violations = $rule->check($context, $negated);

            if ($violations === []) {
                return null;
            }

            $alternatives[] = $violations;
        }

        return $alternatives;
    }

    /**
     * @param list<Rule> $rules
     *
     * @return list<array{Rule, Context}>
     */
    public static function in(array $rules, Context $context): array
    {
        $checks = [];

        foreach ($rules as $rule) {
            $checks[] = [$rule, $context];
        }

        return $checks;
    }
}

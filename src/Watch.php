<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;

/**
 * Whom {@see Assert::observe()} has set. Apart from the rules, which are readonly.
 *
 * @internal
 */
final class Watch
{
    public static ?Observer $observer = null;

    /** whether a check is being told of now */
    private static bool $within = false;

    /**
     * The violations the check finds, and the observer told of them. What is checked within is a part of this check:
     * it is not told apart, or its time would count twice.
     *
     * @param Closure(mixed): list<Violation> $violationsOf
     *
     * @return list<Violation>
     */
    public static function over(Observer $observer, Rule $rule, mixed $data, Closure $violationsOf): array
    {
        if (self::$within) {
            return $violationsOf($data);
        }

        self::$within = true;

        try {
            $start = hrtime(true);
            $violations = $violationsOf($data);
            $observer->checked(new Check($rule, $data, $violations, (hrtime(true) - $start) / 1e6));
        } finally {
            self::$within = false;
        }

        return $violations;
    }
}

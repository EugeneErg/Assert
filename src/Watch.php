<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use Fiber;
use WeakMap;

/**
 * Whom {@see Assert::observe()} has set, and what is being told now. Apart from the rules, which are readonly.
 *
 * @internal
 */
final class Watch
{
    public static ?self $current = null;

    /** @var WeakMap<object, Rule> the rule a check is being told of by, in each fiber; outside of any, this stands for one */
    private WeakMap $within;

    private function __construct(private readonly Observer $observer)
    {
        /** @var WeakMap<object, Rule> $within */
        $within = new WeakMap();
        $this->within = $within;
    }

    /**
     * @return null|Observer the one before
     */
    public static function by(?Observer $observer): ?Observer
    {
        $before = self::$current?->observer;
        self::$current = $observer === null ? null : new self($observer);

        return $before;
    }

    /**
     * The violations the check finds, and the observer told of them. What is checked within is a part of this check:
     * it is not told apart, or its time would count twice.
     *
     * @param Closure(mixed): list<Violation> $violationsOf
     *
     * @return list<Violation>
     */
    public function over(Rule $rule, mixed $data, Closure $violationsOf): array
    {
        $fiber = Fiber::getCurrent() ?? $this;

        if (isset($this->within[$fiber])) {
            return $violationsOf($data);
        }

        $this->within[$fiber] = $rule;

        try {
            $start = hrtime(true);
            $violations = $violationsOf($data);
            $this->observer->checked(new Check($rule, $data, $violations, (hrtime(true) - $start) / 1e6));
        } finally {
            unset($this->within[$fiber]);
        }

        return $violations;
    }
}

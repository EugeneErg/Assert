<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use EugeneErg\Assert\Lookup\Run;
use Throwable;

/**
 * A reusable, immutable validation rule.
 *
 * Build rules with the {@see Assert} factory, then run them against any data:
 * the same rule object can be applied to many values.
 */
abstract readonly class Rule
{
    /**
     * Evaluates the rule in the given context.
     *
     * @param bool $negated whether the rule is checked as "must not"
     *
     * @return list<Violation> an empty list when the rule holds
     */
    abstract public function check(Context $context, bool $negated = false): array;

    /**
     * @return list<Violation>
     */
    final public function violations(mixed $data = null): array
    {
        return Watch::$observer === null ? $this->violationsOf($data) : Watch::over(Watch::$observer, $this, $data, $this->violationsOf(...));
    }

    final public function validate(mixed $data = null): bool
    {
        return (Watch::$observer === null ? $this->violationsOf($data) : Watch::over(Watch::$observer, $this, $data, $this->violationsOf(...))) === [];
    }

    /**
     * Throws when the rule does not hold: a ValidationException with the violations, its message given or made
     * of them; or the exception a closure makes of the violations.
     *
     *     $rule->assert($data, static fn(array $violations): OrderRejected => new OrderRejected($violations));
     *
     * @template T of Throwable = ValidationException
     *
     * @param null|(Closure(non-empty-list<Violation>): T)|string $message
     *
     * @throws T
     */
    final public function assert(mixed $data = null, Closure|string|null $message = null): void
    {
        $violations = $this->violations($data);

        if ($violations === []) {
            return;
        }

        if ($message instanceof Closure) {
            throw $message($violations);
        }

        // without a closure, T is its default: ValidationException
        throw new ValidationException($violations, $message); // @phpstan-ignore missingType.checkedException
    }

    /**
     * The violations of data at the root; a rule with a quicker way to tell data that pass overrides it.
     *
     * @return list<Violation>
     */
    protected function violationsOf(mixed $data): array
    {
        return Run::of($this, $data);
    }
}

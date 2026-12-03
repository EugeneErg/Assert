<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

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
        return $this->check(Context::root($data));
    }

    final public function validate(mixed $data = null): bool
    {
        return $this->violations($data) === [];
    }

    /**
     * @throws ValidationException
     */
    final public function assert(mixed $data = null, ?string $message = null): void
    {
        $violations = $this->violations($data);

        if ($violations !== []) {
            throw new ValidationException($violations, $message);
        }
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

/**
 * One failed expectation: what failed (code), where (path) and why (message).
 */
final readonly class Violation
{
    /** At least one of the alternatives had to hold. */
    public const string ANY = 'any';

    /** An iterable had to contain a matching element. */
    public const string SOME = 'some';

    /** An operand cannot be checked by the rule at all: wrong type, unknown class, broken pattern. Never negated. */
    public const string INVALID = 'invalid';

    /**
     * @param list<int|string>     $path         path of the checked value inside the data; empty for the root or a literal
     * @param array<string, mixed> $parameters   operand values and options of the rule
     * @param list<list<self>>     $alternatives for {@see self::ANY}: the failed alternatives, each as its own violations
     */
    public function __construct(
        public string $code,
        public array $path,
        public string $message,
        public array $parameters = [],
        public bool $negated = false,
        public array $alternatives = [],
    ) {}

    /**
     * @param list<non-empty-list<self>> $alternatives
     */
    public static function anyOf(array $alternatives): self
    {
        $messages = array_map(
            static fn(array $violations): string => implode(' and ', array_map(
                static fn(self $violation): string => $violation->message,
                $violations,
            )),
            $alternatives,
        );

        return new self(self::ANY, [], implode(' or ', $messages), alternatives: $alternatives);
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Violation;

/**
 * Compares violations by what they report (code, path, message, parameters, negation, alternatives),
 * leaving their templates to the tests of messages.
 */
trait ViolationAssertions
{
    /**
     * @param list<Violation> $expected
     * @param list<Violation> $actual
     */
    protected static function assertViolations(array $expected, array $actual): void
    {
        self::assertSame(self::reported($expected), self::reported($actual));
    }

    /**
     * @param list<Violation> $violations
     *
     * @return list<array<string, mixed>>
     */
    private static function reported(array $violations): array
    {
        return array_map(static fn(Violation $violation): array => [
            'code' => $violation->code,
            'path' => $violation->path,
            'message' => $violation->message,
            'parameters' => $violation->parameters,
            'negated' => $violation->negated,
            'alternatives' => array_map(self::reported(...), $violation->alternatives),
        ], $violations);
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Generator;

/**
 * Checks that a rule compiled to PHP code passes and fails the same data as the rule, negated or not.
 */
trait CompiledAssertions
{
    /**
     * @param list<string> $expected the messages of the rule for the data
     */
    private static function assertCompiledAgrees(Rule $rule, mixed $data, array $expected): void
    {
        if ($data instanceof Generator) {
            return; // a generator runs once
        }

        self::assertSame(
            $expected,
            array_map(static fn(Violation $violation): string => $violation->message, Assert::compile($rule)->violations($data)),
            'compiled',
        );

        // the code alone, without the rule to fall back on
        self::assertSame($expected === [], Compiler::closure($rule)(Context::root($data)), 'compiled code');

        $negated = Assert::not($rule);
        self::assertSame($negated->validate($data), Compiler::closure($negated)(Context::root($data)), 'compiled code, negated');
    }
}

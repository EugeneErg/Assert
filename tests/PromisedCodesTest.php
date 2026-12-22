<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Rules\Predicate;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionParameter;

/**
 * Translations key on the codes of violations and fill the placeholders of their templates, and no tool that compares
 * signatures sees either. The list is what docs/api.md promises: a line is added with a rule, and changed or removed
 * in a major version only.
 *
 * @internal
 */
#[CoversNothing]
final class PromisedCodesTest extends TestCase
{
    private const string PROMISED = __DIR__ . '/Fixtures/promised-codes.txt';

    /**
     * @throws ReflectionException
     */
    public function testCodesAndPlaceholders(): void
    {
        $lines = [];

        foreach ((new ReflectionClass(Assert::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ((string) $method->getReturnType() === Predicate::class) {
                $lines[] = self::line($method);
            }
        }

        sort($lines);

        self::assertStringEqualsFile(self::PROMISED, implode("\n", $lines) . "\n");
    }

    /**
     * The method, its code and the placeholders: "between(): between {from} {to}".
     *
     * @throws ReflectionException
     */
    private static function line(ReflectionMethod $method): string
    {
        $required = \array_slice($method->getParameters(), 0, $method->getNumberOfRequiredParameters());
        $rule = $method->invokeArgs(null, array_map(self::argument(...), $required));
        self::assertInstanceOf(Predicate::class, $rule);
        preg_match_all('/{\w+}/', $rule->expectation, $placeholders);

        return implode(' ', [$method->getName() . '():', $rule->code, ...array_unique($placeholders[0])]);
    }

    private static function argument(ReflectionParameter $parameter): mixed
    {
        return match ($parameter->getName()) {
            'subject' => Assert::value(),
            'type' => 'int',
            'class' => self::class,
            'types', 'extensions', 'choices' => ['a'],
            'test' => Closure::fromCallable('is_int'),
            default => 'a',
        };
    }
}

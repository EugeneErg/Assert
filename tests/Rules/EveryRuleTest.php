<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Rules;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Promises\Inspector;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Tests\Fixtures\Services\Config;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionParameter;

/**
 * What goes over a tree of rules knows each rule of the library: a new one is not taken for one of the programmer.
 *
 * @internal
 */
#[CoversClass(Questions::class)]
#[CoversClass(Inspector::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class EveryRuleTest extends TestCase
{
    /**
     * @param class-string<Rule> $class
     *
     * @throws ReflectionException
     */
    #[DataProvider('provideACombinatorIsKnownCases')]
    public function testACombinatorIsKnown(string $class): void
    {
        $rule = self::made($class, Assert::known(Assert::value(), static fn(array $values): array => $values));

        self::assertTrue(Questions::in($rule)->asked(), 'the question inside waits');

        $violations = (new ReflectionMethod(Inspector::class, 'write'))->invoke(new Inspector(), $rule);
        self::assertInstanceOf(Rule::class, $violations);

        foreach ([new Promise(Config::class), [new Promise(Config::class)]] as $data) {
            self::assertNotContains($class, array_map(static fn(Violation $violation): string => $violation->code, $violations->check(Context::root($data))), 'it is not a rule of the programmer');
        }
    }

    /**
     * @return iterable<string, array{class-string<Rule>}>
     */
    public static function provideACombinatorIsKnownCases(): iterable
    {
        $files = glob(__DIR__ . '/../../src/Rules/*.php');

        foreach ($files === false ? [] : $files as $file) {
            $class = 'EugeneErg\Assert\Rules\\' . basename($file, '.php');

            if (is_subclass_of($class, Rule::class) && array_filter((new ReflectionClass($class))->getConstructor()?->getParameters() ?? [], self::isRule(...)) !== []) {
                yield basename($file, '.php') => [$class];
            }
        }
    }

    private static function isRule(ReflectionParameter $parameter): bool
    {
        return ltrim((string) $parameter->getType(), '?') === Rule::class;
    }

    /**
     * @param class-string<Rule> $class
     *
     * @throws ReflectionException
     */
    private static function made(string $class, Rule $inside): Rule
    {
        $arguments = [];

        foreach ((new ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            if (self::isRule($parameter)) {
                $arguments[] = $inside;
            } elseif ((string) $parameter->getType() === Ref::class) {
                $arguments[] = Assert::value();
            }
        }

        return new $class(...$arguments);
    }
}

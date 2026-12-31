<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Rules;

use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Rules\Known;
use EugeneErg\Assert\Rules\Makes;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Predicate;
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
#[CoversClass(Inward::class)]
#[CoversClass(Compiler::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class EveryRuleTest extends TestCase
{
    /** what the compiler leaves to the rule itself: a question waits, a method of yours is called, and keys are nodes */
    private const array ASKED = [EachKey::class, Known::class, Makes::class];

    /**
     * @param class-string<Rule> $class
     *
     * @throws ReflectionException
     */
    #[DataProvider('provideARuleIsKnownCases')]
    public function testACombinatorPassesTheQuestionOn(string $class): void
    {
        $asks = $class === Known::class || array_filter(self::parameters($class), self::isRule(...)) !== [];

        self::assertSame($asks, Questions::in(self::made($class))->asked(), 'the question inside waits');
    }

    /**
     * @param class-string<Rule> $class
     *
     * @throws ReflectionException
     */
    #[DataProvider('provideARuleIsKnownCases')]
    public function testTheInspectorKnowsIt(string $class): void
    {
        $violations = (new ReflectionMethod(Inspector::class, 'write'))->invoke(new Inspector(), self::made($class));
        self::assertInstanceOf(Rule::class, $violations);

        foreach ([new Promise(Config::class), [new Promise(Config::class)]] as $data) {
            self::assertNotContains($class, array_map(static fn(Violation $violation): string => $violation->code, $violations->check(Context::root($data))), 'it is not a rule of the programmer');
        }
    }

    /**
     * It reads the value it is given and nothing around it, so what a class of a union tells of a value is kept.
     *
     * @param class-string<Rule> $class
     *
     * @throws ReflectionException
     */
    #[DataProvider('provideARuleIsKnownCases')]
    public function testItIsKnownToLookInside(string $class): void
    {
        self::assertTrue((new ReflectionMethod(Inward::class, 'isInside'))->invoke((new ReflectionClass(Inward::class))->newInstanceWithoutConstructor(), self::made($class), 0));
    }

    /**
     * @param class-string<Rule> $class
     *
     * @throws ReflectionException
     */
    #[DataProvider('provideARuleIsKnownCases')]
    public function testItIsWrittenAsCode(string $class): void
    {
        [$code, $objects] = Compiler::compile(self::made($class));
        $asked = array_filter($objects, static fn(mixed $object, int $number): bool => $object instanceof $class && str_contains($code, "if (\$o[{$number}]->check("), ARRAY_FILTER_USE_BOTH);

        self::assertSame(\in_array($class, self::ASKED, true), $asked !== []);
    }

    /**
     * @return iterable<string, array{class-string<Rule>}>
     */
    public static function provideARuleIsKnownCases(): iterable
    {
        $files = glob(__DIR__ . '/../../src/Rules/*.php');

        foreach ($files === false ? [] : $files as $file) {
            $class = 'EugeneErg\Assert\Rules\\' . basename($file, '.php');

            if (is_subclass_of($class, Rule::class) && !(new ReflectionClass($class))->isAbstract()) {
                yield basename($file, '.php') => [$class];
            }
        }
    }

    private static function isRule(ReflectionParameter $parameter): bool
    {
        return ltrim((string) $parameter->getType(), '?') === Rule::class;
    }

    /**
     * @param class-string $class
     *
     * @return array<ReflectionParameter>
     */
    private static function parameters(string $class): array
    {
        return (new ReflectionClass($class))->getConstructor()?->getParameters() ?? [];
    }

    /**
     * A rule of the class about the value: those that hold another hold a question.
     *
     * @param class-string<Rule> $class
     *
     * @throws ReflectionException a new class of rules takes something else: make it here
     */
    private static function made(string $class): Rule
    {
        $known = new Known(Assert::value(), static fn(array $values): array => $values, 'be known');

        return match ($class) {
            Known::class => $known,
            Keys::class => new Keys(Assert::value(), ['id']),
            Makes::class => new Makes(Assert::value(), static fn(): ?array => null),
            Nested::class => new Nested(Assert::value(), Config::class),
            Predicate::class => Assert::greaterThan(Assert::value(), 1),
            default => new $class(...array_map(
                static fn(ReflectionParameter $parameter): Ref|Rule => self::isRule($parameter) ? $known : Assert::value(),
                array_filter(self::parameters($class), static fn(ReflectionParameter $parameter): bool => self::isRule($parameter) || !$parameter->isOptional()),
            )),
        };
    }
}

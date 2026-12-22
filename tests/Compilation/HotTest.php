<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Compilation;

use Closure;
use DateTimeImmutable;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Between;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Category;
use EugeneErg\Assert\Tests\Fixtures\CountedRule;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Rules\Each;

/**
 * A class checked again and again is checked by compiled code, and nobody can tell but by the time.
 *
 * @internal
 */
#[CoversClass(Hot::class)]
#[CoversClass(Nested::class)]
#[CoversClass(Each::class)]
#[CoversClass(Compiler::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class HotTest extends TestCase
{
    public function testARuleIsCompiledOnceItPaysForItself(): void
    {
        $rule = Assert::isInt(Assert::value());
        $other = Assert::isInt(Assert::value());

        for ($check = 0; $check < Hot::CHECKS; ++$check) {
            self::assertNull(Hot::code($rule));
        }

        $code = Hot::code($rule);

        self::assertInstanceOf(Closure::class, $code);
        self::assertTrue($code(1));
        self::assertFalse($code('1'));
        self::assertSame($code, Hot::code($rule));
        self::assertNull(Hot::code($other), 'each rule has its own count');
    }

    public function testAClassIsCompiledWhenItsArraysAreCheckedOften(): void
    {
        $row = new class (1) {
            public function __construct(#[Between(1, 9)] public int $qty, public string $note = '') {}
        };
        $rule = Assert::attributes($row::class);

        for ($check = 0; $check < Hot::CHECKS; ++$check) {
            self::assertTrue($rule->validate($check % 2 === 0 ? ['qty' => 1] : $row));
        }

        self::assertInstanceOf(Closure::class, Hot::code(self::rules($rule)));
        self::assertTrue($rule->validate(['qty' => 9]));
        self::assertTrue($rule->validate($row));
        self::assertFalse($rule->validate(['qty' => 10]));
        self::assertFalse($rule->validate([]));
        self::assertFalse(Assert::not($rule)->validate(['qty' => 9]));
        self::assertTrue(Assert::not($rule)->validate(['qty' => 10]));
    }

    public function testANegatedCheckIsNotCounted(): void
    {
        $row = new class (1) {
            public function __construct(#[Between(1, 9)] public int $qty) {}
        };
        $rule = Assert::attributes($row::class);

        for ($check = 0; $check <= Hot::CHECKS; ++$check) {
            self::assertFalse(Assert::not($rule)->validate(['qty' => 1]));
        }

        self::assertNull(Hot::code(self::rules($rule)));
    }

    public function testTheViolationsOfARowAreTheSameFarDownTheList(): void
    {
        $row = new class (1) {
            public function __construct(#[Between(1, 9)] public int $qty) {}
        };
        $rows = array_fill(0, 2 * Hot::CHECKS, ['qty' => 1]);
        $rows[0] = $rows[2 * Hot::CHECKS - 1] = ['qty' => 10];

        $violations = Assert::each(Assert::ref('rows'), Assert::attributes($row::class))->violations(['rows' => $rows]);

        self::assertSame(
            ['rows[0].qty must be greater than or equal to 1 and less than or equal to 9', 'rows[79].qty must be greater than or equal to 1 and less than or equal to 9'],
            array_map(static fn(Violation $violation): string => $violation->message, $violations),
        );
    }

    public function testAnAnonymousClassInsideCompiledCodeIsAskedByItsRule(): void
    {
        $row = new class (1) {
            public function __construct(#[Between(1, 9)] public int $qty) {}
        };
        $compiled = Assert::compile(Assert::attributes($row::class));

        self::assertTrue($compiled->validate(['qty' => 1]));
        self::assertTrue($compiled->validate($row));
        self::assertFalse($compiled->validate(['qty' => 10]));
        self::assertFalse($compiled->validate(1));
    }

    public function testALongListIsCheckedByCodeAndTellsTheSame(): void
    {
        $element = Assert::isInt(Assert::value());
        $list = Assert::each(Assert::value(), $element);
        $data = array_fill(0, 2 * Hot::CHECKS, 1);

        self::assertTrue($list->validate($data));
        self::assertInstanceOf(Closure::class, Hot::code($element));

        $data[1] = $data['last'] = 'a';

        self::assertSame(
            ['[1] must be of type int, string given', 'last must be of type int, string given'],
            array_map(static fn(Violation $violation): string => $violation->message, $list->violations($data)),
        );
    }

    public function testAListIsNotCountedNegated(): void
    {
        $element = Assert::isInt(Assert::value());

        self::assertFalse(Assert::not(Assert::some(Assert::value(), $element))->validate(array_fill(0, Hot::CHECKS + 1, 1)));
        self::assertNull(Hot::code($element));
    }

    /**
     * @param Closure(Closure(mixed): bool): Rule $rule of a callback
     */
    #[DataProvider('provideACallbackIsCalledOnceForEachValueCases')]
    public function testACallbackIsCalledOnceForEachValue(Closure $rule, mixed $value): void
    {
        $calls = 0;
        $counted = $rule(static function (mixed $value) use (&$calls): bool {
            ++$calls;

            return false;
        });

        for ($check = 1; $check <= Hot::CHECKS + 2; ++$check) {
            self::assertNull(Hot::code($counted));
            self::assertFalse($counted->validate($value));
            self::assertSame($check, $calls);
        }
    }

    /**
     * @return iterable<string, array{Closure(Closure(mixed): bool): Rule, mixed}>
     */
    public static function provideACallbackIsCalledOnceForEachValueCases(): iterable
    {
        yield 'a callback' => [static fn(Closure $test): Rule => Assert::callback(Assert::value(), $test), 1];

        yield 'after other rules' => [static fn(Closure $test): Rule => Assert::all(Assert::isInt(Assert::value()), Assert::callback(Assert::value(), $test)), 1];

        yield 'about the keys' => [static fn(Closure $test): Rule => Assert::eachKey(Assert::value(), Assert::callback(Assert::value(), $test)), ['a' => 1]];

        yield 'a predicate of their own' => [static fn(Closure $test): Rule => new Predicate('own', ['value' => Assert::value()], static fn(Operands $operands): bool => $test($operands->value('value')) === true, 'be own'), 1];

        yield 'a rule of their own' => [static fn(Closure $test): Rule => new CountedRule($test), 1];
    }

    /**
     * What the compiler does not write is called from the code; of this library, it is compiled all the same.
     */
    #[DataProvider('provideRulesOfTheLibraryAreCompiledCases')]
    public function testRulesOfTheLibraryAreCompiled(Rule $rule): void
    {
        for ($check = 0; $check < Hot::CHECKS; ++$check) {
            Hot::code($rule);
        }

        self::assertInstanceOf(Closure::class, Hot::code($rule));
    }

    /**
     * @return iterable<string, array{Rule}>
     */
    public static function provideRulesOfTheLibraryAreCompiledCases(): iterable
    {
        yield 'keys of a map' => [Assert::eachKey(Assert::value(), Assert::isString(Assert::value()))];

        yield 'a comparison not strict' => [Assert::equal(Assert::value(), 1, strict: false)];

        yield 'the keys of an array' => [Assert::keys(Assert::value(), ['a'])];

        yield 'a class that holds itself' => [Assert::attributes(Category::class)];

        yield 'an object to compare with' => [Assert::greaterThan(Assert::value(), new DateTimeImmutable('2026-01-01'))];
    }

    private static function rules(Nested $nested): Rule
    {
        return $nested->rule() ?? self::fail('The class has rules.');
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Compilation;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Compilation\Calls;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Rules\Known;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Category;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Counted;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Link;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Made;
use EugeneErg\Assert\Tests\Fixtures\Lookup\Existing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Calls::class)]
#[CoversClass(Compiler::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class CallsTest extends TestCase
{
    public function testNoClass(): void
    {
        $calls = Calls::of([3 => 'a', 5 => 'b']);

        self::assertSame(['b', 'a'], $calls->objects);
        self::assertFalse($calls->classes);
    }

    public function testAClassThatHoldsItself(): void
    {
        $calls = Calls::of([Assert::attributes(Category::class)]);

        self::assertSame([], $calls->objects);
        self::assertTrue($calls->classes);
    }

    /**
     * After one class, another: what each calls is found.
     */
    public function testWhatTheRulesOfClassesCall(): void
    {
        $named = new class ('a') {
            public function __construct(#[Counted] public string $name) {}
        };
        $owned = new class (1) {
            public function __construct(#[Existing('users')] public int $user) {}
        };

        $found = Calls::of([Assert::attributes($named::class), Assert::attributes($named::class), Assert::attributes($owned::class)])->objects;

        self::assertSame([Known::class, Closure::class], array_map(get_debug_type(...), $found));
    }

    /**
     * An object and an array of one class have rules of their own.
     */
    public function testTheRulesOfAnArrayToo(): void
    {
        $made = new class ('a') {
            public function __construct(#[Counted] private string $name) {}

            public function name(): string
            {
                return $this->name;
            }
        };

        self::assertCount(1, Calls::of([Assert::attributes($made::class)])->objects);
    }

    /**
     * The constructor takes a string for what is an object after it.
     */
    public function testTheRulesOfAnObjectToo(): void
    {
        $calls = Calls::of([Assert::attributes(Made::class)]);

        self::assertCount(1, $calls->objects);
    }

    /**
     * A class that holds itself is written once, not to the bound.
     */
    public function testTheCodeOfAClassThatHoldsItself(): void
    {
        [$code, $objects] = Compiler::compile(Assert::attributes(Link::class));

        self::assertCount(3, $objects);
        self::assertSame(1, substr_count($code, 'Checks::blank'));
    }

    public function testTheRuleForTheKeysOfAMap(): void
    {
        $rule = Assert::eachKey(Assert::value(), Assert::callback(Assert::value(), static fn(): bool => true, 'be a key'));

        self::assertCount(2, Calls::of([$rule])->objects);
    }

    /**
     * Each class by itself: none is written in the code of another.
     */
    public function testNoClassIsWrittenInPlace(): void
    {
        $rule = Assert::attributes(Link::class);

        self::assertSame([$rule], Compiler::called($rule));
    }

    /**
     * Written in each place, 2^30 of them.
     */
    public function testTheCodeOfClassesMetByManyWaysIsBound(): void
    {
        eval('namespace EugeneErg\Assert\Tests\Fixtures\Bound; final class Of0 { public function __construct(public int $id = 1) {} }');

        for ($level = 1; $level <= 30; ++$level) {
            $inside = 'Of' . ($level - 1);
            eval("namespace EugeneErg\\Assert\\Tests\\Fixtures\\Bound; final class Of{$level} { public function __construct(public {$inside} \$a, public {$inside} \$b) {} }");
        }

        /** @var class-string $class */
        $class = 'EugeneErg\Assert\Tests\Fixtures\Bound\Of30';
        [$code] = Compiler::compile(Assert::attributes($class));

        self::assertLessThan(40_000, \strlen($code));
    }

    /**
     * Code of the programmer in a class the code of another only calls: it is not asked twice.
     */
    public function testACallbackBehindAClassLeavesTheRuleAsItIs(): void
    {
        $named = new class ('a') {
            public function __construct(#[Counted] public string $name) {}
        };
        $rule = Assert::all(Assert::attributes($named::class));

        for ($check = 0; $check <= Hot::CHECKS; ++$check) {
            self::assertNull(Hot::code($rule));
        }

        self::assertNotInstanceOf(Closure::class, Hot::code($rule));
    }
}

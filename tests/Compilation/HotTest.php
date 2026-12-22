<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Compilation;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Between;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * A class checked again and again is checked by compiled code, and nobody can tell but by the time.
 *
 * @internal
 */
#[CoversClass(Hot::class)]
#[CoversClass(Nested::class)]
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

    private static function rules(Nested $nested): Rule
    {
        return $nested->rule() ?? self::fail('The class has rules.');
    }
}

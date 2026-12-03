<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Rules;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\InvalidOperand;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Violation;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Predicate::class)]
#[UsesClass(Context::class)]
#[UsesClass(InvalidOperand::class)]
#[UsesClass(Length::class)]
#[UsesClass(Literal::class)]
#[UsesClass(Operand::class)]
#[UsesClass(Operands::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Format::class)]
#[UsesClass(Rule::class)]
#[UsesClass(Violation::class)]
final class PredicateTest extends TestCase
{
    public function testHolds(): void
    {
        self::assertSame([], self::positive()->check(Context::root(1)));
        self::assertSame([], self::positive()->check(Context::root(-1), true));
    }

    public function testFails(): void
    {
        self::assertEquals(
            [new Violation('positive', ['n'], 'n must be greater than 0', ['value' => -1, 'zero' => 0, 'strict' => true])],
            self::positive(new Ref(0, 'n'))->check(Context::root(['n' => -1])),
        );
    }

    public function testFailsNegated(): void
    {
        self::assertEquals(
            [new Violation('positive', [], '1 must not be greater than 0', ['value' => 1, 'zero' => 0, 'strict' => true], true)],
            self::positive(new Literal(1))->check(Context::root(null), true),
        );
    }

    public function testExpectationAsClosure(): void
    {
        $rule = new Predicate(
            'odd',
            ['value' => new Ref()],
            static fn(Operands $operands): bool => false,
            static fn(Operands $operands): string => 'be odd, not ' . Format::value($operands->value('value')),
        );

        self::assertSame('value must be odd, not 2', $rule->check(Context::root(2))[0]->message ?? null);
    }

    public function testGuardsAreReportedAndNotNegated(): void
    {
        $rule = self::positive(new Ref(0, 'n'));
        $expected = [new Violation(Violation::INVALID, ['n'], 'n must be a number', ['value' => 'x', 'rule' => 'positive'])];

        self::assertEquals($expected, $rule->check(Context::root(['n' => 'x'])));
        self::assertEquals($expected, $rule->check(Context::root(['n' => 'x']), true));
    }

    public function testEveryGuardIsReported(): void
    {
        $rule = new Predicate(
            'pair',
            ['a' => new Ref(0, 'a'), 'b' => new Ref(0, 'b')],
            static fn(Operands $operands): bool => true,
            'be a pair',
            ['a' => static fn(mixed $value): string => 'be A', 'b' => static fn(mixed $value): string => 'be B'],
        );

        self::assertSame(
            ['a must be A', 'b must be B'],
            array_map(static fn(Violation $violation): string => $violation->message, $rule->check(Context::root(['a' => 1, 'b' => 2]))),
        );
    }

    public function testInvalidOperand(): void
    {
        $rule = new Predicate('long', ['value' => new Length(new Ref())], static fn(Operands $operands): bool => true, 'be long');

        self::assertEquals(
            [new Violation(Violation::INVALID, [], 'value must be of type string, int given', ['value' => 5, 'rule' => 'long'])],
            $rule->check(Context::root(5)),
        );
    }

    public function testGuardForUnknownOperand(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Guard for unknown operand "x".');

        new Predicate('a', ['value' => new Ref()], static fn(Operands $operands): bool => true, 'a', ['x' => static fn(mixed $value): ?string => null]);
    }

    private static function positive(?Expression $subject = null): Predicate
    {
        return new Predicate(
            'positive',
            ['value' => $subject ?? new Ref(), 'zero' => new Literal(0)],
            static fn(Operands $operands): bool => $operands->value('value') > $operands->value('zero'),
            'be greater than {zero}',
            ['value' => static fn(mixed $value): ?string => \is_int($value) ? null : 'be a number'],
            ['strict' => true],
        );
    }
}

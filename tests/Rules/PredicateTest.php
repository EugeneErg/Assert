<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Rules;

use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\InvalidOperand;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Violation;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use EugeneErg\Assert\Tests\ViolationAssertions;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Lookup\Questions;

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
#[UsesClass(Message::class)]
#[UsesClass(Guards::class)]
#[UsesClass(Rule::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Session::class)]
final class PredicateTest extends TestCase
{
    use ViolationAssertions;

    public function testHolds(): void
    {
        self::assertSame([], self::positive()->check(Context::root(1)));
        self::assertSame([], self::positive()->check(Context::root(-1), true));
    }

    public function testFails(): void
    {
        self::assertViolations(
            [new Violation('positive', ['n'], 'n must be greater than 0', ['value' => -1, 'zero' => 0, 'strict' => true])],
            self::positive(new Ref(0, 'n'))->check(Context::root(['n' => -1])),
        );
    }

    public function testFailsNegated(): void
    {
        self::assertViolations(
            [new Violation('positive', [], '1 must not be greater than 0', ['value' => 1, 'zero' => 0, 'strict' => true], true)],
            self::positive(new Literal(1))->check(Context::root(null), true),
        );
    }

    public function testPathsOfReferences(): void
    {
        $rule = new Predicate(
            'le',
            ['value' => new Ref(0, 'a'), 'limit' => new Ref(0, 'b'), 'root' => new Ref(), 'literal' => new Literal(1)],
            static fn(Operands $operands): bool => false,
            'be at most {limit}',
        );

        self::assertSame(['value' => ['a'], 'limit' => ['b']], self::only($rule->check(Context::root(['a' => 1, 'b' => 0])))->paths);
    }

    public function testDetails(): void
    {
        $rule = new Predicate(
            'odd',
            ['value' => new Ref()],
            static fn(Operands $operands): bool => false,
            'be odd, not {number}',
            details: static fn(Operands $operands): array => ['number' => Format::value($operands->value('value'))],
        );
        $violation = self::only($rule->check(Context::root(2)));

        self::assertSame('value must be odd, not 2', $violation->message);
        self::assertSame('{subject} must be odd, not {number}', $violation->template);
        self::assertSame(['subject' => 'value', 'value' => 'value', 'number' => '2'], $violation->arguments);
    }

    public function testTemplates(): void
    {
        $failed = self::only(self::positive(new Ref(0, 'n'))->check(Context::root(['n' => -1])));
        $negated = self::only(self::positive(new Ref(0, 'n'))->check(Context::root(['n' => 1]), true));
        $invalid = self::only(self::positive(new Ref(0, 'n'))->check(Context::root(['n' => 'x'])));

        self::assertSame('{subject} must be greater than {zero}', $failed->template);
        self::assertSame(['subject' => 'n', 'value' => 'n', 'zero' => '0'], $failed->arguments);
        self::assertSame(['value' => ['n']], $failed->paths);
        self::assertSame('{subject} must not be greater than {zero}', $negated->template);
        self::assertSame('{subject} must be a number', $invalid->template);
        self::assertSame(['subject' => 'n'], $invalid->arguments);
    }

    public function testGuardsAreReportedAndNotNegated(): void
    {
        $rule = self::positive(new Ref(0, 'n'));
        $expected = [new Violation(Violation::INVALID, ['n'], 'n must be a number', ['value' => 'x', 'rule' => 'positive'])];

        self::assertViolations($expected, $rule->check(Context::root(['n' => 'x'])));
        self::assertViolations($expected, $rule->check(Context::root(['n' => 'x']), true));
    }

    public function testEveryGuardIsReported(): void
    {
        $rule = new Predicate(
            'pair',
            ['a' => new Ref(0, 'a'), 'b' => new Ref(0, 'b')],
            static fn(Operands $operands): bool => true,
            'be a pair',
            ['a' => static fn(mixed $value): Message => new Message('be A'), 'b' => static fn(mixed $value): Message => new Message('be B')],
        );

        self::assertSame(
            ['a must be A', 'b must be B'],
            array_map(static fn(Violation $violation): string => $violation->message, $rule->check(Context::root(['a' => 1, 'b' => 2]))),
        );
    }

    public function testInvalidOperand(): void
    {
        $rule = new Predicate('long', ['value' => new Length(new Ref())], static fn(Operands $operands): bool => true, 'be long');

        self::assertViolations(
            [new Violation(Violation::INVALID, [], 'value must be of type string, int given', ['value' => 5, 'rule' => 'long'])],
            $rule->check(Context::root(5)),
        );
    }

    public function testGuardForUnknownOperand(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Guard for unknown operand "x".');

        new Predicate('a', ['value' => new Ref()], static fn(Operands $operands): bool => true, 'a', ['x' => static fn(mixed $value): ?Message => null]);
    }

    /**
     * @param list<Violation> $violations
     */
    private static function only(array $violations): Violation
    {
        if (\count($violations) !== 1) {
            throw new LogicException('Expected one violation.');
        }

        return $violations[0];
    }

    private static function positive(?Expression $subject = null): Predicate
    {
        return new Predicate(
            'positive',
            ['value' => $subject ?? new Ref(), 'zero' => new Literal(0)],
            static fn(Operands $operands): bool => $operands->value('value') > $operands->value('zero'),
            'be greater than {zero}',
            ['value' => static fn(mixed $value): ?Message => \is_int($value) ? null : new Message('be a number')],
            ['strict' => true],
        );
    }
}

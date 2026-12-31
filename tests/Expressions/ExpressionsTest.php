<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Expressions;

use EugeneErg\Assert\Session;
use ArrayObject;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Count;
use EugeneErg\Assert\Expressions\InvalidOperand;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Ref::class)]
#[CoversClass(Literal::class)]
#[CoversClass(Length::class)]
#[CoversClass(Count::class)]
#[CoversClass(InvalidOperand::class)]
#[CoversClass(Operand::class)]
#[UsesClass(Context::class)]
#[UsesClass(Format::class)]
#[UsesClass(Guards::class)]
#[UsesClass(Message::class)]
#[UsesClass(Session::class)]
final class ExpressionsTest extends TestCase
{
    /**
     * @throws InvalidOperand
     */
    public function testRef(): void
    {
        $ref = new Ref(1, 'a', 0);

        self::assertSame(1, $ref->level);
        self::assertSame(['a', 0], $ref->path);
        self::assertSame(self::expected(5, 'a[0]', ['a', 0]), self::describe($ref->evaluate(Context::root(['a' => [5]])->child('b'))));
    }

    /**
     * @throws InvalidOperand
     */
    public function testRefToMissingKey(): void
    {
        self::assertSame(self::expected(null, 'a', ['a'], false), self::describe((new Ref(0, 'a'))->evaluate(Context::root([]))));
    }

    /**
     * @throws InvalidOperand
     */
    public function testRefFromANodeBelowTheRoot(): void
    {
        $line = Context::root(['lines' => [['sku' => 'a']]])->child('lines')->element(0, ['sku' => 'a']);

        self::assertSame(self::expected('a', 'lines[0].sku', ['lines', 0, 'sku']), self::describe((new Ref(0, 'sku'))->evaluate($line)));
        self::assertSame(self::expected(['sku' => 'a'], 'lines[0]', ['lines', 0]), self::describe((new Ref())->evaluate($line)));
    }

    /**
     * @throws InvalidOperand
     */
    public function testRefIntoObjects(): void
    {
        $data = new ArrayObject(['a' => (object) ['b' => 5]]);

        self::assertSame(self::expected(5, 'a.b', ['a', 'b']), self::describe((new Ref(0, 'a', 'b'))->evaluate(Context::root($data))));
        self::assertSame(self::expected(null, 'a.c', ['a', 'c'], false), self::describe((new Ref(0, 'a', 'c'))->evaluate(Context::root(['a' => (object) []]))));
        self::assertSame(self::expected(null, 'a.b.c', ['a', 'b', 'c'], false), self::describe((new Ref(0, 'a', 'b', 'c'))->evaluate(Context::root(['a' => []]))));
    }

    public function testRefPathIsAList(): void
    {
        self::assertSame(['a', 'b'], (new Ref(0, ...['x' => 'a', 'y' => 'b']))->path);
    }

    public function testNegativeRefLevel(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Reference level must not be negative.');

        new Ref(-1);
    }

    /**
     * @throws InvalidOperand
     */
    public function testLiteral(): void
    {
        self::assertSame(self::expected('a', '"a"'), self::describe((new Literal('a'))->evaluate(Context::root(null))));
    }

    /**
     * @throws InvalidOperand
     */
    public function testLength(): void
    {
        $context = Context::root(['s' => 'ёж']);

        self::assertSame(self::expected(2, 'length of s', ['s']), self::describe((new Length(new Ref(0, 's')))->evaluate($context)));
    }

    public function testLengthOfNotString(): void
    {
        try {
            (new Length(new Literal(5)))->evaluate(Context::root(null));
            self::fail('No exception');
        } catch (InvalidOperand $exception) {
            self::assertSame(self::expected(5, '5'), self::describe($exception->operand));
            self::assertSame('be of type {expected}, {given} given', $exception->expectation->template);
            self::assertSame(['expected' => 'string', 'given' => 'int'], $exception->expectation->arguments);
            self::assertSame('5 must be of type string, int given', $exception->getMessage());
        }
    }

    /**
     * @throws InvalidOperand
     */
    public function testCount(): void
    {
        self::assertSame(self::expected(2, 'count of [1, 2]'), self::describe((new Count(new Literal([1, 2])))->evaluate(Context::root(null))));
        self::assertSame(self::expected(1, 'count of value', []), self::describe((new Count(new Ref()))->evaluate(Context::root(new ArrayObject([1])))));
    }

    public function testMeasureOfAMeasure(): void
    {
        $operand = (new Operand([1], 'tags', ['tags']))->measured(1, 'count')->measured(1, 'length');

        self::assertSame(self::expected(1, 'length of count of tags', ['tags']), self::describe($operand));
    }

    /**
     * @throws InvalidOperand
     */
    public function testCountOfNotCountable(): void
    {
        $this->expectException(InvalidOperand::class);
        $this->expectExceptionMessage('"a" must be of type array|Countable, string given');

        (new Count(new Literal('a')))->evaluate(Context::root(null));
    }

    /**
     * @param null|list<int|string> $path
     *
     * @return array{mixed, string, null|list<int|string>, bool}
     */
    private static function expected(mixed $value, string $label, ?array $path = null, bool $defined = true): array
    {
        return [$value, $label, $path, $defined];
    }

    /**
     * @return array{mixed, string, null|list<int|string>, bool}
     */
    private static function describe(Operand $operand): array
    {
        return [$operand->value, $operand->label(), $operand->path, $operand->defined];
    }
}

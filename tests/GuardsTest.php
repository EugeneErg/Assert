<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use DateTimeImmutable;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Types;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Guards::class)]
#[UsesClass(Operand::class)]
#[UsesClass(Operands::class)]
#[UsesClass(Types::class)]
#[UsesClass(Message::class)]
final class GuardsTest extends TestCase
{
    public function testType(): void
    {
        self::assertNull(Guards::type('int')(1));
        self::assertSame('be of type int, string given', self::text(Guards::type('int')('1')));
    }

    #[DataProvider('provideComparableCases')]
    public function testComparable(mixed $value, mixed $other, ?string $expected): void
    {
        $operands = new Operands(['other' => new Operand($other, 'other')]);

        self::assertSame($expected, self::text(Guards::comparableWith('other')($value, $operands)));
    }

    /**
     * @return iterable<string, array{mixed, mixed, ?string}>
     */
    public static function provideComparableCases(): iterable
    {
        yield 'int and float' => [1, 2.5, null];

        yield 'float and int' => [2.5, 1, null];

        yield 'strings' => ['a', 'b', null];

        yield 'dates' => [new DateTimeImmutable(), new DateTimeImmutable(), null];

        yield 'other is not comparable' => [1, null, null];

        yield 'not comparable' => [[], 1, 'be of type int|float|string|DateTimeInterface, array given'];

        yield 'string and number' => ['1', 1, 'be of type int|float to compare with other, string given'];

        yield 'date and string' => [new DateTimeImmutable(), 'a', 'be of type string to compare with other, DateTimeImmutable given'];

        yield 'number and date' => [1, new DateTimeImmutable(), 'be of type DateTimeInterface to compare with other, int given'];
    }

    public function testComparableAlone(): void
    {
        self::assertNull(Guards::comparable()(1));
        self::assertSame('be of type int|float|string|DateTimeInterface, null given', self::text(Guards::comparable()(null)));
    }

    public function testClassName(): void
    {
        self::assertNull(Guards::className()(self::class));
        self::assertSame('be an existing class, interface or enum', self::text(Guards::className()('Nope')));
        self::assertSame('be of type class-string, int given', self::text(Guards::className()(1)));
    }

    public function testRegularExpression(): void
    {
        self::assertNull(Guards::regularExpression()('/a/u'));
        self::assertSame('be of type string, null given', self::text(Guards::regularExpression()(null)));
        self::assertSame(
            'be a valid regular expression (Unknown modifier \'k\')',
            self::text(Guards::regularExpression()('/a/k')),
        );
    }

    public function testRegularExpressionErrorSwallowsTheWarning(): void
    {
        error_clear_last();

        self::assertSame('Empty regular expression', Guards::regularExpressionError(''));
        self::assertNull(error_get_last());
    }

    public function testRegularExpressionErrorRestoresHandler(): void
    {
        $handler = static fn(): bool => true;
        set_error_handler($handler);

        try {
            self::assertSame('Empty regular expression', Guards::regularExpressionError(''));
            $current = set_error_handler(null);
            restore_error_handler();
            self::assertSame($handler, $current);
        } finally {
            restore_error_handler();
        }
    }

    public function testMismatch(): void
    {
        $message = Guards::mismatch('int', 'a');

        self::assertSame('be of type {expected}, {given} given', $message->template);
        self::assertSame(['expected' => 'int', 'given' => 'string'], $message->arguments);
    }

    private static function text(?Message $message): ?string
    {
        return $message?->text();
    }
}

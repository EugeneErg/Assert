<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Expressions;

use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Operands::class)]
#[CoversClass(Operand::class)]
final class OperandsTest extends TestCase
{
    public function testAccess(): void
    {
        $subject = new Operand('s', 'value', []);
        $operands = new Operands(['value' => $subject, 'list' => new Operand([1], '[1]')]);

        self::assertSame($subject, $operands->subject());
        self::assertSame($subject, $operands->get('value'));
        self::assertSame('s', $operands->value('value'));
        self::assertSame('s', $operands->string('value'));
        self::assertSame([1], $operands->array('list'));
    }

    public function testUnknown(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Unknown operand "x".');

        (new Operands(['value' => new Operand(1, '1')]))->get('x');
    }

    public function testNotString(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Operand "value" is not a string.');

        (new Operands(['value' => new Operand(1, '1')]))->string('value');
    }

    public function testNotArray(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Operand "value" is not an array.');

        (new Operands(['value' => new Operand(1, '1')]))->array('value');
    }
}

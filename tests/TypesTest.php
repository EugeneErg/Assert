<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use ArrayObject;
use Countable;
use EugeneErg\Assert\Tests\Fixtures\Flag;
use EugeneErg\Assert\Types;
use InvalidArgumentException;
use ReflectionException;
use ReflectionFunction;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * @internal
 */
#[CoversClass(Types::class)]
final class TypesTest extends TestCase
{
    #[DataProvider('provideMatchesCases')]
    public function testMatches(string $type, mixed $value, bool $expected): void
    {
        self::assertSame($expected, Types::checker($type)($value), 'checker');
        Types::assertKnown($type);

        self::assertSame($expected, Types::matches($value, $type));
    }

    /**
     * @return iterable<string, array{string, mixed, bool}>
     */
    public static function provideMatchesCases(): iterable
    {
        yield 'int' => ['int', 1, true];

        yield 'int: float' => ['int', 1.0, false];

        yield 'float' => ['float', 1.0, true];

        yield 'string' => ['string', '', true];

        yield 'bool' => ['bool', false, true];

        yield 'array' => ['array', [], true];

        yield 'list' => ['list', ['a', 'b'], true];

        yield 'list: empty' => ['list', [], true];

        yield 'list: a map' => ['list', ['a' => 1], false];

        yield 'list: no array' => ['list', 'a', false];

        yield 'null' => ['null', null, true];

        yield 'object' => ['object', new stdClass(), true];

        yield 'iterable' => ['iterable', new ArrayObject(), true];

        yield 'callable' => ['callable', 'strlen', true];

        yield 'numeric' => ['numeric', '1e3', true];

        yield 'scalar' => ['scalar', 1.5, true];

        yield 'scalar: array' => ['scalar', [], false];

        yield 'mixed' => ['mixed', null, true];

        yield 'class' => [stdClass::class, new stdClass(), true];

        yield 'interface' => [Countable::class, new stdClass(), false];

        yield 'enum' => [Flag::class, Flag::On, true];

        yield 'union' => ['int|null', null, true];

        yield 'union: none' => ['int|null', 'a', false];
    }

    /**
     * @throws ReflectionException
     */
    public function testCheckersOfBuiltInTypes(): void
    {
        foreach (['int', 'float', 'string', 'bool', 'array', 'object', 'iterable', 'numeric', 'scalar', 'null'] as $type) {
            self::assertSame('is_' . $type, (new ReflectionFunction(Types::checker($type)))->getName(), $type);
        }
    }

    public function testUnknown(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown type "Integer".');

        Types::assertKnown('string|Integer');
    }

    public function testIsClass(): void
    {
        self::assertTrue(Types::isClass(stdClass::class));
        self::assertTrue(Types::isClass(Countable::class));
        self::assertTrue(Types::isClass(Flag::class));
        self::assertFalse(Types::isClass('int'));
    }
}

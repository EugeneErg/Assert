<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Compilation;

use ArrayObject;
use DateTimeImmutable;
use EugeneErg\Assert\Compilation\Runtime;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Runtime::class)]
final class RuntimeTest extends TestCase
{
    public function testRead(): void
    {
        self::assertSame(1, Runtime::read(new ArrayObject(['a' => 1]), 'a'));
        self::assertNull(Runtime::read(new ArrayObject([]), 'a'));
        self::assertSame(2, Runtime::read((object) ['a' => 2], 'a'));
        self::assertNull(Runtime::read((object) [], 'a'));
        self::assertNull(Runtime::read('abc', 0));
    }

    public function testHas(): void
    {
        self::assertTrue(Runtime::has(['a' => null], 'a'));
        self::assertFalse(Runtime::has([], 'a'));
        self::assertTrue(Runtime::has(new ArrayObject(['a' => 1]), 'a'));
        self::assertFalse(Runtime::has(new ArrayObject([]), 'a'));
        self::assertTrue(Runtime::has((object) ['a' => null], 'a'));
        self::assertFalse(Runtime::has((object) [], 'a'));
        self::assertFalse(Runtime::has('abc', 0));
    }

    public function testPath(): void
    {
        self::assertSame(3, Runtime::path(['a' => new ArrayObject(['b' => (object) ['c' => 3]])], ['a', 'b', 'c']));
        self::assertNull(Runtime::path(['a' => []], ['a', 'b', 'c']));
    }

    public function testDefined(): void
    {
        self::assertTrue(Runtime::defined(['a' => ['b' => null]], ['a', 'b']));
        self::assertTrue(Runtime::defined(['a' => (object) ['b' => 1]], ['a', 'b']));
        self::assertFalse(Runtime::defined(['a' => ['c' => 1]], ['a', 'b']));
        self::assertFalse(Runtime::defined(['a' => null], ['a', 'b']));
        self::assertFalse(Runtime::defined([], ['a', 'b']));
    }

    /**
     * @param list<mixed> $values
     */
    #[DataProvider('provideComparableCases')]
    public function testComparable(array $values, bool $expected): void
    {
        self::assertSame($expected, Runtime::comparable(...$values));
    }

    /**
     * @return iterable<string, array{list<mixed>, bool}>
     */
    public static function provideComparableCases(): iterable
    {
        $date = new DateTimeImmutable();

        yield 'integers' => [[1, 2], true];

        yield 'floats' => [[1.5, 2.5], true];

        yield 'an integer and a float' => [[1, 2.5, 3], true];

        yield 'strings' => [['a', 'b'], true];

        yield 'dates' => [[$date, $date], true];

        yield 'a number and a string' => [[1, '2'], false];

        yield 'a string and a number' => [['1', 2], false];

        yield 'the last one differs' => [[1, 2, 'a'], false];

        yield 'null' => [[null, null], false];

        yield 'alone' => [[1], true];
    }
}

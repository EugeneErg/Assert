<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use DateTimeImmutable;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Tests\Fixtures\Flag;
use EugeneErg\Assert\Tests\Fixtures\Suit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * @internal
 */
#[CoversClass(Format::class)]
final class FormatTest extends TestCase
{
    #[DataProvider('provideValueCases')]
    public function testValue(mixed $value, string $expected): void
    {
        self::assertSame($expected, Format::value($value));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function provideValueCases(): iterable
    {
        yield 'null' => [null, 'null'];

        yield 'true' => [true, 'true'];

        yield 'false' => [false, 'false'];

        yield 'int' => [-5, '-5'];

        yield 'float keeps the point' => [1.0, '1.0'];

        yield 'string is quoted, quotes are escaped' => ['a "b"', '"a \"b\""'];

        yield 'backslashes stay as they are' => ['/^\s+$/', '"/^\s+$/"'];

        yield 'control characters are escaped' => ["a\nb\x00", '"a\nb\000"'];

        yield 'list' => [[1, 'a'], '[1, "a"]'];

        yield 'map' => [['a' => 1, 2 => true], '{"a": 1, 2: true}'];

        yield 'five items are shown' => [[1, 2, 3, 4, 5], '[1, 2, 3, 4, 5]'];

        yield 'long list is cut' => [[1, 2, 3, 4, 5, 6], '[1, 2, 3, 4, 5, ...]'];

        yield 'deep array is cut' => [[[[1, 2]]], '[[array(2)]]'];

        yield 'unit enum' => [Flag::On, Flag::class . '::On'];

        yield 'backed enum' => [Suit::Hearts, Suit::class . '::Hearts'];

        yield 'date' => [new DateTimeImmutable('2024-02-03T04:05:06+00:00'), '2024-02-03T04:05:06+00:00'];

        yield 'object' => [new stdClass(), 'stdClass'];
    }

    public function testResource(): void
    {
        $resource = fopen('php://memory', 'r');
        self::assertIsResource($resource);

        self::assertSame('resource (stream)', Format::value($resource));
        fclose($resource);
    }
}

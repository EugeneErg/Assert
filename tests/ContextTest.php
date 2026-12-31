<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Session;
use ArrayObject;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Tests\Fixtures\Point;
use Generator;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Context::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Session::class)]
final class ContextTest extends TestCase
{
    public function testRoot(): void
    {
        $root = Context::root(5);

        self::assertSame(5, $root->value);
        self::assertSame([], $root->path);
        self::assertNull($root->parent);
        self::assertTrue($root->defined);
        self::assertSame('value', $root->label());
    }

    #[DataProvider('provideChildCases')]
    public function testChild(mixed $container, int|string $key, bool $defined, mixed $value): void
    {
        $root = Context::root($container);
        $child = $root->child($key);

        self::assertSame($defined, $child->defined);
        self::assertSame($value, $child->value);
        self::assertSame([$key], $child->path);
        self::assertSame($root, $child->parent);
    }

    /**
     * @return iterable<string, array{mixed, int|string, bool, mixed}>
     */
    public static function provideChildCases(): iterable
    {
        yield 'array key' => [['a' => 1], 'a', true, 1];

        yield 'array null value' => [['a' => null], 'a', true, null];

        yield 'array missing key' => [['a' => 1], 'b', false, null];

        yield 'array index' => [[7], 0, true, 7];

        yield 'ArrayAccess' => [new ArrayObject(['a' => 1]), 'a', true, 1];

        yield 'ArrayAccess missing' => [new ArrayObject([]), 'a', false, null];

        yield 'public property' => [new Point(3), 'x', true, 3];

        yield 'private property is not visible' => [new Point(3, 4), 'hidden', false, null];

        yield 'scalar' => ['abc', 0, false, null];
    }

    /**
     * @param null|list<int|string> $expected
     */
    #[DataProvider('provideKeysCases')]
    public function testKeys(mixed $value, ?array $expected): void
    {
        self::assertSame($expected, Context::root($value)->keys());
    }

    /**
     * @return iterable<string, array{mixed, null|list<int|string>}>
     */
    public static function provideKeysCases(): iterable
    {
        yield 'array' => [['a' => 1, 2 => 3], ['a', 2]];

        yield 'Traversable' => [new ArrayObject(['a' => 1, 2 => 3]), ['a', 2]];

        yield 'Traversable with keys that are not keys' => [(static function (): Generator {
            yield 'a' => 1;

            yield 1.5 => 2;

            yield 3 => 3;
        })(), ['a', 3]];

        yield 'public properties' => [new Point(1, 2), ['x']];

        yield 'scalar' => ['abc', null];
    }

    public function testChildOfUndefinedIsUndefined(): void
    {
        $node = Context::root(['a' => null])->child('b')->child('c');

        self::assertFalse($node->defined);
        self::assertSame(['b', 'c'], $node->path);
    }

    public function testElement(): void
    {
        $list = Context::root(['a' => ['list' => [5]]])->child('a')->child('list');
        $element = $list->element(0, 5);

        self::assertSame(5, $element->value);
        self::assertSame(['a', 'list', 0], $element->path);
        self::assertSame($list, $element->parent);
        self::assertTrue($element->defined);
    }

    public function testLabel(): void
    {
        self::assertSame('items[1].qty', Context::root([])->child('items')->child(1)->child('qty')->label());
        self::assertSame('[0].a', Context::root([])->child(0)->child('a')->label());
    }

    public function testResolve(): void
    {
        $root = Context::root(['a' => ['b' => 1], 'c' => 2]);
        $b = $root->resolve(new Ref(0, 'a', 'b'));

        self::assertSame(1, $b->value);
        self::assertSame(['a', 'b'], $b->path);
        self::assertSame(2, $b->resolve(new Ref(2, 'c'))->value);
        self::assertSame($root, $root->resolve(new Ref()));
    }

    public function testAncestor(): void
    {
        $root = Context::root(['a' => ['b' => 1]]);
        $b = $root->child('a')->child('b');

        self::assertSame($b, $b->ancestor(0));
        self::assertSame(['a'], $b->ancestor(1)->path);
        self::assertSame($root, $b->ancestor(2));
    }

    public function testLabelOfAPath(): void
    {
        self::assertSame('value', Context::labelOf([]));
        self::assertSame('items[1].qty', Context::labelOf(['items', 1, 'qty']));
    }

    public function testAncestorAboveRoot(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Reference goes 3 level(s) up from "a", above the root of the data.');

        Context::root(['a' => 1])->child('a')->ancestor(3);
    }

    public function testResolveAboveRoot(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Reference goes 2 level(s) up from "a", above the root of the data.');

        Context::root(['a' => 1])->child('a')->resolve(new Ref(2));
    }
}

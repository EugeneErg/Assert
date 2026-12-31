<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Rules;

use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use ArrayObject;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Tests\Fixtures\Point;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use EugeneErg\Assert\Tests\ViolationAssertions;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Lookup\Questions;

/**
 * @internal
 */
#[CoversClass(Keys::class)]
#[UsesClass(Context::class)]
#[UsesClass(Format::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Rule::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Message::class)]
#[UsesClass(Guards::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Session::class)]
final class KeysTest extends TestCase
{
    use ViolationAssertions;

    /**
     * @param list<int|string> $required
     * @param list<int|string> $optional
     * @param list<Violation>  $expected
     */
    #[DataProvider('provideCheckCases')]
    public function testCheck(array $required, array $optional, bool $extra, mixed $data, array $expected): void
    {
        self::assertViolations($expected, (new Keys(new Ref(0, 'user'), $required, $optional, $extra))->check(Context::root(['user' => $data])));
    }

    /**
     * @return iterable<string, array{list<int|string>, list<int|string>, bool, mixed, list<Violation>}>
     */
    public static function provideCheckCases(): iterable
    {
        yield 'exact' => [['id'], ['name'], false, ['id' => 1, 'name' => 'a'], []];

        yield 'optional may be missing' => [['id'], ['name'], false, ['id' => 1], []];

        yield 'missing' => [['id', 'name'], [], false, ['name' => 'a'], [new Violation('exists', ['user', 'id'], 'user.id must exist', ['value' => null])]];

        yield 'extra' => [['id'], [], false, ['id' => 1, 'x' => 2], [new Violation('exists', ['user', 'x'], 'user.x must not exist', ['value' => 2], true)]];

        yield 'missing and extra' => [['id'], [], false, ['x' => 2], [
            new Violation('exists', ['user', 'id'], 'user.id must exist', ['value' => null]),
            new Violation('exists', ['user', 'x'], 'user.x must not exist', ['value' => 2], true),
        ]];

        yield 'extra allowed' => [['id'], [], true, ['id' => 1, 'x' => 2], []];

        yield 'extra allowed, missing reported' => [['id'], [], true, ['x' => 2], [new Violation('exists', ['user', 'id'], 'user.id must exist', ['value' => null])]];

        yield 'extra allowed, every missing reported' => [['id', 'name'], [], true, [], [
            new Violation('exists', ['user', 'id'], 'user.id must exist', ['value' => null]),
            new Violation('exists', ['user', 'name'], 'user.name must exist', ['value' => null]),
        ]];

        yield 'a numeric string key is an int key' => [['1'], [], false, [1 => 'a'], []];

        yield 'an int key is a numeric string key' => [[], [2], false, ['2' => 'a'], []];

        yield 'object properties' => [['x'], [], false, new Point(1), []];

        yield 'Traversable' => [['a'], [], false, new ArrayObject(['a' => 1, 'b' => 2]), [new Violation('exists', ['user', 'b'], 'user.b must not exist', ['value' => 2], true)]];

        yield 'not a container' => [['id'], [], false, 'abc', [new Violation(Violation::INVALID, ['user'], 'user must be of type array|object, string given', ['value' => 'abc', 'rule' => 'keys'])]];
    }

    public function testNegated(): void
    {
        $rule = new Keys(new Ref(), ['a'], ['b']);

        self::assertSame([], $rule->check(Context::root(['b' => 1]), true));
        self::assertViolations(
            [new Violation('keys', [], 'value must not have exactly the keys required ["a"], optional ["b"], no others', ['value' => ['a' => 1], 'required' => ['a'], 'optional' => ['b'], 'extra' => false], true)],
            $rule->check(Context::root(['a' => 1]), true),
        );
        self::assertViolations(
            [new Violation('keys', [], 'value must not have exactly the keys required ["a"], others allowed', ['value' => ['a' => 1], 'required' => ['a'], 'optional' => [], 'extra' => true], true)],
            (new Keys(new Ref(), ['a'], extra: true))->check(Context::root(['a' => 1]), true),
        );
        self::assertSame(Violation::INVALID, $rule->check(Context::root(null), true)[0]->code ?? null);
    }

    public function testDefaults(): void
    {
        $rule = new Keys(new Ref());

        self::assertSame([], $rule->required);
        self::assertSame([], $rule->optional);
        self::assertFalse($rule->extra);
        self::assertSame([], $rule->check(Context::root([])));
        self::assertSame([], $rule->violations([]));
    }
}

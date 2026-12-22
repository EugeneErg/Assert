<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Cycle;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Promises\Inspector;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Category;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Friend;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Person;
use EugeneErg\Assert\Violation;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * Objects that hold themselves: a tree whose leaves know their parents, two friends.
 *
 * @internal
 */
#[CoversClass(Cycle::class)]
#[CoversClass(Nested::class)]
#[CoversClass(Hydration::class)]
#[CoversClass(Inspector::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class CycleTest extends TestCase
{
    public function testEachObjectIsCheckedOnce(): void
    {
        $root = new Category('root');
        $root->children[] = new Category('leaf', parent: $root);
        $rule = Assert::attributes(Category::class);

        for ($check = 0; $check <= Hot::CHECKS; ++$check) {
            self::assertSame([], $rule->violations($root));
        }

        self::assertSame([], Assert::compile($rule)->violations($root));
        self::assertSame([], Assert::inspect(Category::class, $root)->violations);

        $root->name = '';

        self::assertSame(['name must not be blank'], self::messages($rule->violations($root)));
        self::assertSame(['name must not be blank'], self::messages(Assert::compile($rule)->violations($root)));
        self::assertSame(['name must not be blank'], self::messages(Assert::inspect(Category::class, $root)->violations));
    }

    /**
     * An object is checked by the rules of each class it is met as.
     */
    public function testByTheRulesOfAnotherClass(): void
    {
        $friend = new Friend('Ann', '');
        $friend->self = $friend;

        self::assertSame(['self.nick must not be blank'], self::messages(Assert::attributes(Person::class)->violations($friend)));
        self::assertSame(['self.nick must not be blank'], self::messages(Assert::inspect(Person::class, $friend)->violations));
    }

    public function testNegated(): void
    {
        $friend = new Friend('Ann', 'annie');
        $friend->self = $friend;
        $rule = Assert::not(Assert::attributes(Friend::class));

        self::assertStringContainsString('self must not hold itself', $rule->violations($friend)[0]->message ?? '');

        self::assertEquals(
            [new Violation('attributes', ['self'], 'self must not hold itself', ['value' => $friend], true, template: '{subject} must not hold itself', arguments: ['subject' => 'self'])],
            (new Nested(Assert::value(), Friend::class))->again(Context::root(['self' => $friend])->child('self'), true),
        );

        $friend->name = '';
        self::assertSame([], $rule->violations($friend));
    }

    public function testNoArrayOfAnObjectThatHoldsItself(): void
    {
        $shared = new Category('shared');
        $root = new Category('root');
        $root->children = [$shared, $shared];

        // one object twice is no cycle
        self::assertSame(['shared', 'shared'], array_column(Assert::extract($root)['children'] ?? [], 'name')); // @phpstan-ignore argument.type (a list of arrays)

        $shared->parent = $root;

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(Category::class . ' holds itself, by its properties or by theirs: no array can be made of it.');

        Assert::extract($root);
    }

    /**
     * After an exception the object may be read again.
     */
    public function testAnExceptionLeavesNothing(): void
    {
        $root = new Category('root');
        $root->parent = $root;

        try {
            Assert::extract($root);
            self::fail('It holds itself.');
        } catch (LogicException) {
            $root->parent = null;
        }

        self::assertSame('root', Assert::extract($root)['name'] ?? null);
    }

    /**
     * @param list<Violation> $violations
     *
     * @return list<string>
     */
    private static function messages(array $violations): array
    {
        return array_map(static fn(Violation $violation): string => $violation->message, $violations);
    }
}

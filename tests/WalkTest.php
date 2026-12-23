<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Promises\Inspector;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Category;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Calls;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Friend;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Link;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Owned;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Part;
use EugeneErg\Assert\Tests\Fixtures\Lookup\Tables;
use EugeneErg\Assert\Tests\Fixtures\Cycles\Person;
use EugeneErg\Assert\Violation;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * Objects that hold themselves: a tree whose leaves know their parents, two friends.
 *
 * @internal
 */
#[CoversClass(Walk::class)]
#[CoversClass(Compiled::class)]
#[CoversClass(Run::class)]
#[CoversClass(Nested::class)]
#[CoversClass(Hydration::class)]
#[CoversClass(Inspector::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class WalkTest extends TestCase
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
            self::withCode($rule->violations($friend), 'attributes'),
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
     * 2^20 ways lead to the object at the bottom.
     */
    public function testAnObjectIsCheckedOnceHoweverManyWaysLeadToIt(): void
    {
        $part = self::parts('bottom', 20);
        $rule = Assert::attributes(Part::class);

        foreach ([$rule, Assert::compile($rule)] as $checked) {
            Calls::$count = 0;
            self::assertSame([], $checked->violations(['name' => 'root', 'a' => $part, 'b' => $part]));
            self::assertSame(22, Calls::$count);
        }

        Calls::$count = 0;
        self::assertSame([], Assert::inspect(Part::class, $part)->violations);
        self::assertSame(21, Calls::$count);

        // another check knows nothing of this one
        self::assertSame([], $rule->violations($part));
        self::assertSame(42, Calls::$count);
    }

    /**
     * Met again, an object tells its own fields again; what fails inside it is only named.
     */
    public function testAnObjectThatFails(): void
    {
        $rule = Assert::attributes(Part::class);
        $expected = [
            'a.a.name must be named',
            'a.b.name must be named',
            'b.a must be valid: it is the same object as a.a',
            'b.b must be valid: it is the same object as a.a',
        ];
        $part = self::parts('', 2);

        self::assertSame($expected, self::messages($rule->violations($part)));
        self::assertSame($expected, self::messages(Assert::inspect(Part::class, $part)->violations));
        self::assertCount(40, $rule->violations(self::parts('', 20)));
    }

    public function testTheViolationOfAnObjectMetAgain(): void
    {
        $bottom = new Part('');
        $part = new Part('top', $middle = new Part('middle', $bottom), $middle);

        self::assertEquals(
            new Violation(
                'attributes',
                ['b', 'a'],
                'b.a must be valid: it is the same object as a.a',
                ['value' => $bottom],
                template: '{subject} must be valid: it is the same object as {same}',
                arguments: ['subject' => 'b.a', 'same' => 'a.a'],
            ),
            Assert::attributes(Part::class)->violations($part)[1] ?? null,
        );
    }

    /**
     * What "must" has found says nothing of "must not".
     */
    public function testAnObjectThatMustAndMustNotPass(): void
    {
        $rule = Assert::attributes(Part::class);

        self::assertCount(1, Assert::all($rule, Assert::not($rule))->violations(new Part('good')));
        self::assertCount(1, Assert::all(Assert::not($rule), $rule)->violations(new Part('')));
    }

    /**
     * An object made for the check and gone, and another in its place.
     */
    public function testObjectsMadeWhileTheyAreChecked(): void
    {
        $made = static function (): iterable {
            foreach (['good', '', 'good', ''] as $name) {
                yield new Part($name);
            }
        };

        self::assertSame(
            ['[1].name must be named', '[3].name must be named'],
            self::messages(Assert::each(Assert::value(), Assert::attributes(Part::class))->violations($made())),
        );
    }

    /**
     * An object inside one met again waits for its answer as any other.
     */
    public function testAQuestionAnsweredWellInAnObjectMetTwice(): void
    {
        Tables::fill(['users' => [1, 5]]);
        $owned = new Owned(1, new Owned(5));

        self::assertSame([], Assert::attributes(Owned::class)->violations(new Owned(1, $owned, $owned)));
    }

    /**
     * After an object is told again, the next that fails is told in full.
     */
    public function testAnotherObjectAfterOneMetAgain(): void
    {
        $bad = new Part('');
        $rows = [$bad, $bad, new Part('ok', new Part(''))];

        self::assertSame(
            ['[0].name must be named', '[1].name must be named', '[2].a.name must be named'],
            self::messages(Assert::each(Assert::value(), Assert::attributes(Part::class))->violations($rows)),
        );
    }

    /**
     * An object told again that holds itself, by one that failed.
     */
    public function testAnObjectThatFailsAndHoldsItself(): void
    {
        $bad = new Part('');
        $bad->a = new Part('child', $bad);

        self::assertSame(
            ['[0].name must be named', '[1].name must be named'],
            self::messages(Assert::each(Assert::value(), Assert::attributes(Part::class))->violations([$bad, $bad])),
        );
    }

    /**
     * What is not known yet is not kept: the question is told at each place.
     */
    public function testAQuestionOfAnObjectMetTwice(): void
    {
        Tables::fill(['users' => [1]]);
        $owned = new Owned(5);

        self::assertSame(
            ['a.user must exist in users', 'b.user must exist in users'],
            self::messages(Assert::attributes(Owned::class)->violations(new Owned(1, $owned, $owned))),
        );
        self::assertSame([['users', [1, 5]]], Tables::$asked);
        self::assertCount(3, Assert::inspect(Owned::class, new Owned(1, $owned, $owned))->unchecked);
    }

    public function testTheDataOfAnObjectAreMadeOnce(): void
    {
        $data = Assert::extract(self::parts('bottom', 20));

        for ($level = 0; $level < 20; ++$level) {
            self::assertSame($data['a'] ?? null, $data['b'] ?? null);
            $data = $data['a'] ?? null;
            self::assertIsArray($data);
        }

        self::assertSame('bottom', $data['name'] ?? null);
    }

    /**
     * An exception leaves nothing behind it: neither in the walk nor for the next one.
     */
    public function testAnExceptionInARule(): void
    {
        $part = new Part('a');
        $check = static fn(Closure $rules): array => Walk::through('rules', $part, Context::root($part), false, $rules, static fn(): bool => false);

        Walk::apart(static function () use ($check): void {
            try {
                $check(static fn(): array => throw new LogicException('broken'));
                self::fail('The rule throws.');
            } catch (LogicException) {
                self::assertCount(1, $check(static fn(): array => [new Violation('a', [], 'a')]));
            }
        });
    }

    /**
     * What code has found is told to no one: the rule tells the first place, however it is checked.
     */
    public function testCompiledCodeTellsNothingOfWhereItMetAnObject(): void
    {
        $bad = new Link('top', new Link('middle', new Link('')));
        $shared = new Link('root', $bad, $bad);
        $expected = ['a.a.a.name must not be blank', 'b.a must be valid: it is the same object as a.a'];
        $rule = Assert::attributes(Link::class);

        self::assertSame($expected, self::messages($rule->violations($shared)));

        for ($check = 0; $check <= 2 * Hot::CHECKS; ++$check) {
            self::assertSame([], $rule->violations(new Link('good')));
        }

        self::assertSame($expected, self::messages($rule->violations($shared)));
        self::assertSame($expected, self::messages(Assert::compile($rule)->violations($shared)));
        self::assertSame($expected, self::messages(Assert::all(Assert::compile($rule), Assert::exists(Assert::value()))->violations($shared)));
        self::assertSame($expected, self::messages(Assert::compile($rule)->check(Context::root($shared))));
    }

    /**
     * Code and then the rule at each level would be 2^60 checks.
     */
    #[DataProvider('provideADeepRowThatFailsCases')]
    public function testADeepRowThatFails(mixed $data, string $expected): void
    {
        $rule = Assert::attributes(Link::class);

        for ($check = 0; $check <= 2 * Hot::CHECKS; ++$check) {
            self::assertSame([], $rule->violations(['name' => 'good', 'links' => [['name' => 'good']]]));
        }

        self::assertSame([$expected], self::messages($rule->violations($data)));
        self::assertSame([$expected], self::messages(Assert::compile($rule)->violations($data)));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function provideADeepRowThatFailsCases(): iterable
    {
        $field = $list = ['name' => ''];
        $object = new Link('');

        for ($level = 0; $level < 60; ++$level) {
            $field = ['name' => 'good', 'a' => $field];
            $list = ['name' => 'good', 'links' => [$list]];
            $object = new Link('good', $object);
        }

        $message = 'name must not be blank';

        yield 'a field' => [$field, str_repeat('a.', 60) . $message];

        yield 'a list' => [$list, str_repeat('links[0].', 60) . $message];

        yield 'an object' => [$object, str_repeat('a.', 60) . $message];
    }

    /**
     * A function asks compiled code from inside a check: what is met there is another walk.
     */
    public function testAClosureOfCompiledCodeKnowsNothingOfTheCheckItIsCalledIn(): void
    {
        $bad = new Link('');
        $link = new Link('good', $bad);
        $passes = Assert::compile(Assert::attributes(Link::class))->closure();
        $answers = [];

        Walk::through(Link::class, $bad, Context::root($bad), false, static function () use ($passes, $link, &$answers): array {
            $answers[] = $passes($link);

            return [];
        }, static fn(): bool => false);

        self::assertSame([false], $answers);
    }

    public function testQuietlyWithNoWalk(): void
    {
        $part = new Part('');
        $check = static fn(): array => Walk::through('rules', $part, Context::root($part), false, static fn(): array => [new Violation('a', [], 'a')], static fn(): bool => false);

        self::assertCount(1, Walk::quietly($check));
        self::assertCount(1, Walk::quietly($check));
    }

    /**
     * In a walk, what was found quietly is told by the next check, and only by it.
     */
    public function testQuietlyAndThenAloud(): void
    {
        $part = new Part('');
        $calls = 0;
        $check = static function () use ($part, &$calls): array {
            return Walk::through('rules', $part, Context::root($part), false, static function () use (&$calls): array {
                ++$calls;

                return [new Violation('a', [], 'told')];
            }, static fn(): bool => false);
        };

        $messages = Walk::apart(static fn(): array => array_map(self::messages(...), [
            Walk::quietly($check),
            Walk::quietly($check),
            $check(),
            Walk::quietly($check),
            $check(),
        ]));

        self::assertSame([['told'], ['value must be valid'], ['told'], ['value must be valid'], ['told']], $messages);
        self::assertSame(3, $calls);
    }

    /**
     * @param list<Violation> $violations
     *
     * @return list<Violation>
     */
    private static function withCode(array $violations, string $code): array
    {
        $found = [];

        foreach ($violations as $violation) {
            $found = [...$found, ...($violation->code === $code ? [$violation] : []), ...self::withCode(array_merge(...$violation->alternatives), $code)];
        }

        return $found;
    }

    private static function parts(string $bottom, int $levels): Part
    {
        $part = new Part($bottom);

        for ($level = 0; $level < $levels; ++$level) {
            $part = new Part('part', $part, $part);
        }

        return $part;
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

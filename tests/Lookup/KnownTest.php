<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Lookup;

use ArrayIterator;
use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Lookup\Items;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Known;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Tests\Fixtures\Lookup\Basket;
use EugeneErg\Assert\Tests\Fixtures\Lookup\Cart;
use EugeneErg\Assert\Tests\Fixtures\Lookup\Identifier;
use EugeneErg\Assert\Tests\Fixtures\Lookup\Item;
use EugeneErg\Assert\Tests\Fixtures\Lookup\NoneRule;
use EugeneErg\Assert\Tests\Fixtures\Lookup\Tables;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use InvalidArgumentException;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * What the data cannot tell is asked once about all of them, and only when the rest holds.
 *
 * @internal
 */
#[CoversClass(Known::class)]
#[CoversClass(Run::class)]
#[CoversClass(Questions::class)]
#[CoversClass(Items::class)]
#[CoversClass(Compiled::class)]
#[CoversClass(Nested::class)]
#[CoversClass(ClassRules::class)]
#[CoversMethod(Assert::class, 'known')]
#[CoversMethod(Chain::class, 'known')]
#[UsesNamespace('EugeneErg\Assert')]
final class KnownTest extends TestCase
{
    /** @var list<list<mixed>> what the function was given each time */
    private array $asked = [];

    #[Override]
    protected function setUp(): void
    {
        Tables::fill(['users' => [7], 'products' => [1, 2, 3], 'coupons' => ['NEW'], 'tags' => [10, 20]]);
    }

    public function testAValue(): void
    {
        $rule = Assert::known(Assert::ref('id'), $this->known(1, 2), 'be a user');

        self::assertSame([], $rule->violations(['id' => 1]));
        self::assertEquals(
            [new Violation('known', ['id'], 'id must be a user', ['value' => 3], template: '{subject} must be a user', arguments: ['subject' => 'id', 'value' => 'id'], paths: ['value' => ['id']])],
            $rule->violations(['id' => 3]),
        );
        self::assertSame(['id must not be a user'], self::messages(Assert::not($rule)->violations(['id' => 1])));
        self::assertSame([], Assert::not($rule)->violations(['id' => 3]));
        self::assertSame([[1], [3], [1], [3]], $this->asked);
        self::assertSame(['value must be known'], self::messages(Assert::that(Assert::value())->known($this->known())->violations(1)));
    }

    /**
     * @param Closure(Rule): Rule $rule
     * @param list<string>        $messages
     * @param list<list<mixed>>   $asked
     */
    #[DataProvider('provideAskedOnceWhenTheRestHoldsCases')]
    public function testAskedOnceWhenTheRestHolds(Closure $rule, mixed $data, array $messages, array $asked): void
    {
        $rule = $rule(Assert::known(Assert::value(), $this->known(1, 2)));

        self::assertSame($messages, self::messages($rule->violations($data)));
        self::assertSame($asked, $this->asked);

        $this->asked = [];
        self::assertSame($messages, self::messages(Assert::compile($rule)->violations($data)), 'compiled');
        self::assertSame($asked, $this->asked, 'compiled');
        self::assertSame($messages === [], Assert::compile($rule)->closure()($data), 'the code alone');
    }

    /**
     * @return iterable<string, array{Closure(Rule): Rule, mixed, list<string>, list<list<mixed>>}>
     */
    public static function provideAskedOnceWhenTheRestHoldsCases(): iterable
    {
        $each = static fn(Rule $known): Rule => Assert::each(Assert::value(), $known);

        yield 'each value once' => [$each, [1, 5, 2, 5, 1], ['[1] must be known', '[3] must be known'], [[1, 5, 2]]];

        yield 'nothing to ask' => [$each, [], [], []];

        yield 'what cannot be asked' => [$each, [1, 1.5, 5], ['[1] must be of type int|string, float given'], []];

        yield 'none of the elements' => [static fn(Rule $known): Rule => Assert::each(Assert::value(), Assert::not($known)), [5, 1, 6], ['[1] must not be known'], [[5, 1, 6]]];

        yield 'keys' => [static fn(Rule $known): Rule => Assert::eachKey(Assert::value(), $known), [1 => 'a', 5 => 'b'], ['[5] must be known'], [[1, 5]]];

        yield 'after the rest of a chain' => [
            static fn(Rule $known): Rule => Assert::each(Assert::value(), Assert::that(Assert::value())->isInt()->lessThan(9)->rule($known)),
            [1, 9, 5],
            ['[1] must be less than 9'],
            [],
        ];

        yield 'in the middle of a chain at once' => [
            static fn(Rule $known): Rule => Assert::each(Assert::value(), Assert::that(Assert::value())->rule($known)->lessThan(2)),
            [1, 2, 5],
            ['[1] must be less than 2', '[2] must be known'],
            [[1], [2], [5]],
        ];

        yield 'beside a rule that fails' => [static fn(Rule $known): Rule => Assert::all($known, Assert::isString(Assert::value())), 5, ['value must be of type string, int given'], []];

        yield 'an or that holds without it' => [static fn(Rule $known): Rule => Assert::any($known, Assert::isInt(Assert::value())), 5, [], []];

        yield 'an or that holds by it' => [static fn(Rule $known): Rule => Assert::any(Assert::isString(Assert::value()), $known), 1, [], [[1]]];

        yield 'an or that fails' => [
            static fn(Rule $known): Rule => Assert::any(Assert::isString(Assert::value()), Assert::all($known, Assert::any(Assert::isString(Assert::value()), Assert::isNull(Assert::value())))),
            5,
            ['value must be of type string, int given or value must be of type string, int given or value must be of type null, int given'],
            [],
        ];

        yield 'an or that fails by it' => [
            static fn(Rule $known): Rule => Assert::each(Assert::value(), Assert::any(Assert::isString(Assert::value()), $known)),
            [1, 5],
            ['[1] must be of type string, int given or [1] must be known'],
            [[1, 5]],
        ];

        yield 'some' => [static fn(Rule $known): Rule => Assert::some(Assert::value(), $known), [5, 2], [], [[5, 2]]];

        yield 'not all' => [static fn(Rule $known): Rule => Assert::not(Assert::all($known, Assert::isInt(Assert::value()))), 1, ['value must not be known or value must not be of type int, int given'], [[1]]];

        yield 'a branch' => [static fn(Rule $known): Rule => Assert::each(Assert::value(), Assert::when(Assert::lessThan(Assert::value(), 5), $known, Assert::not($known))), [1, 4, 6], ['[1] must be known'], [[1, 4, 6]]];

        yield 'a branch without another' => [static fn(Rule $known): Rule => Assert::each(Assert::value(), Assert::when(Assert::lessThan(Assert::value(), 5), $known)), [1, 4, 6], ['[1] must be known'], [[1, 4]]];

        yield 'a condition at once' => [static fn(Rule $known): Rule => Assert::each(Assert::value(), Assert::when($known, Assert::equal(Assert::value(), 1))), [1, 2, 3], ['[1] must be identical to 1'], [[1], [2], [3]]];

        yield 'in the middle of a sequence at once' => [
            static fn(Rule $known): Rule => Assert::each(Assert::value(), new Sequence($known, Assert::isInt(Assert::value()), Assert::lessThan(Assert::value(), 2))),
            [1, 2],
            ['[1] must be less than 2'],
            [[1], [2]],
        ];

        yield 'compiled inside' => [static fn(Rule $known): Rule => Assert::each(Assert::value(), Assert::compile($known)), [1, 5, 6], ['[1] must be known', '[2] must be known'], [[1, 5, 6]]];
    }

    /**
     * A rule of the programmer looks at the violations of the one inside: it is told the answer, not a question.
     */
    public function testARuleOfTheProgrammerIsToldTheAnswer(): void
    {
        $rule = Assert::each(Assert::value(), new NoneRule(Assert::known(Assert::value(), $this->known(1))));

        self::assertSame(['[0] must be none'], self::messages($rule->violations([1, 5])));
        self::assertSame([[1], [5]], $this->asked);

        $class = Assert::each(Assert::value(), new NoneRule(Assert::attributes(Item::class)));

        self::assertSame(['[0] must be none'], self::messages($class->violations([['product' => 1], ['product' => 5]])));
        self::assertSame([['products', [1]], ['products', [5]]], Tables::$asked);
    }

    /**
     * @throws ValidationException
     */
    public function testAttributes(): void
    {
        $data = ['user' => 7, 'items' => [['product' => 1], ['product' => 3, 'coupon' => 'NEW'], ['product' => 1]], 'tags' => [10, 20]];

        self::assertEquals(new Cart(7, [new Item(1), new Item(3, 'NEW'), new Item(1)], [10, 20]), Assert::hydrate(Cart::class, $data));
        self::assertSame([['users', [7]], ['products', [1, 3]], ['coupons', ['NEW']], ['tags', [10, 20]]], Tables::$asked);
        self::assertSame([], Assert::attributes(Cart::class)->violations(new Cart(7, [new Item(1)])));
    }

    public function testAttributesThatFail(): void
    {
        $data = ['user' => 8, 'items' => [['product' => 1], ['product' => 4, 'coupon' => 'OLD']], 'tags' => [30]];

        self::assertSame(
            ['user must exist in users', 'items[1].product must exist in products', 'items[1].coupon must exist in coupons', 'tags[0] must exist in tags'],
            self::messages(Assert::attributes(Cart::class)->violations($data)),
        );
        self::assertCount(4, Tables::$asked);
    }

    public function testNothingIsAskedOfDataThatFail(): void
    {
        // #[Positive] stands after #[Existing], and is checked before
        self::assertSame(
            ['items[1].product must be greater than 0'],
            self::messages(Assert::attributes(Cart::class)->violations(['user' => 8, 'items' => [['product' => 4], ['product' => 0]]])),
        );
        self::assertSame([], Tables::$asked);
    }

    /**
     * The elements of a class that asks are no question themselves: the attribute keeps its place.
     */
    public function testAttributesKeepTheirOrder(): void
    {
        self::assertSame(
            ['items[0].product must be greater than 0', 'items[1].product must be greater than 0'],
            self::messages(Assert::attributes(Basket::class)->violations(['items' => [['product' => 0], ['product' => 0]]])),
        );
    }

    /**
     * A class that asks is not compiled by itself: each row would ask alone.
     */
    public function testALongListAsksOnce(): void
    {
        $items = array_fill(0, 3 * Hot::CHECKS, ['product' => 1]);

        for ($request = 0; $request < 2; ++$request) {
            Tables::$asked = [];
            self::assertSame([], Assert::attributes(Cart::class)->violations(['user' => 7, 'items' => $items]));
            self::assertSame([['users', [7]], ['products', [1]]], Tables::$asked);
        }

        Tables::$asked = [];
        self::assertSame([], Assert::compile(Assert::attributes(Cart::class))->violations(['user' => 7, 'items' => $items]));
        self::assertSame([['users', [7]], ['products', [1]]], Tables::$asked);
    }

    public function testWhatElseTellsTheValue(): void
    {
        $rule = Assert::each(Assert::ref('rows'), Assert::not(Assert::known(
            Assert::ref('slug'),
            function (array $items): iterable {
                $this->asked[] = $items;

                return new ArrayIterator([['tenant' => '2', 'value' => 'a', 'draft' => 0, 'parent' => null, 'more' => 1]]);
            },
            'be taken',
            ['tenant' => Assert::ref('tenant'), 'draft' => false, 'parent' => null],
        )));

        self::assertSame(
            ['rows[1].slug must not be taken'],
            self::messages($rule->violations(['rows' => [['slug' => 'a', 'tenant' => 1], ['slug' => 'a', 'tenant' => 2]]])),
        );
        self::assertSame([[
            ['value' => 'a', 'tenant' => 1, 'draft' => false, 'parent' => null],
            ['value' => 'a', 'tenant' => 2, 'draft' => false, 'parent' => null],
        ]], $this->asked);
    }

    /**
     * @param list<mixed> $found
     */
    #[DataProvider('provideTheSameValueCases')]
    public function testTheSameValue(int|string $value, array $found, bool $known): void
    {
        self::assertSame($known, Assert::known(Assert::value(), static fn(): array => $found)->validate($value));
    }

    /**
     * @return iterable<string, array{int|string, list<mixed>, bool}>
     */
    public static function provideTheSameValueCases(): iterable
    {
        yield 'a number a database gives as a string' => [5, ['5'], true];

        yield 'a string it gives as a number' => ['5', [5], true];

        yield 'an identifier it gives as an object' => ['a-1', [new Identifier('a-1')], true];

        yield 'another string' => ['05', [5], false];

        yield 'another case' => ['a', ['A'], false];

        yield 'null is not an empty string' => ['', [null], false];
    }

    /**
     * @param list<mixed>          $found
     * @param array<string, mixed> $with
     */
    #[DataProvider('provideWhatTheFunctionMayNotReturnCases')]
    public function testWhatTheFunctionMayNotReturn(array $found, array $with, string $message): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage($message);

        Assert::known(Assert::value(), static fn(): array => $found, with: $with)->validate(1);
    }

    /**
     * @return iterable<string, array{list<mixed>, array<string, mixed>, string}>
     */
    public static function provideWhatTheFunctionMayNotReturnCases(): iterable
    {
        yield 'a row' => [[['id' => 1]], [], 'The function of known() returns some of the values it is given, not array.'];

        yield 'a value alone' => [[1], ['tenant' => 1, 'kind' => 2], 'The function of known() is given arrays of "value", "tenant", "kind", and returns some of them, not int.'];

        yield 'a value without what goes with it' => [[['value' => 1, 'kind' => 2]], ['tenant' => 1, 'kind' => 2], 'and returns some of them, not an array of "value", "kind".'];
    }

    public function testTheNameOfTheSubjectIsTaken(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"value" is the subject itself: name the other operand otherwise.');

        Assert::known(Assert::value(), $this->known(), with: ['value' => 1]);
    }

    public function testWhatGoesWithAValueIsAScalar(): void
    {
        self::assertSame(
            ['tenant must be of type null|bool|int|string, array given'],
            self::messages(Assert::known(Assert::ref('id'), $this->known(), with: ['tenant' => Assert::ref('tenant')])->violations(['id' => 1, 'tenant' => []])),
        );
        self::assertSame(
            ['id must be of type int|string, null given', 'tenant must be of type null|bool|int|string, array given'],
            self::messages(Assert::known(Assert::ref('id'), $this->known(), with: ['tenant' => Assert::ref('tenant')])->violations(['tenant' => []])),
        );
        self::assertSame([], $this->asked);
    }

    public function testBothBranchesAskOnce(): void
    {
        $rule = Assert::each(Assert::value(), Assert::when(
            Assert::lessThan(Assert::value(), 5),
            Assert::known(Assert::value(), $this->known(1)),
            Assert::known(Assert::value(), $this->known(6), 'be large'),
        ));

        self::assertSame(['[1] must be known', '[3] must be large'], self::messages($rule->violations([1, 2, 6, 7])));
        self::assertSame([[1, 2], [6, 7]], $this->asked);
    }

    /**
     * Only a rule that asks leaves its code aside: here the code says no, and the rule then tells why.
     */
    public function testACallbackIsNoQuestion(): void
    {
        $calls = 0;
        $rule = Assert::compile(Assert::callback(Assert::value(), static function () use (&$calls): bool {
            ++$calls;

            return false;
        }));

        self::assertCount(1, $rule->violations(1));
        self::assertSame(2, $calls);
    }

    public function testTheQuestionsOfARuleAreFoundOnce(): void
    {
        $rule = Assert::all(Assert::known(Assert::value(), $this->known()));
        $questions = Questions::in($rule);
        Questions::in(Assert::isInt(Assert::value()));

        self::assertSame($questions, Questions::in($rule));
    }

    /**
     * A rule run inside a callback is a check of its own; and an exception leaves nothing behind.
     */
    public function testAnotherCheckInside(): void
    {
        $inner = Assert::each(Assert::value(), Assert::known(Assert::value(), $this->known(1, 2)));
        $outer = Assert::each(Assert::ref('ids'), Assert::known(Assert::value(), $this->known(7)));
        $rule = Assert::all(Assert::callback(Assert::ref('inner'), $inner->validate(...)), $outer);

        self::assertTrue($rule->validate(['inner' => [1, 2], 'ids' => [7, 7]]));
        self::assertSame([[1, 2], [7]], $this->asked);

        $broken = Assert::all($outer, Assert::callback(Assert::value(), static fn(): bool => throw new RuntimeException('broken')));

        try {
            $broken->validate(['ids' => [7]]);
            self::fail('The callback throws.');
        } catch (RuntimeException $exception) {
            self::assertSame('broken', $exception->getMessage());
        }

        // a rule checked with no root: at once, though the same rule waited in the check that broke
        self::assertSame([], $outer->check(Context::root(['ids' => [7]])));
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

    /**
     * @return Closure(list<mixed>): list<mixed>
     */
    private function known(int|string ...$known): Closure
    {
        return function (array $values) use ($known): array {
            $this->asked[] = $values;

            return array_values(array_intersect($known, array_filter($values, is_scalar(...))));
        };
    }
}

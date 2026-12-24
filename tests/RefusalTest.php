<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Attributes\Reading;
use EugeneErg\Assert\Messages\DictionaryFormatter;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Promises\Inspector;
use EugeneErg\Assert\Rules\Makes;
use EugeneErg\Assert\Tests\Fixtures\Reading\Blue;
use EugeneErg\Assert\Tests\Fixtures\Reading\Filter;
use EugeneErg\Assert\Tests\Fixtures\Reading\Money;
use EugeneErg\Assert\Tests\Fixtures\Reading\None;
use EugeneErg\Assert\Tests\Fixtures\Reading\Range;
use EugeneErg\Assert\Tests\Fixtures\Reading\Red;
use EugeneErg\Assert\Tests\Fixtures\Reading\Search;
use EugeneErg\Assert\Unchecked;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * A method of #[FromData] that checks what is inside its value: what is wrong there is told at its place in all the
 * data, and the method is called once for each value.
 *
 * @internal
 */
#[CoversClass(FromData::class)]
#[CoversClass(Reading::class)]
#[CoversClass(Once::class)]
#[CoversClass(Makes::class)]
#[CoversClass(Violation::class)]
#[CoversClass(Inspector::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class RefusalTest extends TestCase
{
    private const array RANGE = ['is' => 'range', 'from' => 1, 'to' => 2];

    /**
     * All at once, whichever way the data are checked.
     *
     * @throws ValidationException
     */
    public function testWhatIsWrongInsideIsToldAtItsPlace(): void
    {
        $data = [
            'filter' => ['is' => 'none', 'of' => [self::RANGE, ['is' => 'range', 'to' => '5']]],
            'more' => [['is' => 'range', 'from' => 2, 'to' => 1], ['is' => 'range', 'from' => 1, 'to' => 2, 'unit' => 'month'], ['is' => 'other']],
        ];
        $expected = [
            'filter.of[1].from must exist',
            'filter.of[1].to must be of type int, string given',
            'more[0].to must be greater than more[0].from',
            'length of more[1].unit must be less than or equal to 3',
            'more[2] must be valid',
        ];
        $rule = Assert::attributes(Search::class);

        self::assertSame($expected, self::messages($rule->violations($data)));
        self::assertSame($expected, self::messages(Assert::compile($rule)->violations($data)));
        self::assertSame($expected, self::messages(Assert::inspect(Search::class, $data)->violations));

        $this->expectExceptionMessage(implode(PHP_EOL, $expected));

        Assert::hydrate(Search::class, $data);
    }

    /**
     * A translation names the values by their paths, so those are of all the data too.
     */
    public function testTheViolationIsWholeAtItsPlace(): void
    {
        $violation = self::only(Assert::attributes(Search::class)->violations(['filter' => ['is' => 'range', 'from' => 2, 'to' => 1]]));

        self::assertSame('greaterThan', $violation->code);
        self::assertSame(['filter', 'to'], $violation->path);
        self::assertSame(['filter', 'from'], $violation->paths['limit'] ?? null);
        self::assertSame(['subject' => 'filter.to', 'limit' => 'filter.from'], array_intersect_key($violation->arguments, ['subject' => 0, 'limit' => 0]));
        self::assertSame('{subject} must be greater than {limit}', $violation->template);
        self::assertSame(2, $violation->parameters['limit'] ?? null);
        self::assertSame(
            'the end must be greater than the start',
            (new DictionaryFormatter([]))->withNames(['filter.to' => 'the end', 'filter.from' => 'the start'])->format($violation, 'en'),
        );
    }

    /**
     * "or" holds the violations of each alternative; what names no value of the data stays as it is.
     */
    public function testAViolationAtAnotherPlace(): void
    {
        $any = Assert::any(Assert::isInt(Assert::ref('a')), Assert::equal(Assert::ref('b'), 'value'));
        $violation = self::only($any->violations(['a' => 'x', 'b' => 'y']));

        self::assertSame($violation, $violation->within([]));

        $moved = $violation->within(['in', 0]);

        self::assertSame(Violation::ANY, $moved->code);
        self::assertSame('in[0].a must be of type int, string given or in[0].b must be identical to "value"', $moved->message);
        self::assertSame(['in', 0, 'b'], self::only($moved->alternatives[1] ?? [])->path);

        $below = self::only(Assert::greaterThan(Assert::ref('a', 'b'), Assert::ref('c', 'd'))->violations(['a' => ['b' => 1], 'c' => ['d' => 2]]))->within(['in', 0]);

        self::assertSame('in[0].a.b must be greater than in[0].c.d', $below->message);
        self::assertSame(['value' => ['in', 0, 'a', 'b'], 'limit' => ['in', 0, 'c', 'd']], $below->paths);

        // no name of the data, though it ends as one
        $type = new Violation('type', [], '', template: '{subject} must be of type {type}', arguments: ['subject' => 'value', 'type' => 'App\value']);

        self::assertSame('in must be of type App\value', $type->within(['in'])->message);

        $told = static fn(Violation $violation): string => $violation->within(['in'])->message;

        self::assertSame(
            ['in must be of type int, string given', 'length of in must be greater than 5', '1 must be greater than 2', 'in[0] must be of type int, null given'],
            array_map($told, [
                ...Assert::isInt(Assert::value())->violations('abc'),
                ...Assert::greaterThan(Assert::length(Assert::value()), 5)->violations('abc'),
                ...Assert::greaterThan(1, 2)->violations(),
                ...Assert::isInt(Assert::ref(0))->violations([null]),
            ]),
        );

        $negated = self::only(Assert::not(Assert::isInt(Assert::ref('a')))->violations(['a' => 1]));
        self::assertTrue($negated->within(['in'])->negated);
    }

    /**
     * Twice at each level, checked and built, would be a million calls for a tree of twenty.
     *
     * @throws ValidationException
     */
    public function testTheMethodIsCalledOnceForEachValue(): void
    {
        $tree = self::RANGE;

        for ($level = 1; $level < 20; ++$level) {
            $tree = ['is' => 'none', 'of' => [$tree]];
        }

        self::assertSame(20, self::calls(static fn(): object => Assert::hydrate(Filter::class, $tree)));
        self::assertSame(20, self::calls(static fn(): object => Assert::hydrate(Search::class, ['filter' => $tree])));

        // a type of several classes is checked again, to tell which it is
        $search = null;
        self::assertSame(3, self::calls(static function () use (&$search): void {
            $search = Assert::hydrate(Search::class, ['filter' => self::RANGE, 'more' => [self::RANGE], 'either' => self::RANGE]);
        }));
        self::assertInstanceOf(Range::class, $search?->either);
        self::assertInstanceOf(Money::class, Assert::hydrate(Search::class, ['filter' => self::RANGE, 'either' => '1.00 EUR'])->either);
    }

    /**
     * @throws ValidationException
     */
    public function testEachValueIsAnObjectOfItsOwn(): void
    {
        $other = ['is' => 'range', 'from' => 5, 'to' => 7];
        $search = Assert::hydrate(Search::class, ['filter' => self::RANGE, 'more' => [self::RANGE, $other, self::RANGE]]);

        self::assertEquals([new Range(1, 2), new Range(5, 7), new Range(1, 2)], $search->more);
        self::assertCount(4, array_unique(array_map(spl_object_id(...), [$search->filter, ...$search->more])));
    }

    /**
     * The constructor takes them in another order than they are checked, by one method of their parent.
     *
     * @throws ValidationException
     */
    public function testAnAnswerIsOfItsClass(): void
    {
        $class = new class (Blue::of(Money::parse('1.00 EUR')), Red::of(Money::parse('1.00 EUR'))) {
            public Red $red;
            public Blue $blue;

            public function __construct(Blue $blue, Red $red)
            {
                $this->red = $red;
                $this->blue = $blue;
            }
        };

        $made = Assert::hydrate($class::class, ['red' => '2.00 EUR', 'blue' => '2.00 EUR']);

        self::assertEquals([Money::parse('2.00 EUR'), Money::parse('2.00 EUR')], [$made->red->price, $made->blue->price]);
    }

    /**
     * The answer about one value is none about another.
     */
    public function testAValueThatWasNotAskedAbout(): void
    {
        self::assertSame(['made of 2', 'checked 1'], Once::over(
            static function (): void {
                Once::refusal('method', 1, static fn(): array => ['checked 1', null]);
            },
            static fn(): array => [
                Once::make('method', 2, static fn(): string => 'made of 2'),
                Once::make('method', 1, static fn(): string => 'made of 1'),
            ],
        ));
    }

    /**
     * What is checked and not built is asked each time, before and after data that were refused.
     *
     * @throws ValidationException
     */
    public function testAnAnswerIsOfOneObjectOnly(): void
    {
        $rule = Assert::attributes(Search::class);
        $data = ['filter' => self::RANGE];

        self::assertSame(2, self::calls(static fn(): array => [$rule->violations($data), $rule->violations($data)]));

        try {
            Assert::hydrate(Search::class, ['filter' => ['is' => 'other']]);
            self::fail('There is no such filter.');
        } catch (ValidationException) {
            self::assertNotSame(Assert::hydrate(Search::class, $data)->filter, Assert::hydrate(Search::class, $data)->filter);
        }
    }

    /**
     * With no $refuses the method is asked only when the object is built, and what it throws is its own.
     *
     * @throws ValidationException
     */
    public function testAMethodThatRefusesNothing(): void
    {
        $class = new class (new None([])) {
            public function __construct(#[FromData(Search::class, 'only')] public object $filter) {}
        };

        self::assertSame([], Assert::attributes($class::class)->violations(['filter' => ['is' => 'other']]));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageMatches('/^filter must be valid$/');

        Assert::hydrate($class::class, ['filter' => ['is' => 'other']]);
    }

    public function testNegated(): void
    {
        $rule = Assert::not(new Makes(Assert::ref('a'), static fn(mixed $value): ?array => $value === 1 ? null : Assert::isInt(Assert::value())->violations($value)));

        self::assertSame([], $rule->violations(['a' => 'b']));

        $violation = self::only($rule->violations(['a' => 1]));

        self::assertSame('a must not be valid', $violation->message);
        self::assertSame(['callback', ['a'], true, ['value' => 1]], [$violation->code, $violation->path, $violation->negated, $violation->parameters]);
    }

    /**
     * What a promise is inside of, only its object tells.
     */
    public function testAPromiseInside(): void
    {
        $inspection = Assert::inspect(Search::class, ['filter' => ['is' => 'none', 'of' => new Promise(None::class)], 'more' => [['is' => 'other']]]);

        self::assertSame(['more[0] must be valid'], self::messages($inspection->violations));
        self::assertEquals([new Unchecked(['filter'], 'callback')], $inspection->unchecked);
    }

    /**
     * @param callable(): mixed $code
     */
    private static function calls(callable $code): int
    {
        Filter::$calls = 0;
        $code();

        return Filter::$calls;
    }

    /**
     * @param list<Violation> $violations
     */
    private static function only(array $violations): Violation
    {
        self::assertCount(1, $violations);

        return $violations[0];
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

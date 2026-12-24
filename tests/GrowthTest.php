<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Checks;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Promises\Inspector;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Tests\Fixtures\Growth\All;
use EugeneErg\Assert\Tests\Fixtures\Growth\Other;
use EugeneErg\Assert\Tests\Fixtures\Growth\Guests;
use EugeneErg\Assert\Tests\Fixtures\Growth\Bush;
use EugeneErg\Assert\Tests\Fixtures\Growth\Client;
use EugeneErg\Assert\Tests\Fixtures\Growth\Counter;
use EugeneErg\Assert\Tests\Fixtures\Growth\Deal;
use EugeneErg\Assert\Tests\Fixtures\Growth\Seller;
use EugeneErg\Assert\Tests\Fixtures\Growth\North;
use EugeneErg\Assert\Tests\Fixtures\Growth\One;
use EugeneErg\Assert\Tests\Fixtures\Growth\Rows;
use EugeneErg\Assert\Tests\Fixtures\Growth\Stairs;
use EugeneErg\Assert\Tests\Fixtures\Growth\Whole;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionClass;
use ReflectionException;
use EugeneErg\Assert\Rule;

/**
 * The data come from anyone, so a check must take no longer than the data are large. What would double at each level
 * would not end here: the data are deep enough for that.
 *
 * @internal
 */
#[CoversClass(Findings::class)]
#[CoversClass(Inward::class)]
#[CoversClass(AnyOf::class)]
#[CoversClass(Nested::class)]
#[CoversClass(Inspector::class)]
#[CoversClass(Hot::class)]
#[CoversClass(Checks::class)]
#[CoversClass(Hydration::class)]
#[CoversClass(Run::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class GrowthTest extends TestCase
{
    private const int LEVELS = 60;

    /** seconds: far more than it takes, far less than it would if it grew as the square */
    private const int LONG = 5;

    /**
     * @param Closure(array<string, mixed>): mixed $check
     */
    #[DataProvider('provideATreeOfUnionsCases')]
    public function testATreeOfUnions(Closure $check, int $times): void
    {
        foreach (['one', 'wrong'] as $bottom) {
            Counter::$calls = 0;
            $check(self::tree('one', $bottom));

            self::assertLessThanOrEqual($times * self::LEVELS, Counter::$calls);
        }
    }

    /**
     * @return iterable<string, array{Closure(array<string, mixed>): mixed, int}> and how many times each level may be asked
     */
    public static function provideATreeOfUnionsCases(): iterable
    {
        // by the class of the root and by each of the two classes of the union
        yield 'violations' => [static fn(array $data): array => Assert::attributes(One::class)->violations($data), 3];

        $compiled = Assert::compile(Assert::attributes(One::class));

        // and by code first
        yield 'compiled' => [static fn(array $data): array => $compiled->violations($data), 6];

        yield 'inspect' => [static fn(array $data): object => Assert::inspect(One::class, $data), 3];

        yield 'negated' => [static fn(array $data): array => Assert::not(Assert::attributes(One::class))->violations($data), 3];

        // to check, and to tell the class while the object is built
        yield 'hydrate' => [static function (array $data): void {
            try {
                Assert::hydrate(One::class, $data);
            } catch (ValidationException) {
            }
        }, 5];
    }

    /**
     * @param Closure(array<string, mixed>): array<string, mixed> $level
     *
     * @throws ValidationException
     */
    #[DataProvider('provideATreeInListsCases')]
    public function testATreeInLists(Closure $level): void
    {
        $data = ['type' => 'one'];

        for ($depth = 1; $depth < self::LEVELS; ++$depth) {
            $data = ['kind' => 'bush'] + $level(['end' => $data]);
        }

        Counter::$calls = 0;
        Assert::hydrate(Bush::class, $data);

        // to check, and to tell the class while the object is built
        self::assertLessThanOrEqual(2 * self::LEVELS, Counter::$calls);
    }

    /**
     * @return iterable<string, array{Closure(array<string, mixed>): array<string, mixed>}>
     */
    public static function provideATreeInListsCases(): iterable
    {
        yield 'a list' => [static fn(array $twig): array => ['list' => [$twig]]];

        yield 'a list of lists' => [static fn(array $twig): array => ['lists' => [[$twig]]]];

        yield 'a collection' => [static fn(array $twig): array => ['twigs' => [$twig]]];
    }

    /**
     * A class asked twice about one place, in two ways: the answers are not mixed.
     */
    public function testTheWaysToAsk(): void
    {
        $rule = Assert::attributes(One::class);

        self::assertCount(1, Assert::all($rule, Assert::not($rule))->violations(['type' => 'one']));

        // by code first, which tells only that something is wrong
        $rule = Assert::attributes(Guests::class);

        for ($time = 0; $time < 2 * Hot::CHECKS; ++$time) {
            self::assertSame(['guests.members must exist or guests.name must be of type string, int given'], self::messages($rule->violations(['guests' => ['name' => 5]])));
        }
    }

    /**
     * The nearest class is not told while another is not known: it may be the one.
     */
    public function testALongListOfPromises(): void
    {
        $inspection = Assert::inspect(Guests::class, ['guests' => ['members' => array_fill(0, 1000, new Promise(Other::class))]]);

        self::assertSame([], $inspection->violations);
        self::assertCount(1000, $inspection->unchecked);
    }

    /**
     * What is wrong whichever class is meant is told once.
     */
    public function testWhatIsToldOfATreeOfUnions(): void
    {
        $data = ['type' => 'one', 'node' => ['type' => 'all', 'node' => ['type' => 'wrong']]];

        foreach ([Assert::attributes(One::class)->violations($data), Assert::inspect(One::class, $data)->violations] as $violations) {
            self::assertSame(
                ['node.node.type must be identical to "all" or node.node.type must be identical to "one"'],
                self::messages($violations),
            );
        }
    }

    /**
     * With nothing in common all the ways would be told, twice as many at each level; the nearest is told.
     */
    public function testWhatIsToldOfUnionsOfDifferentClasses(): void
    {
        foreach (['north', 'east', 'south', 'wrong'] as $type) {
            $violations = Assert::attributes(North::class)->violations(self::tree($type, 'wrong'));

            self::assertNotSame([], $violations);
            self::assertLessThan(100_000, \strlen(implode('', self::messages($violations))));
        }
    }

    /**
     * Two questions in the same words are not one, and an answer is not kept for the next time.
     *
     * @throws ValidationException
     */
    public function testQuestionsInAUnion(): void
    {
        $deal = Assert::hydrate(Deal::class, ['with' => ['id' => 2, 'friend' => ['id' => 1, 'friend' => ['id' => 2]]]]);

        self::assertEquals(new Deal(new Seller(2, new Client(1, new Seller(2)))), $deal);

        $rule = Assert::attributes(Deal::class);
        $chain = ['id' => 1];

        for ($level = 1; $level < self::LEVELS; ++$level) {
            $chain = ['id' => 2, 'friend' => $chain];
        }

        self::assertSame([], $rule->violations(['with' => $chain]));
        self::assertSame(['with.id must be known or with.id must be known'], self::messages($rule->violations(['with' => ['id' => 3]])));
        self::assertSame(['with.friend.id must be known or with.friend.id must be known'], self::messages($rule->violations(['with' => ['id' => 1, 'friend' => ['id' => 3]]])));
    }

    /**
     * What a class says when it looks around is asked at each place anew.
     */
    public function testAClassThatLooksAround(): void
    {
        $rule = Assert::attributes(Whole::class);

        self::assertSame([], $rule->violations(['part' => ['size' => 4]]));
        self::assertSame(['part.size must be less than limit or part.name must exist'], self::messages(
            $rule->violations(['part' => ['size' => 4], 'limit' => 4]),
        ));
    }

    /**
     * Code and then the rule at each level: what is found is not kept for a class that looks around.
     */
    public function testATreeThatLooksAround(): void
    {
        $rule = Assert::attributes(Stairs::class);

        for ($time = 0; $time < 2 * Hot::CHECKS; ++$time) {
            self::assertSame([], $rule->violations(['limit' => 2, 'step' => ['size' => 1, 'limit' => 2, 'step' => ['size' => 1, 'limit' => 2]]]));
        }

        $step = ['size' => 2, 'limit' => 2];

        for ($level = 1; $level < self::LEVELS; ++$level) {
            $step = ['size' => 1, 'limit' => 2, 'step' => $step];
        }

        $place = str_repeat('step.', self::LEVELS - 1);

        self::assertSame(
            ["{$place}step.size must be less than {$place}limit"],
            self::messages($rule->violations(['limit' => 2, 'step' => $step])),
        );
    }

    /**
     * @throws ValidationException
     */
    public function testALongList(): void
    {
        $rows = array_map(static fn(int $number): array => ['name' => 'row ' . $number], range(1, 40_000));
        $start = hrtime(true);

        self::assertCount(40_000, Assert::hydrate(Rows::class, ['rows' => $rows])->rows);
        self::assertCount(1, Assert::attributes(Rows::class)->violations(['rows' => [...$rows, $rows[0] ?? []]]));
        self::assertLessThan(self::LONG, (hrtime(true) - $start) / 1e9);
    }

    /**
     * A pattern that tries a string in many ways is found by a long one that almost passes.
     *
     * @throws ReflectionException
     */
    #[DataProvider('provideALongStringCases')]
    public function testALongString(string $rule): void
    {
        $method = new ReflectionMethod(Assert::class, $rule);
        $start = hrtime(true);

        foreach (['a', '0', '.', '-', ':', '/', ' ', 'a.', 'a-', '1:', '0.', '%41', '{', '[', '"', '\\', '1D', 'a='] as $part) {
            foreach (['', 'http://', 'a@', 'P', '{"a":'] as $before) {
                $rule = $method->invoke(null, Assert::value());
                self::assertInstanceOf(Rule::class, $rule);
                $rule->validate($before . str_repeat($part, 20_000) . '!');
            }
        }

        self::assertLessThan(self::LONG, (hrtime(true) - $start) / 1e9);
    }

    /**
     * @return iterable<string, array{string}> the rules about one value
     */
    public static function provideALongStringCases(): iterable
    {
        foreach ((new ReflectionClass(Assert::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getNumberOfRequiredParameters() === 1 && ($method->getParameters()[0] ?? null)?->getName() === 'subject' && (string) $method->getReturnType() === Predicate::class) {
                yield $method->getName() => [$method->getName()];
            }
        }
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
     * @return array<string, mixed>
     */
    private static function tree(string $type, string $bottom): array
    {
        $tree = ['type' => $bottom];

        for ($level = 1; $level < self::LEVELS; ++$level) {
            $tree = ['type' => $type, 'node' => $tree];
        }

        return $tree;
    }
}

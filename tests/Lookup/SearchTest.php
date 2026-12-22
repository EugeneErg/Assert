<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Lookup;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Field;
use EugeneErg\Assert\Lookup\Search;
use EugeneErg\Assert\Tests\Fixtures\Lookup\People;
use EugeneErg\Assert\Violation;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * Which values have a row: by one query, and as the database compares.
 *
 * @internal
 */
#[CoversClass(Search::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class SearchTest extends TestCase
{
    private People $people;

    #[Override]
    protected function setUp(): void
    {
        $this->people = new People([
            ['id' => '1', 'value' => 'ann', 'team' => '1', 'active' => '1'],
            ['id' => '2', 'value' => 'bob', 'team' => null, 'active' => '0'],
            ['id' => '3', 'value' => 'eve', 'team' => '2', 'active' => '1'],
        ]);
    }

    /**
     * @param list<int|string>                                 $values
     * @param list<string>                                     $unknown
     * @param list<array<string, non-empty-list<null|string>>> $queries
     * @param list<string>                                     $single
     */
    #[DataProvider('provideValuesCases')]
    public function testValues(string $column, array $values, array $unknown, array $queries, array $single): void
    {
        $rule = Assert::each(Assert::value(), (new Search($this->people, $column))->rule(Assert::value(), 'be there'));

        self::assertSame($unknown, self::messages($rule->violations($values)));
        self::assertSame($queries, $this->people->queries);
        self::assertSame($single, array_map(static fn(array $asked): ?string => $asked[0][$column] ?? null, $this->people->single));
    }

    /**
     * @return iterable<string, array{string, list<int|string>, list<string>, list<array<string, list<string>>>, list<string>}>
     */
    public static function provideValuesCases(): iterable
    {
        yield 'written as the rows' => ['value', ['ann', 'zoe', 'eve', 'ann'], ['[1] must be there'], [['value' => ['ann', 'zoe', 'eve']]], []];

        yield 'numbers as strings' => ['id', [1, '1', 7], ['[2] must be there'], [['id' => ['1', '7']]], []];

        yield 'in another case' => ['value', ['ann', 'BOB', 'zoe'], ['[2] must be there'], [['value' => ['ann', 'BOB', 'zoe']]], ['BOB', 'zoe']];
    }

    public function testManyValues(): void
    {
        $rule = Assert::each(Assert::value(), (new Search($this->people, 'id'))->rule(Assert::value(), 'be there'));

        self::assertCount(1000, $rule->violations([...range(4, 1003), 1]));
        self::assertSame([500, 500, 1], array_map(static fn(array $query): int => \count($query['id'] ?? []), $this->people->queries));
    }

    /**
     * @param list<array<string, null|bool|int|string>> $rows
     * @param list<string>                              $taken
     */
    #[DataProvider('provideRowsCases')]
    public function testRows(array $rows, array $taken, int $single): void
    {
        $search = new Search($this->people, 'value', ['team' => new Field('team'), 'active' => true], new Field('id'));

        self::assertSame($taken, self::messages(Assert::each(Assert::value(), Assert::not($search->rule(Assert::ref('name'), 'be taken')))->violations($rows)));
        self::assertCount(1, $this->people->queries);
        self::assertCount($single, $this->people->single);
    }

    /**
     * @return iterable<string, array{list<array<string, null|bool|int|string>>, list<string>, int}>
     */
    public static function provideRowsCases(): iterable
    {
        yield 'taken' => [[['name' => 'ann', 'team' => 1]], ['[0].name must not be taken'], 0];

        yield 'in another team' => [[['name' => 'ann', 'team' => 2]], [], 0];

        yield 'not active' => [[['name' => 'bob']], [], 0];

        yield 'its own row' => [[['name' => 'ann', 'team' => 1, 'id' => 1]], [], 0];

        yield 'its own row in another case' => [[['name' => 'Ann', 'team' => 1, 'id' => 1]], [], 1];

        yield 'the row of another' => [[['name' => 'ann', 'team' => 1, 'id' => 2]], ['[0].name must not be taken'], 0];

        // "eve" of 2 is found, and is the row of neither
        yield 'a row of no item' => [[['name' => 'eve', 'team' => 1], ['name' => 'ann', 'team' => 2], ['name' => 'ann', 'team' => 1]], ['[2].name must not be taken'], 2];
    }

    public function testEachValueOfAColumnIsGivenOnce(): void
    {
        $search = new Search($this->people, 'value', ['team' => new Field('team'), 'active' => false]);
        $rule = Assert::each(Assert::value(), $search->rule(Assert::ref('name'), 'be there'));

        self::assertSame(['[1].name must be there', '[2].name must be there'], self::messages($rule->violations([['name' => 'bob'], ['name' => 'bob', 'team' => ''], ['name' => 'ann', 'team' => 1], ['name' => 'bob', 'team' => null]])));
        self::assertSame([['value' => ['bob', 'ann'], 'team' => [null, '', '1'], 'active' => ['0']]], $this->people->queries);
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

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Promises\Hidden;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\TypeRules;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Tests\Fixtures\Collections\Ids;
use EugeneErg\Assert\Tests\Fixtures\Collections\Member;
use EugeneErg\Assert\Tests\Fixtures\Collections\Members;
use EugeneErg\Assert\Tests\Fixtures\Collections\MembersByRole;
use EugeneErg\Assert\Tests\Fixtures\Collections\Seats;
use EugeneErg\Assert\Tests\Fixtures\Collections\Team;
use EugeneErg\Assert\Violation;
use EugeneErg\Collections\ImmutableList;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Attributes\Length;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Pruning;
use EugeneErg\Assert\Compilation\Runtime;
use EugeneErg\Assert\Compilation\Slot;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\Logic;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use EugeneErg\Assert\Types;
use EugeneErg\Assert\Checks;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Calls;
use EugeneErg\Assert\Attributes\Reading;

/**
 * Collections of eugeneerg/collections in properties: an array they are built from is checked element by element,
 * by the types the collections declare.
 *
 * @internal
 */
#[CoversClass(ClassRules::class)]
#[CoversClass(TypeRules::class)]
#[CoversClass(EachKey::class)]
#[UsesClass(Reading::class)]
#[UsesClass(Calls::class)]
#[CoversMethod(Assert::class, 'eachKey')]
#[UsesClass(Assert::class)]
#[UsesClass(Builtins::class)]
#[UsesClass(Length::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Compiler::class)]
#[UsesClass(Pruning::class)]
#[UsesClass(Slot::class)]
#[UsesClass(Runtime::class)]
#[UsesClass(Compiled::class)]
#[UsesClass(Context::class)]
#[UsesClass(\EugeneErg\Assert\Expressions\Length::class)]
#[UsesClass(Literal::class)]
#[UsesClass(Operand::class)]
#[UsesClass(Operands::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Format::class)]
#[UsesClass(Checks::class)]
#[UsesClass(Guards::class)]
#[UsesClass(Message::class)]
#[UsesClass(AllOf::class)]
#[UsesClass(AnyOf::class)]
#[UsesClass(Each::class)]
#[UsesClass(Logic::class)]
#[UsesClass(Nested::class)]
#[UsesClass(Not::class)]
#[UsesClass(Predicate::class)]
#[UsesClass(Sequence::class)]
#[UsesClass(When::class)]
#[UsesClass(Types::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Rule::class)]
#[UsesClass(Hot::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Walk::class)]
#[UsesClass(Findings::class)]
#[UsesClass(Session::class)]
#[UsesClass(Hidden::class)]
#[UsesClass(Inward::class)]
final class CollectionsTest extends TestCase
{
    private const array VALID = [
        'title' => 'red',
        'members' => [['name' => 'Ann']],
        'roles' => ['lead' => ['name' => 'Bob']],
        'ids' => [1, 2],
        'seats' => [null, ['name' => 'Eve']],
    ];

    private const string MEMBER = 'array|EugeneErg\Assert\Tests\Fixtures\Collections\Member';

    public function testValidDataPasses(): void
    {
        self::assertSame([], $this->messages(self::VALID + [
            'scores' => ['lead' => 1.5, 'dev' => ['name' => 'Dan']],
            'byMember' => ['a' => 1, 'b' => 'x', 'c' => null],
            'even' => [2, 4],
            'groups' => [[['name' => 'A']], []],
            'tree' => [1, [2, [3]]],
            'anything' => ['2026-12-11'],
            'picks' => ['dev', ['name' => 'Ann'], 3],
        ]));
    }

    public function testBuiltObjectsPass(): void
    {
        self::assertSame([], $this->messages(new Team(
            'red',
            Members::of(new Member('Ann')),
            MembersByRole::fromIterable([]),
            Ids::of(1),
            Seats::of(null),
            Members::empty(),
        )));
    }

    /**
     * @param array<string, mixed>                  $override
     * @param list<array{list<int|string>, string}> $violations
     */
    #[DataProvider('provideInvalidElementsAreReportedCases')]
    public function testInvalidElementsAreReported(array $override, array $violations): void
    {
        $rule = Assert::attributes(Team::class);

        self::assertSame($violations, self::paths($rule->violations($override + self::VALID)));
        self::assertSame($violations, self::paths(Assert::compile($rule)->violations($override + self::VALID)));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<array{list<int|string>, string}>}>
     */
    public static function provideInvalidElementsAreReportedCases(): iterable
    {
        yield 'list: an element breaks its attributes' => [['members' => [['name' => '']]], [
            [['members', 0, 'name'], 'length of members[0].name must be greater than or equal to 1 and less than or equal to 10'],
        ]];

        yield 'list: an element of a wrong type' => [['members' => [42]], [
            [['members', 0], 'members[0] must be of type ' . self::MEMBER . ', int given'],
        ]];

        yield 'list: not an array' => [['members' => 5], [
            [['members'], 'members must be of type array|EugeneErg\Assert\Tests\Fixtures\Collections\Members, int given'],
        ]];

        yield 'map: a value breaks its attributes' => [['roles' => ['lead' => ['name' => '']]], [
            [['roles', 'lead', 'name'], 'length of roles.lead.name must be greater than or equal to 1 and less than or equal to 10'],
        ]];

        yield 'map: a key of a wrong type, and a value too' => [['roles' => [7 => ['name' => '']]], [
            [['roles', 7], 'roles[7] must be of type string, int given'],
            [['roles', 7, 'name'], 'length of roles[7].name must be greater than or equal to 1 and less than or equal to 10'],
        ]];

        yield 'set: an element of a wrong type' => [['ids' => [1, 'two']], [
            [['ids', 1], 'ids[1] must be of type int, string given'],
        ]];

        yield 'null or a class: a wrong member' => [['seats' => [['name' => '']]], [
            [['seats', 0, 'name'], 'length of seats[0].name must be greater than or equal to 1 and less than or equal to 10'],
        ]];

        yield 'a nullable property' => [['reserve' => [42]], [
            [['reserve', 0], 'reserve[0] must be of type ' . self::MEMBER . ', int given'],
        ]];

        yield 'keys of an enum, values of a type or a class' => [['scores' => ['boss' => 1.5, 'dev' => 1]], [
            [['scores', 'boss'], 'scores.boss must be one of ["lead", "dev"]'],
            [[], 'scores.dev must be of type float, int given or scores.dev must be of type ' . self::MEMBER . ', int given'],
        ]];

        yield 'keys of a class are not checked' => [['byMember' => ['a' => 1, 'c' => 1.5]], [
            [['byMember', 'c'], 'byMember.c must be of type int|string|null, float given'],
        ]];

        yield 'a type of a callback' => [['even' => [2, 3]], [
            [['even', 1], 'even[1] must be an even number'],
        ]];

        yield 'collections in a collection' => [['groups' => [[[42]], 5]], [
            [['groups', 0, 0, 'name'], 'groups[0][0].name must exist'],
            [['groups', 1], 'groups[1] must be of type array|EugeneErg\Assert\Tests\Fixtures\Collections\Members, int given'],
        ]];

        yield 'dates' => [['dates' => ['2026-12-12', 'x', 5]], [
            [[], 'dates[1] must be a date and time (RFC 3339) or dates[1] must be a date (YYYY-MM-DD)'],
            [['dates', 2], 'dates[2] must be of type string, int given'],
        ]];

        yield 'a collection in itself' => [['tree' => [[2, ['x']]]], [
            [[], 'tree[0] must be of type int, array given or tree[0][1] must be of type int, array given or tree[0][1][0] must be of type int, string given or tree[0][1][0] must be of type array|EugeneErg\Assert\Tests\Fixtures\Collections\Tree, string given'],
        ]];
    }

    public function testACollectionOfItsOwn(): void
    {
        self::assertSame(
            [[['lead', 'name'], 'lead.name must exist']],
            self::paths(Assert::attributes(MembersByRole::class)->violations(['lead' => []])),
        );
        self::assertSame([], Assert::attributes(Seats::class)->violations(Seats::of(null)));
        // the base class holds anything: nothing to check
        self::assertNull(ClassRules::of(ImmutableList::class));
    }

    /**
     * @param list<array{list<int|string>, string}> $violations
     */
    #[DataProvider('provideEachKeyCases')]
    public function testEachKey(mixed $data, array $violations): void
    {
        self::assertSame($violations, self::paths(Assert::eachKey(Assert::value(), Assert::isString(Assert::value()))->violations($data)));
    }

    /**
     * @return iterable<string, array{mixed, list<array{list<int|string>, string}>}>
     */
    public static function provideEachKeyCases(): iterable
    {
        yield 'keys of an array' => [['a' => 1, 2 => 2, 'b' => 3], [[[2], '[2] must be of type string, int given']]];

        yield 'keys of a generator' => [(static function () {
            yield 'a' => 1;

            yield 2.5 => 2;

            yield 3 => 3;
        })(), [[[1], '[1] must be of type string, float given'], [[3], '[3] must be of type string, int given']]];

        yield 'not iterable' => [5, [[[], 'value must be of type iterable, int given']]];
    }

    public function testEachKeyNegated(): void
    {
        $rule = Assert::not(Assert::eachKey(Assert::value(), Assert::isString(Assert::value())));

        self::assertSame([], $rule->violations(['a' => 1, 2 => 2]));
        self::assertSame([[[], 'value must contain at least one element']], self::paths($rule->violations([])));
    }

    /**
     * @return list<string>
     */
    private function messages(mixed $data): array
    {
        return array_map(static fn(Violation $violation): string => $violation->message, Assert::attributes(Team::class)->violations($data));
    }

    /**
     * @param list<Violation> $violations
     *
     * @return list<array{list<int|string>, string}>
     */
    private static function paths(array $violations): array
    {
        return array_map(static fn(Violation $violation): array => [$violation->path, $violation->message], $violations);
    }
}

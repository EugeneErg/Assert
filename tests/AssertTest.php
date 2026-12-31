<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Compilation\Hot;
use ArrayObject;
use Closure;
use Countable;
use DateTimeImmutable;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Checks;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Pruning;
use EugeneErg\Assert\Compilation\Runtime;
use EugeneErg\Assert\Compilation\Slot;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Count;
use EugeneErg\Assert\Expressions\InvalidOperand;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Messages\DictionaryFormatter;
use EugeneErg\Assert\Messages\TemplateFormatter;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Rules\Logic;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use EugeneErg\Assert\Types;
use EugeneErg\Assert\Violation;
use Exception;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use EugeneErg\Assert\Expressions\ByteLength;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Compilation\Calls;

/**
 * @internal
 */
#[CoversClass(Compiled::class)]
#[CoversClass(Compiler::class)]
#[UsesClass(Pruning::class)]
#[CoversClass(Runtime::class)]
#[CoversClass(Slot::class)]
#[CoversClass(Assert::class)]
#[UsesClass(Calls::class)]
#[UsesClass(Builtins::class)]
#[UsesClass(Checks::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Context::class)]
#[UsesClass(Count::class)]
#[UsesClass(InvalidOperand::class)]
#[UsesClass(Length::class)]
#[UsesClass(ByteLength::class)]
#[UsesClass(Literal::class)]
#[UsesClass(Operand::class)]
#[UsesClass(Operands::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Format::class)]
#[UsesClass(Guards::class)]
#[UsesClass(DictionaryFormatter::class)]
#[UsesClass(TemplateFormatter::class)]
#[UsesClass(Rule::class)]
#[UsesClass(AllOf::class)]
#[UsesClass(AnyOf::class)]
#[UsesClass(Each::class)]
#[UsesClass(Keys::class)]
#[UsesClass(Logic::class)]
#[UsesClass(Not::class)]
#[UsesClass(Predicate::class)]
#[UsesClass(Sequence::class)]
#[UsesClass(When::class)]
#[UsesClass(Types::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Message::class)]
#[UsesClass(Hot::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Session::class)]
final class AssertTest extends TestCase
{
    use CompiledAssertions;

    use ViolationAssertions;

    /**
     * @param Closure(): Rule $rule
     * @param list<string>    $expected
     */
    #[DataProvider('provideComparison')]
    #[DataProvider('provideMeasures')]
    #[DataProvider('provideTypes')]
    #[DataProvider('provideClasses')]
    #[DataProvider('provideValues')]
    #[DataProvider('provideStrings')]
    #[DataProvider('provideLogic')]
    #[DataProvider('provideIteration')]
    #[DataProvider('provideReferences')]
    #[DataProvider('provideConditions')]
    #[DataProvider('provideFormats')]
    public function testMessages(Closure $rule, mixed $data, array $expected): void
    {
        $rule = $rule();
        $messages = array_map(static fn(Violation $violation): string => $violation->message, $rule->violations($data));

        self::assertSame($expected, $messages);

        if (!$data instanceof Generator) {
            self::assertSame($expected === [], $rule->validate($data));
            self::assertCompiledAgrees($rule, $data, $expected);
        }
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideComparison(): iterable
    {
        $v = Assert::value();

        yield 'less than: holds' => [static fn(): Rule => Assert::lessThan($v, 5), 3, []];

        yield 'less than: equal fails' => [static fn(): Rule => Assert::lessThan($v, 5), 5, ['value must be less than 5']];

        yield 'less than or equal: equal holds' => [static fn(): Rule => Assert::lessThanOrEqual($v, 5), 5, []];

        yield 'less than or equal: fails' => [static fn(): Rule => Assert::lessThanOrEqual($v, 5), 6, ['value must be less than or equal to 5']];

        yield 'greater than: holds' => [static fn(): Rule => Assert::greaterThan($v, 5), 6, []];

        yield 'greater than: equal fails' => [static fn(): Rule => Assert::greaterThan($v, 5), 5, ['value must be greater than 5']];

        yield 'greater than or equal: equal holds' => [static fn(): Rule => Assert::greaterThanOrEqual($v, 5), 5, []];

        yield 'greater than or equal: fails' => [static fn(): Rule => Assert::greaterThanOrEqual($v, 5.5), 5, ['value must be greater than or equal to 5.5']];

        yield 'literals only: holds' => [static fn(): Rule => Assert::lessThan(3, 5), null, []];

        yield 'literals only: fails' => [static fn(): Rule => Assert::lessThan(7, 5), null, ['7 must be less than 5']];

        yield 'strings' => [static fn(): Rule => Assert::lessThan($v, 'b'), 'a', []];

        yield 'dates' => [
            static fn(): Rule => Assert::lessThan($v, new DateTimeImmutable('2025-01-01T00:00:00+00:00')),
            new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
            ['value must be less than 2025-01-01T00:00:00+00:00'],
        ];

        yield 'numeric string is not a number' => [
            static fn(): Rule => Assert::lessThan($v, 5),
            '3',
            ['value must be of type int|float to compare with 5, string given'],
        ];

        yield 'subject not comparable' => [
            static fn(): Rule => Assert::lessThan($v, 5),
            null,
            ['value must be of type int|float|string|DateTimeInterface, null given'],
        ];

        yield 'limit not comparable' => [
            static fn(): Rule => Assert::lessThan($v, [1]),
            3,
            ['[1] must be of type int|float|string|DateTimeInterface, array given'],
        ];

        yield 'less than: negated' => [static fn(): Rule => Assert::not(Assert::lessThan($v, 5)), 3, ['value must not be less than 5']];

        yield 'less than: negated, guard is not negated' => [
            static fn(): Rule => Assert::not(Assert::lessThan($v, 5)),
            null,
            ['value must be of type int|float|string|DateTimeInterface, null given'],
        ];

        yield 'between: lower bound holds' => [static fn(): Rule => Assert::between($v, 1, 10), 1, []];

        yield 'between: upper bound holds' => [static fn(): Rule => Assert::between($v, 1, 10), 10, []];

        yield 'between: below' => [
            static fn(): Rule => Assert::between($v, 1, 10),
            0,
            ['value must be greater than or equal to 1 and less than or equal to 10'],
        ];

        yield 'between exclusive: lower bound fails' => [
            static fn(): Rule => Assert::between($v, 1, 10, false, false),
            1,
            ['value must be greater than 1 and less than 10'],
        ];

        yield 'between exclusive: upper bound fails' => [
            static fn(): Rule => Assert::between($v, 1, 10, false, false),
            10,
            ['value must be greater than 1 and less than 10'],
        ];

        yield 'between exclusive: inside' => [static fn(): Rule => Assert::between($v, 1, 10, false, false), 5, []];

        yield 'between: subject not comparable' => [
            static fn(): Rule => Assert::between($v, 1, 10),
            [5],
            ['value must be of type int|float|string|DateTimeInterface, array given'],
        ];

        yield 'between: bound of another kind' => [
            static fn(): Rule => Assert::between($v, 1, 'z'),
            5,
            ['"z" must be of type int|float to compare with 1, string given'],
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideMeasures(): iterable
    {
        $v = Assert::value();

        yield 'length: holds' => [static fn(): Rule => Assert::between(Assert::length($v), 2, 3), 'ab', []];

        yield 'length: counts characters, not bytes' => [static fn(): Rule => Assert::lessThanOrEqual(Assert::length($v), 3), 'жжж', []];

        yield 'length: fails' => [
            static fn(): Rule => Assert::lessThanOrEqual(Assert::length($v), 3),
            'abcd',
            ['length of value must be less than or equal to 3'],
        ];

        yield 'length: of a literal' => [static fn(): Rule => Assert::lessThan(Assert::length('abc'), 3), null, ['length of "abc" must be less than 3']];

        yield 'length: not a string' => [
            static fn(): Rule => Assert::lessThan(Assert::length($v), 3),
            5,
            ['value must be of type string, int given'],
        ];

        yield 'byte length: counts bytes' => [static fn(): Rule => Assert::lessThanOrEqual(Assert::byteLength($v), 3), 'жж', ['byte length of value must be less than or equal to 3']];

        yield 'byte length: holds' => [static fn(): Rule => Assert::lessThanOrEqual(Assert::byteLength($v), 4), 'жж', []];

        yield 'byte length: not a string' => [static fn(): Rule => Assert::lessThan(Assert::byteLength($v), 3), 5, ['value must be of type string, int given']];

        yield 'count: array' => [static fn(): Rule => Assert::lessThan(Assert::count($v), 2), [1], []];

        yield 'count: fails' => [static fn(): Rule => Assert::lessThan(Assert::count($v), 2), [1, 2], ['count of value must be less than 2']];

        yield 'count: Countable' => [static fn(): Rule => Assert::equal(Assert::count($v), 2), new ArrayObject([1, 2]), []];

        yield 'count: not countable' => [
            static fn(): Rule => Assert::equal(Assert::count($v), 0),
            'abc',
            ['value must be of type array|Countable, string given'],
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideTypes(): iterable
    {
        $v = Assert::value();

        yield 'string: holds' => [static fn(): Rule => Assert::isString($v), 'a', []];

        yield 'string: fails' => [static fn(): Rule => Assert::isString($v), 1, ['value must be of type string, int given']];

        yield 'integer' => [static fn(): Rule => Assert::isInt($v), 1.0, ['value must be of type int, float given']];

        yield 'float' => [static fn(): Rule => Assert::isFloat($v), 1, ['value must be of type float, int given']];

        yield 'bool' => [static fn(): Rule => Assert::isBool($v), 0, ['value must be of type bool, int given']];

        yield 'null' => [static fn(): Rule => Assert::isNull($v), false, ['value must be of type null, bool given']];

        yield 'list' => [static fn(): Rule => Assert::isList($v), ['a', 'b'], []];

        yield 'list: empty' => [static fn(): Rule => Assert::isList($v), [], []];

        yield 'list: fails' => [static fn(): Rule => Assert::isList($v), [1 => 'a'], ['value must be of type list, array given']];

        yield 'list: no array' => [static fn(): Rule => Assert::isList($v), 'a', ['value must be of type list, string given']];

        yield 'list or null' => [static fn(): Rule => Assert::type($v, 'list|null'), ['a' => 1], ['value must be of type list|null, array given']];

        yield 'list or null: a list' => [static fn(): Rule => Assert::type($v, 'list|null'), [1], []];

        yield 'list or null: a string' => [static fn(): Rule => Assert::type($v, 'list|null'), 'a', ['value must be of type list|null, string given']];

        yield 'array' => [static fn(): Rule => Assert::isArray($v), new ArrayObject(), ['value must be of type array, ArrayObject given']];

        yield 'object' => [static fn(): Rule => Assert::isObject($v), [], ['value must be of type object, array given']];

        yield 'iterable: generator' => [static fn(): Rule => Assert::isIterable($v), (static fn(): Generator => yield 1)(), []];

        yield 'iterable: fails' => [static fn(): Rule => Assert::isIterable($v), 'abc', ['value must be of type iterable, string given']];

        yield 'callable: function name' => [static fn(): Rule => Assert::isCallable($v), 'strlen', []];

        yield 'callable: fails' => [static fn(): Rule => Assert::isCallable($v), 'no_such_function', ['value must be of type callable, string given']];

        yield 'numeric: string' => [static fn(): Rule => Assert::isNumeric($v), '1.5', []];

        yield 'numeric: fails' => [static fn(): Rule => Assert::isNumeric($v), '1.5x', ['value must be of type numeric, string given']];

        yield 'scalar' => [static fn(): Rule => Assert::type($v, 'scalar'), null, ['value must be of type scalar, null given']];

        yield 'mixed' => [static fn(): Rule => Assert::type($v, 'mixed'), null, []];

        yield 'union: first' => [static fn(): Rule => Assert::type($v, 'int|string'), 1, []];

        yield 'union: second' => [static fn(): Rule => Assert::type($v, 'int|string'), 'a', []];

        yield 'union: fails' => [static fn(): Rule => Assert::type($v, 'int|string'), 1.5, ['value must be of type int|string, float given']];

        yield 'interface' => [static fn(): Rule => Assert::type($v, Countable::class), new ArrayObject(), []];

        yield 'instance of: class name' => [
            static fn(): Rule => Assert::instanceOf($v, Countable::class),
            new stdClass(),
            ['value must be of type Countable, stdClass given'],
        ];

        yield 'instance of: object' => [static fn(): Rule => Assert::instanceOf($v, new ArrayObject()), new ArrayObject(), []];

        yield 'type: negated' => [static fn(): Rule => Assert::not(Assert::isString($v)), 'a', ['value must not be of type string, string given']];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideClasses(): iterable
    {
        $v = Assert::value();

        yield 'is a: object' => [static fn(): Rule => Assert::isA($v, Countable::class), new ArrayObject(), []];

        yield 'is a: class name is not allowed by default' => [
            static fn(): Rule => Assert::isA($v, Countable::class),
            ArrayObject::class,
            ['value must be a "Countable"'],
        ];

        yield 'is a: class name allowed' => [static fn(): Rule => Assert::isA($v, Countable::class, true), ArrayObject::class, []];

        yield 'is a: neither object nor string' => [static fn(): Rule => Assert::isA($v, Countable::class, true), 5, ['value must be a "Countable"']];

        yield 'is a: unknown class' => [static fn(): Rule => Assert::isA($v, 'Nope'), new stdClass(), ['"Nope" must be an existing class, interface or enum']];

        yield 'is a: class is not a string' => [static fn(): Rule => Assert::isA($v, 5), new stdClass(), ['5 must be of type class-string, int given']];

        yield 'subclass: unknown class' => [
            static fn(): Rule => Assert::isSubclassOf($v, 'Nope'),
            new stdClass(),
            ['"Nope" must be an existing class, interface or enum'],
        ];

        yield 'subclass: holds' => [static fn(): Rule => Assert::isSubclassOf($v, Exception::class), new RuntimeException(), []];

        yield 'subclass: the class itself fails' => [
            static fn(): Rule => Assert::isSubclassOf($v, Exception::class),
            new Exception(),
            ['value must be a subclass of "Exception"'],
        ];

        yield 'subclass: class name allowed' => [static fn(): Rule => Assert::isSubclassOf($v, Exception::class, true), RuntimeException::class, []];

        yield 'subclass: class name not allowed' => [
            static fn(): Rule => Assert::isSubclassOf($v, Exception::class),
            RuntimeException::class,
            ['value must be a subclass of "Exception"'],
        ];

        yield 'subclass: neither object nor string' => [
            static fn(): Rule => Assert::isSubclassOf($v, Exception::class, true),
            [],
            ['value must be a subclass of "Exception"'],
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideValues(): iterable
    {
        $v = Assert::value();

        yield 'equal: identical' => [static fn(): Rule => Assert::equal($v, 1), 1, []];

        yield 'equal: strict by default' => [static fn(): Rule => Assert::equal($v, 1), '1', ['value must be identical to 1']];

        yield 'equal: loose holds' => [static fn(): Rule => Assert::equal($v, 1, false), '1', []];

        yield 'equal: loose fails' => [static fn(): Rule => Assert::equal($v, 1, false), '2', ['value must be equal to 1']];

        yield 'in: holds' => [static fn(): Rule => Assert::in($v, ['a', 'b']), 'a', []];

        yield 'in: fails' => [static fn(): Rule => Assert::in($v, ['a', 'b']), 'c', ['value must be one of ["a", "b"]']];

        yield 'in: strict by default' => [static fn(): Rule => Assert::in($v, ['1']), 1, ['value must be one of ["1"]']];

        yield 'in: loose' => [static fn(): Rule => Assert::in($v, ['1'], false), 1, []];

        yield 'in: loose fails' => [static fn(): Rule => Assert::in($v, ['1'], false), 2, ['value must be one of ["1"]']];

        yield 'in: choices are not an array' => [static fn(): Rule => Assert::in($v, 'ab'), 'a', ['"ab" must be of type array, string given']];

        foreach (['null' => null, 'false' => false, '0' => 0, '0.0' => 0.0, '""' => '', '"0"' => '0', '[]' => []] as $name => $empty) {
            yield 'empty: ' . $name => [static fn(): Rule => Assert::empty($v), $empty, []];
        }

        yield 'empty: fails' => [static fn(): Rule => Assert::empty($v), ' ', ['value must be empty']];

        yield 'not empty' => [static fn(): Rule => Assert::not(Assert::empty($v)), '', ['value must not be empty']];

        yield 'notEmpty' => [static fn(): Rule => Assert::notEmpty($v), '', ['value must not be empty']];

        yield 'notEmpty: holds' => [static fn(): Rule => Assert::notEmpty($v), 'a', []];

        yield 'callback: holds' => [static fn(): Rule => Assert::callback($v, static fn(mixed $value): bool => $value === 2, 'be two'), 2, []];

        yield 'callback: fails' => [static fn(): Rule => Assert::callback($v, static fn(mixed $value): bool => $value === 2, 'be two'), 3, ['value must be two']];

        yield 'callback: default expectation' => [
            static fn(): Rule => Assert::callback($v, static fn(mixed $value): bool => false),
            3,
            ['value must satisfy the callback'],
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideStrings(): iterable
    {
        $v = Assert::value();

        yield 'matches: holds' => [static fn(): Rule => Assert::regex($v, '/^a/'), 'abc', []];

        yield 'matches: fails' => [static fn(): Rule => Assert::regex($v, '/^a/'), 'bc', ['value must match "/^a/"']];

        yield 'matches: subject is not a string' => [
            static fn(): Rule => Assert::regex($v, '/^a/'),
            5,
            ['value must be of type string, int given'],
        ];

        yield 'matches: invalid pattern' => [
            static fn(): Rule => Assert::regex($v, '/^a'),
            'abc',
            ['"/^a" must be a valid regular expression (No ending delimiter \'/\' found)'],
        ];

        yield 'matches: pattern is not a string' => [
            static fn(): Rule => Assert::regex($v, 5),
            'abc',
            ['5 must be of type string, int given'],
        ];

        yield 'regular expression: holds' => [static fn(): Rule => Assert::isRegex($v), '/a/', []];

        yield 'regular expression: fails' => [static fn(): Rule => Assert::isRegex($v), '/a', ['value must be a valid regular expression']];

        yield 'regular expression: not a string' => [static fn(): Rule => Assert::isRegex($v), 1, ['value must be of type string, int given']];

        yield 'regular expression: negated' => [
            static fn(): Rule => Assert::not(Assert::isRegex($v)),
            '/a/',
            ['value must not be a valid regular expression'],
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideLogic(): iterable
    {
        $v = Assert::value();
        $stringOrInt = static fn(): Rule => Assert::any(Assert::isString($v), Assert::isInt($v));
        $nonEmptyString = static fn(): Rule => Assert::all(Assert::isString($v), Assert::not(Assert::empty($v)));

        yield 'all: holds' => [static fn(): Rule => $nonEmptyString(), 'a', []];

        yield 'all: reports every failure' => [
            static fn(): Rule => Assert::all(Assert::isInt(Assert::ref('a')), Assert::isInt(Assert::ref('b'))),
            ['a' => 'x', 'b' => 'y'],
            ['a must be of type int, string given', 'b must be of type int, string given'],
        ];

        yield 'any: first holds' => [static fn(): Rule => $stringOrInt(), 'a', []];

        yield 'any: second holds' => [static fn(): Rule => $stringOrInt(), 1, []];

        yield 'any: fails' => [
            static fn(): Rule => $stringOrInt(),
            1.5,
            ['value must be of type string, float given or value must be of type int, float given'],
        ];

        yield 'not all: holds when one fails' => [static fn(): Rule => Assert::not($nonEmptyString()), '', []];

        yield 'not all: fails' => [
            static fn(): Rule => Assert::not($nonEmptyString()),
            'a',
            ['value must not be of type string, string given or value must be empty'],
        ];

        yield 'not any: holds' => [static fn(): Rule => Assert::not($stringOrInt()), 1.5, []];

        yield 'not any: reports what held' => [static fn(): Rule => Assert::not($stringOrInt()), 'a', ['value must not be of type string, string given']];

        yield 'double negation' => [static fn(): Rule => Assert::not(Assert::not(Assert::isString($v))), 1, ['value must be of type string, int given']];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideIteration(): iterable
    {
        $tags = Assert::ref('tags');
        $string = static fn(): Rule => Assert::isString(Assert::value());

        yield 'each: holds' => [static fn(): Rule => Assert::each($tags, $string()), ['tags' => ['a', 'b']], []];

        yield 'each: empty holds' => [static fn(): Rule => Assert::each($tags, $string()), ['tags' => []], []];

        yield 'each: reports every element' => [
            static fn(): Rule => Assert::each($tags, $string()),
            ['tags' => ['a', 1, 'b', null]],
            ['tags[1] must be of type string, int given', 'tags[3] must be of type string, null given'],
        ];

        yield 'each: not iterable' => [static fn(): Rule => Assert::each($tags, $string()), ['tags' => 5], ['tags must be of type iterable, int given']];

        yield 'each: missing' => [static fn(): Rule => Assert::each($tags, $string()), [], ['tags must be of type iterable, null given']];

        yield 'each: the value itself' => [static fn(): Rule => Assert::each(Assert::value(), $string()), ['a', 1], ['[1] must be of type string, int given']];

        yield 'each: generator with keys that are not keys' => [
            static fn(): Rule => Assert::each(Assert::value(), $string()),
            (static function (): Generator {
                yield 'a' => 'x';

                yield 1.5 => 1;
            })(),
            ['[1] must be of type string, int given'],
        ];

        yield 'some: holds' => [static fn(): Rule => Assert::some($tags, $string()), ['tags' => [1, 'a']], []];

        yield 'some: fails' => [
            static fn(): Rule => Assert::some($tags, $string()),
            ['tags' => [1, 2]],
            ['tags[0] must be of type string, int given or tags[1] must be of type string, int given'],
        ];

        yield 'some: empty fails' => [static fn(): Rule => Assert::some($tags, $string()), ['tags' => []], ['tags must contain at least one element']];

        yield 'some: not iterable' => [static fn(): Rule => Assert::some($tags, $string()), ['tags' => 'a'], ['tags must be of type iterable, string given']];

        yield 'not each: holds' => [static fn(): Rule => Assert::not(Assert::each($tags, $string())), ['tags' => ['a', 1]], []];

        yield 'not each: fails' => [
            static fn(): Rule => Assert::not(Assert::each($tags, $string())),
            ['tags' => ['a']],
            ['tags[0] must not be of type string, string given'],
        ];

        yield 'not each: empty fails' => [
            static fn(): Rule => Assert::not(Assert::each($tags, $string())),
            ['tags' => []],
            ['tags must contain at least one element'],
        ];

        yield 'not some: holds' => [static fn(): Rule => Assert::not(Assert::some($tags, $string())), ['tags' => [1, 2]], []];

        yield 'not some: empty holds' => [static fn(): Rule => Assert::not(Assert::some($tags, $string())), ['tags' => []], []];

        yield 'not some: fails' => [
            static fn(): Rule => Assert::not(Assert::some($tags, $string())),
            ['tags' => ['a', 1, 'b']],
            ['tags[0] must not be of type string, string given', 'tags[2] must not be of type string, string given'],
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideReferences(): iterable
    {
        $range = static fn(): Rule => Assert::lessThanOrEqual(Assert::ref('min'), Assert::ref('max'));

        yield 'fields: hold' => [static fn(): Rule => $range(), ['min' => 1, 'max' => 2], []];

        yield 'fields: fail' => [static fn(): Rule => $range(), ['min' => 3, 'max' => 2], ['min must be less than or equal to max']];

        yield 'path' => [
            static fn(): Rule => Assert::isInt(Assert::ref('a', 'b')),
            ['a' => ['b' => 'x']],
            ['a.b must be of type int, string given'],
        ];

        yield 'missing key' => [static fn(): Rule => Assert::isInt(Assert::ref('x')), [], ['x must be of type int, null given']];

        yield 'exists: null value' => [static fn(): Rule => Assert::exists(Assert::ref('x')), ['x' => null], []];

        yield 'exists: fails' => [static fn(): Rule => Assert::exists(Assert::ref('x')), [], ['x must exist']];

        yield 'exists: under a missing key' => [static fn(): Rule => Assert::exists(Assert::ref('a', 'b')), ['a' => null], ['a.b must exist']];

        yield 'not exists' => [static fn(): Rule => Assert::not(Assert::exists(Assert::ref('x'))), ['x' => 1], ['x must not exist']];

        yield 'parent from an element' => [
            static fn(): Rule => Assert::each(Assert::ref('items'), Assert::lessThanOrEqual(Assert::ref('qty'), Assert::parent(2, 'max'))),
            ['max' => 3, 'items' => [['qty' => 1], ['qty' => 5]]],
            ['items[1].qty must be less than or equal to max'],
        ];

        yield 'parent is the iterable' => [
            static fn(): Rule => Assert::each(Assert::value(), Assert::lessThan(Assert::value(), Assert::count(Assert::parent()))),
            [0, 1, 5],
            ['[2] must be less than count of value'],
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideFormats(): iterable
    {
        $v = Assert::value();

        yield 'keys' => [static fn(): Rule => Assert::keys($v, ['id'], ['name']), ['name' => 'a', 'x' => 1], ['id must exist', 'x must not exist']];

        yield 'keys, extra allowed' => [static fn(): Rule => Assert::keys($v, ['id'], extra: true), ['id' => 1, 'x' => 1], []];

        yield 'keys, defaults' => [static fn(): Rule => Assert::keys($v), ['x' => 1], ['x must not exist']];

        yield 'email' => [static fn(): Rule => Assert::email($v), 'a@example.com', []];

        yield 'email: fails' => [static fn(): Rule => Assert::email($v), 'a@', ['value must be an email address']];

        yield 'email: unicode needs the flag' => [static fn(): Rule => Assert::email($v), 'жена@example.com', ['value must be an email address']];

        yield 'email: unicode' => [static fn(): Rule => Assert::email($v, true), 'жена@example.com', []];

        yield 'email: not a string' => [static fn(): Rule => Assert::email($v), 5, ['value must be of type string, int given']];

        yield 'uuid' => [static fn(): Rule => Assert::uuid($v), '123E4567-e89b-12d3-a456-426614174000', []];

        yield 'uuid: fails' => [static fn(): Rule => Assert::uuid($v), '123e4567e89b12d3a456426614174000', ['value must be a UUID']];

        yield 'uuid: no trailing newline' => [static fn(): Rule => Assert::uuid($v), "123e4567-e89b-12d3-a456-426614174000\n", ['value must be a UUID']];

        yield 'uuid: anchored at the start' => [static fn(): Rule => Assert::uuid($v), 'x123e4567-e89b-12d3-a456-426614174000', ['value must be a UUID']];

        yield 'url' => [static fn(): Rule => Assert::url($v), 'https://example.com/a?b=c', []];

        yield 'url: scheme is case-insensitive' => [static fn(): Rule => Assert::url($v), 'HTTP://example.com', []];

        yield 'url: other scheme' => [static fn(): Rule => Assert::url($v), 'ftp://example.com', ['value must be a URL (http, https)']];

        yield 'url: given schemes' => [static fn(): Rule => Assert::url($v, ['ftp', 'sftp']), 'ftp://example.com', []];

        yield 'url: given schemes, fails' => [static fn(): Rule => Assert::url($v, ['ftp', 'sftp']), 'https://example.com', ['value must be a URL (ftp, sftp)']];

        yield 'url: not a URL' => [static fn(): Rule => Assert::url($v), 'example.com', ['value must be a URL (http, https)']];

        yield 'date' => [static fn(): Rule => Assert::dateFormat($v, 'Y-m-d'), '2026-02-28', []];

        yield 'date: no such day' => [static fn(): Rule => Assert::dateFormat($v, 'Y-m-d'), '2026-02-30', ['value must be a date in the format Y-m-d']];

        yield 'date: not a date' => [static fn(): Rule => Assert::dateFormat($v, 'Y-m-d'), 'today', ['value must be a date in the format Y-m-d']];

        yield 'date: no time is taken from now' => [static fn(): Rule => Assert::dateFormat($v, 'H:i'), '10:30', []];

        yield 'date: not a string' => [static fn(): Rule => Assert::dateFormat($v, 'Y-m-d'), 20260228, ['value must be of type string, int given']];

        yield 'ip' => [static fn(): Rule => Assert::ip($v), '::1', []];

        yield 'ip: fails' => [static fn(): Rule => Assert::ip($v), '1.2.3', ['value must be an IP address']];

        yield 'ip: v4' => [static fn(): Rule => Assert::ip($v, 4), '::1', ['value must be an IPv4 address']];

        yield 'ip: v6' => [static fn(): Rule => Assert::ip($v, 6), '::1', []];

        yield 'ip: v6, fails' => [static fn(): Rule => Assert::ip($v, 6), '10.0.0.1', ['value must be an IPv6 address']];

        yield 'ip: not a string' => [static fn(): Rule => Assert::ip($v), 1, ['value must be of type string, int given']];

        yield 'hostname' => [static fn(): Rule => Assert::hostname($v), 'example.com', []];

        yield 'hostname: fails' => [static fn(): Rule => Assert::hostname($v), '-a.com', ['value must be a host name']];

        yield 'uri' => [static fn(): Rule => Assert::uri($v), 'urn:isbn:0451450523', []];

        yield 'uri: fails' => [static fn(): Rule => Assert::uri($v), '/a', ['value must be a URI']];

        yield 'uri reference' => [static fn(): Rule => Assert::uriReference($v), '/a', []];

        yield 'uri reference: fails' => [static fn(): Rule => Assert::uriReference($v), '\a', ['value must be a URI reference']];

        yield 'date of RFC 3339' => [static fn(): Rule => Assert::date($v), '2024-02-29', []];

        yield 'date of RFC 3339: fails' => [static fn(): Rule => Assert::date($v), '2026-02-29', ['value must be a date (YYYY-MM-DD)']];

        yield 'date and time' => [static fn(): Rule => Assert::dateTime($v), '2026-12-07T10:20:30Z', []];

        yield 'date and time: fails' => [static fn(): Rule => Assert::dateTime($v), '2026-12-07 10:20:30', ['value must be a date and time (RFC 3339)']];

        yield 'time' => [static fn(): Rule => Assert::time($v), '10:20:30+03:00', []];

        yield 'time: fails' => [static fn(): Rule => Assert::time($v), '10:20', ['value must be a time (RFC 3339)']];

        yield 'duration' => [static fn(): Rule => Assert::duration($v), 'PT15M', []];

        yield 'duration: fails' => [static fn(): Rule => Assert::duration($v), '15M', ['value must be a duration (ISO 8601)']];

        yield 'json pointer' => [static fn(): Rule => Assert::jsonPointer($v), '/a/0', []];

        yield 'json pointer: fails' => [static fn(): Rule => Assert::jsonPointer($v), 'a', ['value must be a JSON pointer']];

        yield 'json' => [static fn(): Rule => Assert::json($v), '[1]', []];

        yield 'json: fails' => [static fn(): Rule => Assert::json($v), '[1', ['value must be valid JSON']];

        yield 'base64' => [static fn(): Rule => Assert::base64($v), 'aGk=', []];

        yield 'base64: fails' => [static fn(): Rule => Assert::base64($v), 'aGk', ['value must be base64']];

        yield 'ulid' => [static fn(): Rule => Assert::ulid($v), '01ARZ3NDEKTSV4RRFFQ69G5FAV', []];

        yield 'ulid: fails' => [static fn(): Rule => Assert::ulid($v), '01ARZ3', ['value must be a ULID']];

        yield 'bic' => [static fn(): Rule => Assert::bic($v), 'DEUTDEFF', []];

        yield 'bic: fails' => [static fn(): Rule => Assert::bic($v), 'DEUT', ['value must be a BIC']];

        yield 'cidr' => [static fn(): Rule => Assert::cidr($v), '10.0.0.0/8', []];

        yield 'cidr: fails' => [static fn(): Rule => Assert::cidr($v), '10.0.0.0', ['value must be a range of IP addresses (CIDR)']];

        yield 'cidr: of 4' => [static fn(): Rule => Assert::cidr($v, 4), '2001:db8::/32', ['value must be a range of IPv4 addresses (CIDR)']];

        yield 'cidr: of 6' => [static fn(): Rule => Assert::cidr($v, 6), '10.0.0.0/8', ['value must be a range of IPv6 addresses (CIDR)']];

        yield 'encoding' => [static fn(): Rule => Assert::encoding($v), 'ёж', []];

        yield 'encoding: fails' => [static fn(): Rule => Assert::encoding($v), "\xB8", ['value must be text in UTF-8']];

        yield 'encoding: another' => [static fn(): Rule => Assert::encoding($v, 'Windows-1251'), "\xB8", []];

        yield 'mac address' => [static fn(): Rule => Assert::macAddress($v), '01:23:45:67:89:ab', []];

        yield 'mac address: fails' => [static fn(): Rule => Assert::macAddress($v), '01:23', ['value must be a MAC address']];

        yield 'timezone' => [static fn(): Rule => Assert::timezone($v), 'Europe/Moscow', []];

        yield 'timezone: fails' => [static fn(): Rule => Assert::timezone($v), 'Mars/Olympus', ['value must be a time zone']];

        yield 'alpha' => [static fn(): Rule => Assert::alpha($v), 'abc', []];

        yield 'alpha: fails' => [static fn(): Rule => Assert::alpha($v), 'ёж', ['value must contain only letters']];

        yield 'alpha: unicode' => [static fn(): Rule => Assert::alpha($v, true), 'ёж', []];

        yield 'alphanumeric' => [static fn(): Rule => Assert::alphanumeric($v), 'a1', []];

        yield 'alphanumeric: fails' => [static fn(): Rule => Assert::alphanumeric($v), 'ж1', ['value must contain only letters and digits']];

        yield 'alphanumeric: unicode' => [static fn(): Rule => Assert::alphanumeric($v, true), 'ж1', []];

        yield 'digits' => [static fn(): Rule => Assert::digits($v), '007', []];

        yield 'digits: fails' => [static fn(): Rule => Assert::digits($v), '-7', ['value must contain only digits']];

        yield 'digits: a number is not a string' => [static fn(): Rule => Assert::digits($v), 7, ['value must be of type string, int given']];

        yield 'lowercase' => [static fn(): Rule => Assert::lowercase($v), 'ёж', []];

        yield 'lowercase: fails' => [static fn(): Rule => Assert::lowercase($v), 'Ёж', ['value must be lowercase']];

        yield 'uppercase' => [static fn(): Rule => Assert::uppercase($v), 'ЁЖ', []];

        yield 'uppercase: fails' => [static fn(): Rule => Assert::uppercase($v), 'Ёж', ['value must be uppercase']];

        yield 'blank' => [static fn(): Rule => Assert::blank($v), ' ', []];

        yield 'blank: fails' => [static fn(): Rule => Assert::blank($v), ' a', ['value must be blank']];

        yield 'not blank' => [static fn(): Rule => Assert::not(Assert::blank($v)), ' ', ['value must not be blank']];

        yield 'slug' => [static fn(): Rule => Assert::slug($v), 'a-b', []];

        yield 'slug: fails' => [static fn(): Rule => Assert::slug($v), 'a b', ['value must be a slug']];

        yield 'hex color' => [static fn(): Rule => Assert::hexColor($v), '#fff', []];

        yield 'hex color: fails' => [static fn(): Rule => Assert::hexColor($v), 'fff', ['value must be a hexadecimal color']];

        yield 'semver' => [static fn(): Rule => Assert::semver($v), '1.2.3', []];

        yield 'semver: fails' => [static fn(): Rule => Assert::semver($v), 'v1.2.3', ['value must be a semantic version']];

        yield 'starts with' => [static fn(): Rule => Assert::startsWith($v, 'ab'), 'abc', []];

        yield 'starts with: fails' => [static fn(): Rule => Assert::startsWith($v, 'b'), 'abc', ['value must start with "b"']];

        yield 'starts with: from the data' => [static fn(): Rule => Assert::startsWith(Assert::ref('a'), Assert::ref('b')), ['a' => 'xy', 'b' => 'y'], ['a must start with b']];

        yield 'starts with: a number from the data' => [static fn(): Rule => Assert::startsWith(Assert::ref('a'), Assert::ref('b')), ['a' => 'xy', 'b' => 1], ['b must be of type string, int given']];

        yield 'starts with: a number' => [static fn(): Rule => Assert::startsWith($v, 1), '1a', ['1 must be of type string, int given']];

        yield 'ends with' => [static fn(): Rule => Assert::endsWith($v, 'bc'), 'abc', []];

        yield 'ends with: fails' => [static fn(): Rule => Assert::endsWith($v, 'b'), 'abc', ['value must end with "b"']];

        yield 'contains' => [static fn(): Rule => Assert::contains($v, 'b'), 'abc', []];

        yield 'contains: fails' => [static fn(): Rule => Assert::contains($v, 'd'), 'abc', ['value must contain "d"']];

        yield 'contains: not a string' => [static fn(): Rule => Assert::contains($v, 'd'), ['d'], ['value must be of type string, array given']];

        yield 'country code' => [static fn(): Rule => Assert::countryCode($v), 'RU', []];

        yield 'country code: fails' => [static fn(): Rule => Assert::countryCode($v), 'ru', ['value must be a country code (ISO 3166-1 alpha-2)']];

        yield 'currency code' => [static fn(): Rule => Assert::currencyCode($v), 'RUB', []];

        yield 'currency code: fails' => [static fn(): Rule => Assert::currencyCode($v), 'RUR', ['value must be a currency code (ISO 4217)']];

        yield 'language code' => [static fn(): Rule => Assert::languageCode($v), 'ru', []];

        yield 'language code: fails' => [static fn(): Rule => Assert::languageCode($v), 'rus', ['value must be a language code (ISO 639-1)']];

        yield 'iban' => [static fn(): Rule => Assert::iban($v), 'DE89370400440532013000', []];

        yield 'iban: fails' => [static fn(): Rule => Assert::iban($v), 'DE89370400440532013001', ['value must be an IBAN']];

        yield 'luhn' => [static fn(): Rule => Assert::luhn($v), '4111111111111111', []];

        yield 'luhn: fails' => [static fn(): Rule => Assert::luhn($v), '4111111111111112', ['value must have a valid Luhn check digit']];

        yield 'luhn: a number is not a string' => [static fn(): Rule => Assert::luhn($v), 59, ['value must be of type string, int given']];

        yield 'isbn' => [static fn(): Rule => Assert::isbn($v), '978-3-16-148410-0', []];

        yield 'isbn: fails' => [static fn(): Rule => Assert::isbn($v), '978-3-16-148410-1', ['value must be an ISBN']];

        yield 'isbn-10' => [static fn(): Rule => Assert::isbn($v, 10), '9783161484100', ['value must be an ISBN-10']];

        yield 'isbn-13' => [static fn(): Rule => Assert::isbn($v, 13), '0306406152', ['value must be an ISBN-13']];

        yield 'isbn-13, holds' => [static fn(): Rule => Assert::isbn($v, 13), '9783161484100', []];

        yield 'positive' => [static fn(): Rule => Assert::positive($v), 0.5, []];

        yield 'positive: fails' => [static fn(): Rule => Assert::positive($v), 0, ['value must be greater than 0']];

        yield 'negative' => [static fn(): Rule => Assert::negative($v), -1, []];

        yield 'negative: fails' => [static fn(): Rule => Assert::negative($v), 0, ['value must be less than 0']];

        yield 'multiple of' => [static fn(): Rule => Assert::multipleOf($v, 5), 15, []];

        yield 'multiple of: fails' => [static fn(): Rule => Assert::multipleOf($v, 5), 16, ['value must be a multiple of 5']];

        yield 'multiple of: floats' => [static fn(): Rule => Assert::multipleOf($v, 0.01), 19.99, []];

        yield 'multiple of: not a number' => [static fn(): Rule => Assert::multipleOf($v, 5), '15', ['value must be of type int|float, string given']];

        yield 'multiple of: by zero' => [static fn(): Rule => Assert::multipleOf($v, 0), 15, ['0 must be greater than 0']];

        yield 'multiple of: by a negative' => [static fn(): Rule => Assert::multipleOf($v, -5), 15, ['-5 must be greater than 0']];

        yield 'multiple of: by a string' => [static fn(): Rule => Assert::multipleOf($v, '5'), 15, ['"5" must be of type int|float, string given']];

        yield 'multiple of: by the data' => [static fn(): Rule => Assert::multipleOf(Assert::ref('a'), Assert::ref('b')), ['a' => 6, 'b' => 4], ['a must be a multiple of b']];

        yield 'multiple of: by zero from the data' => [static fn(): Rule => Assert::multipleOf(Assert::ref('a'), Assert::ref('b')), ['a' => 6, 'b' => 0], ['b must be greater than 0']];

        yield 'multiple of: by a float from the data' => [static fn(): Rule => Assert::multipleOf(Assert::ref('a'), Assert::ref('b')), ['a' => 6, 'b' => 1.5], []];

        yield 'multiple of: by a string from the data' => [static fn(): Rule => Assert::multipleOf(Assert::ref('a'), Assert::ref('b')), ['a' => 6, 'b' => '2'], ['b must be of type int|float, string given']];

        yield 'unique' => [static fn(): Rule => Assert::unique($v), [1, 2], []];

        yield 'unique: fails' => [static fn(): Rule => Assert::unique($v), [1, 1], ['value must contain no duplicates']];

        yield 'unique: not an array' => [static fn(): Rule => Assert::unique($v), 'aa', ['value must be of type array, string given']];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideConditions(): iterable
    {
        $age = Assert::ref('age');
        $optionalAge = static fn(): Rule => Assert::optional($age, Assert::isInt($age));
        $company = static fn(): Rule => Assert::when(
            Assert::equal(Assert::ref('type'), 'company'),
            Assert::isString(Assert::ref('vat')),
            Assert::isNull(Assert::ref('vat')),
        );

        yield 'optional: missing passes' => [$optionalAge, [], []];

        yield 'optional: present holds' => [$optionalAge, ['age' => 5], []];

        yield 'optional: present fails' => [$optionalAge, ['age' => '5'], ['age must be of type int, string given']];

        yield 'optional: null is checked' => [$optionalAge, ['age' => null], ['age must be of type int, null given']];

        yield 'not optional: missing fails' => [static fn(): Rule => Assert::not($optionalAge()), [], ['age must exist']];

        yield 'not optional: present fails' => [static fn(): Rule => Assert::not($optionalAge()), ['age' => 5], ['age must not be of type int, int given']];

        yield 'not optional: holds' => [static fn(): Rule => Assert::not($optionalAge()), ['age' => 'x'], []];

        yield 'when: then holds' => [$company, ['type' => 'company', 'vat' => 'DE1'], []];

        yield 'when: then fails' => [$company, ['type' => 'company'], ['vat must be of type string, null given']];

        yield 'when: else holds' => [$company, ['type' => 'person'], []];

        yield 'when: else fails' => [$company, ['type' => 'person', 'vat' => 'DE1'], ['vat must be of type null, string given']];

        yield 'when inside each' => [
            static fn(): Rule => Assert::each(Assert::ref('items'), Assert::optional(Assert::ref('qty'), Assert::greaterThan(Assert::ref('qty'), 0))),
            ['items' => [['qty' => 1], [], ['qty' => 0]]],
            ['items[2].qty must be greater than 0'],
        ];
    }

    /**
     * @param Closure(): Rule      $rule
     * @param array<string, mixed> $expected
     */
    #[DataProvider('provideParametersCases')]
    public function testParameters(Closure $rule, mixed $data, array $expected): void
    {
        self::assertSame(
            [$expected],
            array_map(static fn(Violation $violation): array => $violation->parameters, $rule()->violations($data)),
        );
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, array<string, mixed>}>
     */
    public static function provideParametersCases(): iterable
    {
        $v = Assert::value();

        yield 'type' => [static fn(): Rule => Assert::isString($v), 1, ['value' => 1, 'type' => 'string']];

        yield 'is a' => [
            static fn(): Rule => Assert::isA($v, Countable::class),
            'x',
            ['value' => 'x', 'class' => Countable::class, 'allowString' => false],
        ];

        yield 'subclass' => [
            static fn(): Rule => Assert::isSubclassOf($v, Exception::class, true),
            'x',
            ['value' => 'x', 'class' => Exception::class, 'allowString' => true],
        ];

        yield 'equal' => [static fn(): Rule => Assert::equal($v, 1, false), 2, ['value' => 2, 'expected' => 1, 'strict' => false]];

        yield 'in' => [static fn(): Rule => Assert::in($v, ['a']), 'c', ['value' => 'c', 'choices' => ['a'], 'strict' => true]];

        yield 'email' => [static fn(): Rule => Assert::email($v, true), 'a', ['value' => 'a', 'unicode' => true]];

        yield 'uuid' => [static fn(): Rule => Assert::uuid($v), 'a', ['value' => 'a']];

        yield 'url' => [static fn(): Rule => Assert::url($v), 'a', ['value' => 'a', 'schemes' => ['http', 'https']]];

        yield 'date' => [static fn(): Rule => Assert::dateFormat($v, 'Y'), 'a', ['value' => 'a', 'format' => 'Y']];

        yield 'ip' => [static fn(): Rule => Assert::ip($v, 6), 'a', ['value' => 'a', 'version' => 6]];

        yield 'ip, any version' => [static fn(): Rule => Assert::ip($v), 'a', ['value' => 'a', 'version' => null]];

        yield 'hostname' => [static fn(): Rule => Assert::hostname($v), '-', ['value' => '-']];

        yield 'isbn' => [static fn(): Rule => Assert::isbn($v, 10), '-', ['value' => '-', 'type' => 10]];
    }

    public function testViolationDetails(): void
    {
        $violations = Assert::lessThan(Assert::ref('a', 0), 5)->violations(['a' => [7]]);

        self::assertViolations(
            [new Violation('lessThan', ['a', 0], 'a[0] must be less than 5', ['value' => 7, 'limit' => 5])],
            $violations,
        );
    }

    public function testViolationKeepsOptions(): void
    {
        $violations = Assert::not(Assert::between(Assert::value(), 1, 3, toInclusive: false))->violations(2);

        self::assertViolations(
            [new Violation(
                'between',
                [],
                'value must not be greater than or equal to 1 and less than 3',
                ['value' => 2, 'from' => 1, 'to' => 3, 'fromInclusive' => true, 'toInclusive' => false],
                true,
            )],
            $violations,
        );
    }

    public function testGuardViolationDetails(): void
    {
        $violations = Assert::lessThan(Assert::length(Assert::ref('name')), 3)->violations(['name' => 5]);

        self::assertViolations(
            [new Violation(Violation::INVALID, ['name'], 'name must be of type string, int given', ['value' => 5, 'rule' => 'lessThan'])],
            $violations,
        );
    }

    public function testChains(): void
    {
        self::assertEquals(new Ref(0, 'a', 1), Assert::key('a', 1)->root);
        self::assertEquals(new Literal(5), Assert::that(5)->root);
        self::assertSame(['a[1] must be of type int, string given'], array_map(
            static fn(Violation $violation): string => $violation->message,
            Assert::key('a', 1)->isInt()->violations(['a' => [1 => 'x']]),
        ));
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideLiteralsThatPassAGuardDropItCases')]
    public function testLiteralsThatPassAGuardDropIt(Predicate $rule, array $expected): void
    {
        self::assertSame($expected, array_keys($rule->guards));
    }

    /**
     * @return iterable<string, array{Predicate, list<string>}>
     */
    public static function provideLiteralsThatPassAGuardDropItCases(): iterable
    {
        $v = Assert::value();
        $x = Assert::ref('x');

        yield 'comparison, literal limit' => [Assert::lessThan($v, 5), ['value']];

        yield 'comparison, reference' => [Assert::lessThan($v, $x), ['value', 'limit']];

        yield 'comparison, broken literal' => [Assert::lessThan($v, [1]), ['value', 'limit']];

        yield 'between, literal' => [Assert::between($v, 1, 10), ['value', 'to']];

        yield 'between, reference' => [Assert::between($v, $x, 10), ['value', 'to', 'from']];

        yield 'pattern, literal' => [Assert::regex($v, '/a/'), ['value']];

        yield 'pattern, broken literal' => [Assert::regex($v, '/a'), ['value', 'pattern']];

        yield 'pattern, reference' => [Assert::regex($v, $x), ['value', 'pattern']];

        yield 'choices, literal' => [Assert::in($v, ['a']), []];

        yield 'choices, broken literal' => [Assert::in($v, 'a'), ['choices']];

        yield 'class, literal' => [Assert::isA($v, Countable::class), []];

        yield 'class, broken literal' => [Assert::isA($v, 'Nope'), ['class']];

        yield 'subclass, literal' => [Assert::isSubclassOf($v, Countable::class), []];

        yield 'subclass, reference' => [Assert::isSubclassOf($v, $x), ['class']];
    }

    public function testTranslatedMessages(): void
    {
        $formatter = new DictionaryFormatter(['ru' => [
            '{subject} must be less than {limit}' => '{subject} должно быть меньше {limit}',
            '{subject} must be of type {expected}, {given} given' => '{subject} должно быть типа {expected}, а не {given}',
        ]]);
        $rule = Assert::all(Assert::key('qty')->lessThan(5), Assert::key('name')->isString());

        self::assertSame(
            ['qty должно быть меньше 5', 'name должно быть типа string, а не int'],
            $formatter->formatAll($rule->violations(['qty' => 7, 'name' => 1]), 'ru'),
        );
        self::assertSame([], $formatter->formatAll([], 'ru'));
    }

    /**
     * The templates are what translations are keyed by: they must not change by accident.
     *
     * @param Closure(): Rule       $rule
     * @param array<string, string> $arguments
     */
    #[DataProvider('provideTemplatesCases')]
    public function testTemplates(Closure $rule, mixed $data, string $template, array $arguments): void
    {
        $violations = $rule()->violations($data);

        self::assertSame([$template], array_map(static fn(Violation $violation): string => $violation->template, $violations));
        self::assertSame([$arguments], array_map(static fn(Violation $violation): array => $violation->arguments, $violations));
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, string, array<string, string>}>
     */
    public static function provideTemplatesCases(): iterable
    {
        $v = Assert::value();

        yield 'comparison' => [static fn(): Rule => Assert::lessThan($v, 5), 7, '{subject} must be less than {limit}', ['subject' => 'value', 'value' => 'value', 'limit' => '5']];

        yield 'negated' => [static fn(): Rule => Assert::not(Assert::lessThan($v, 5)), 3, '{subject} must not be less than {limit}', ['subject' => 'value', 'value' => 'value', 'limit' => '5']];

        yield 'type' => [static fn(): Rule => Assert::isString($v), 1, '{subject} must be of type {expected}, {given} given', ['subject' => 'value', 'value' => 'value', 'expected' => 'string', 'given' => 'int']];

        yield 'guard' => [static fn(): Rule => Assert::lessThan($v, 5), null, '{subject} must be of type {expected}, {given} given', ['subject' => 'value', 'expected' => 'int|float|string|DateTimeInterface', 'given' => 'null']];

        yield 'kinds' => [static fn(): Rule => Assert::lessThan($v, 5), '1', '{subject} must be of type {expected} to compare with {other}, {given} given', ['subject' => 'value', 'expected' => 'int|float', 'other' => '5', 'given' => 'string']];

        yield 'length' => [static fn(): Rule => Assert::lessThan(Assert::length($v), 5), 1, '{subject} must be of type {expected}, {given} given', ['subject' => 'value', 'expected' => 'string', 'given' => 'int']];

        yield 'regular expression' => [static fn(): Rule => Assert::regex($v, '/a'), 'a', '{subject} must be a valid regular expression ({error})', ['subject' => '"/a"', 'error' => "No ending delimiter '/' found"]];

        yield 'class' => [static fn(): Rule => Assert::isA($v, 'Nope'), 1, '{subject} must be an existing class, interface or enum', ['subject' => '"Nope"']];

        yield 'url' => [static fn(): Rule => Assert::url($v), 'a', '{subject} must be a URL ({schemes})', ['subject' => 'value', 'value' => 'value', 'schemes' => 'http, https']];

        yield 'date' => [static fn(): Rule => Assert::dateFormat($v, 'Y'), 'a', '{subject} must be a date in the format {format}', ['subject' => 'value', 'value' => 'value', 'format' => 'Y']];

        yield 'exists' => [static fn(): Rule => Assert::exists(Assert::ref('id')), [], '{subject} must exist', ['subject' => 'id', 'value' => 'id']];

        yield 'not iterable' => [static fn(): Rule => Assert::each($v, Assert::isString($v)), 1, '{subject} must be of type {expected}, {given} given', ['subject' => 'value', 'expected' => 'iterable', 'given' => 'int']];

        yield 'empty iterable' => [static fn(): Rule => Assert::some($v, Assert::isString($v)), [], '{subject} must contain at least one element', ['subject' => 'value']];

        yield 'extra key' => [static fn(): Rule => Assert::keys($v), ['x' => 1], '{subject} must not exist', ['subject' => 'x']];

        yield 'keys, negated' => [static fn(): Rule => Assert::not(Assert::keys($v, ['a'], ['b'])), ['a' => 1], '{subject} must not have exactly the keys required {required}, optional {optional}, no others', ['subject' => 'value', 'required' => '["a"]', 'optional' => '["b"]']];
    }

    public function testUnknownType(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown type "integer".');

        Assert::type(Assert::value(), 'int|integer');
    }

    public function testNoSuchEncoding(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown encoding "UTF".');
        Assert::encoding(Assert::value(), 'UTF');
    }
}

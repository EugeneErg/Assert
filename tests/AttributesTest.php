<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Promises\Hidden;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Session;
use EugeneErg\Assert\Compilation\Hot;
use ArrayObject;
use SplFileInfo;
use Closure;
use DateTimeImmutable;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\TypeRules;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Category;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Kind;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Line;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Order;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Status;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Shape;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Types;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Compilation\Runtime;
use EugeneErg\Assert\Attributes\Alpha;
use EugeneErg\Assert\Attributes\DateTime;
use EugeneErg\Assert\Attributes\Email;
use EugeneErg\Assert\Attributes\GreaterThanOrEqual;
use EugeneErg\Assert\Attributes\LessThanOrEqual;
use EugeneErg\Assert\Attributes\Positive;
use EugeneErg\Assert\Attributes\Regex;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Checks;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Pruning;
use EugeneErg\Assert\Compilation\Slot;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Count;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\Logic;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use EugeneErg\Assert\Types as TypeChecks;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use stdClass;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Attributes\Date;
use EugeneErg\Assert\Attributes\DateFormat;
use EugeneErg\Assert\Expressions\ByteLength;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Calls;
use EugeneErg\Assert\Attributes\Reading;

/**
 * @internal
 */
#[CoversClass(ClassRules::class)]
#[CoversClass(TypeRules::class)]
#[CoversClass(Nested::class)]
#[CoversClass(A\Constraint::class)]
#[CoversClass(A\Field::class)]
#[CoversClass(A\Each::class)]
#[CoversClass(A\Length::class)]
#[CoversClass(A\ByteLength::class)]
#[CoversClass(A\Count::class)]
#[CoversClass(A\NotBlank::class)]
#[CoversClass(A\NotEmpty::class)]
#[UsesClass(Reading::class)]
#[UsesClass(Calls::class)]
#[CoversMethod(Assert::class, 'attributes')]
#[CoversMethod(Context::class, 'with')]
#[UsesClass(Alpha::class)]
#[UsesClass(DateTime::class)]
#[UsesClass(Email::class)]
#[UsesClass(GreaterThanOrEqual::class)]
#[UsesClass(LessThanOrEqual::class)]
#[UsesClass(Positive::class)]
#[UsesClass(Regex::class)]
#[UsesClass(Compiler::class)]
#[UsesClass(Pruning::class)]
#[UsesClass(Slot::class)]
#[UsesClass(Compiled::class)]
#[UsesClass(Runtime::class)]
#[UsesClass(Count::class)]
#[UsesClass(Length::class)]
#[UsesClass(ByteLength::class)]
#[UsesClass(AllOf::class)]
#[UsesClass(Each::class)]
#[UsesClass(Logic::class)]
#[UsesClass(Not::class)]
#[UsesClass(When::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Checks::class)]
#[UsesClass(Context::class)]
#[UsesClass(Literal::class)]
#[UsesClass(Operand::class)]
#[UsesClass(Operands::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Format::class)]
#[UsesClass(Date::class)]
#[UsesClass(DateFormat::class)]
#[UsesClass(AnyOf::class)]
#[UsesClass(Guards::class)]
#[UsesClass(Message::class)]
#[UsesClass(Predicate::class)]
#[UsesClass(Sequence::class)]
#[UsesClass(TypeChecks::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Assert::class)]
#[UsesClass(Builtins::class)]
#[UsesClass(Hot::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Walk::class)]
#[UsesClass(Findings::class)]
#[UsesClass(Session::class)]
#[UsesClass(Hidden::class)]
#[UsesClass(Inward::class)]
final class AttributesTest extends TestCase
{
    use CompiledAssertions;

    /**
     * @param list<string> $messages
     */
    #[DataProvider('provideChecksAnOrderCases')]
    public function testChecksAnOrder(mixed $data, array $messages): void
    {
        $rule = Assert::attributes(Order::class);

        self::assertSame($messages, self::messages($rule, $data));
        self::assertCompiledAgrees($rule, $data, $messages);
    }

    /**
     * @return iterable<string, array{mixed, list<string>}>
     */
    public static function provideChecksAnOrderCases(): iterable
    {
        $valid = ['id' => 'a-1', 'minQty' => 1, 'maxQty' => 5, 'lines' => [['sku' => 'A-1', 'qty' => 2]], 'status' => 'new'];

        yield 'valid' => [$valid, []];

        yield 'valid, all keys' => [$valid + ['email' => 'a@b.c', 'at' => '2026-12-07T10:00:00Z'], []];

        yield 'null where null is allowed' => [$valid + ['email' => null, 'at' => null], []];

        yield 'an object' => [new Order('a', 1, 2, [new Line('A', 1)], Status::Paid), []];

        yield 'an object with arrays inside' => [new Order('a', 1, 2, [['sku' => 'A', 'qty' => 1]], Status::Paid), []];

        yield 'nothing' => [[], ['id must exist', 'minQty must exist', 'maxQty must exist', 'lines must exist', 'status must exist']];

        yield 'not an array' => ['order', ['value must be of type array|' . Order::class . ', string given']];

        yield 'an object of another class' => [new stdClass(), ['value must be of type array|' . Order::class . ', stdClass given']];

        yield 'wrong values' => [
            ['id' => '', 'minQty' => 5, 'maxQty' => 3, 'lines' => [], 'status' => 'old', 'email' => 'no', 'at' => 'today'],
            [
                'length of id must be greater than or equal to 1 and less than or equal to 36',
                'maxQty must be greater than or equal to minQty',
                'count of lines must be greater than or equal to 1',
                'status must be one of ["new", "paid"]',
                'email must be an email address',
                'at must be a date and time (RFC 3339)',
            ],
        ];

        yield 'wrong types' => [
            ['id' => 1, 'minQty' => '1', 'maxQty' => 1.5, 'lines' => 'x', 'status' => 1, 'email' => 1, 'at' => 1],
            [
                'id must be of type string, int given',
                'minQty must be of type int, string given',
                'maxQty must be of type int, float given',
                'lines must be of type array, string given',
                'status must be one of ["new", "paid"]',
                'email must be of type string, int given',
                'at must be of type DateTimeImmutable|string, int given',
            ],
        ];

        yield 'wrong lines' => [
            ['lines' => [['sku' => 'a b', 'qty' => 0], 'x', ['qty' => 101], ['sku' => 'A', 'qty' => 3, 'limit' => 2]]] + $valid,
            [
                'lines[0].sku must match "/^[A-Z0-9-]+$/"',
                'lines[0].qty must be greater than 0',
                'lines[1] must be of type array|' . Line::class . ', string given',
                'lines[2].sku must exist',
                'lines[2].qty must be less than or equal to lines[2].limit',
                'lines[3].qty must be less than or equal to lines[3].limit',
            ],
        ];

        yield 'a status of another enum' => [['status' => Kind::Retail] + $valid, ['status must be of type ' . Status::class . ', ' . Kind::class . ' given']];

        yield 'a status as a case' => [['status' => Status::Paid] + $valid, []];
    }

    /**
     * @param list<string> $messages
     */
    #[DataProvider('provideReadsATreeCases')]
    public function testReadsATree(mixed $data, array $messages): void
    {
        $rule = Assert::attributes(Category::class);

        self::assertSame($messages, self::messages($rule, $data));
        self::assertCompiledAgrees($rule, $data, $messages);
    }

    /**
     * @return iterable<string, array{mixed, list<string>}>
     */
    public static function provideReadsATreeCases(): iterable
    {
        yield 'a tree' => [['name' => 'a', 'children' => [['name' => 'b', 'children' => [['name' => 'c']]]], 'parent' => ['name' => 'p']], []];

        yield 'deep down' => [
            ['name' => 'a', 'children' => [['name' => ' ', 'children' => [['name' => '']]]], 'parent' => ['name' => '', 'parent' => 1]],
            [
                'children[0].name must not be blank',
                'children[0].children[0].name must not be blank',
                'parent.name must not be blank',
                'parent.parent must be of type array|' . Category::class . ', int given',
            ],
        ];

        yield 'objects' => [new Category('a', [new Category(' ')], new Category('p')), ['children[0].name must not be blank']];
    }

    /**
     * @param list<string> $messages
     */
    #[DataProvider('provideTypesCases')]
    public function testTypes(string $key, mixed $value, array $messages): void
    {
        $rule = Assert::attributes(Types::class);
        $data = ['object' => new stdClass(), 'internal' => '2026-12-12', 'interface' => new ArrayObject(), 'nested' => ['sku' => 'A', 'qty' => 1], 'intersection' => new ArrayObject(), 'requiredNullable' => null, $key => $value];

        self::assertSame($messages, self::messages($rule, $data));
        self::assertCompiledAgrees($rule, $data, $messages);
    }

    /**
     * @return iterable<string, array{string, mixed, list<string>}>
     */
    public static function provideTypesCases(): iterable
    {
        yield 'string' => ['string', 1, ['string must be of type string, int given']];

        yield 'int' => ['int', 1.0, ['int must be of type int, float given']];

        yield 'float takes an int' => ['float', 1, []];

        yield 'float' => ['float', '1', ['float must be of type int|float, string given']];

        yield 'bool' => ['bool', 1, ['bool must be of type bool, int given']];

        yield 'true' => ['true', 'yes', ['true must be identical to true']];

        yield 'true, false' => ['true', false, ['true must be identical to true']];

        yield 'array' => ['array', 'a', ['array must be of type array, string given']];

        yield 'iterable' => ['iterable', 'a', ['iterable must be of type iterable, string given']];

        yield 'object' => ['object', [], ['object must be of type object, array given']];

        yield 'mixed' => ['mixed', null, []];

        yield 'untyped' => ['untyped', new stdClass(), []];

        yield 'union' => ['union', 1.5, ['union must be of type string|int, float given']];

        yield 'union, null allowed' => ['nullableUnion', null, []];

        yield 'union of numbers' => ['nullableUnion', 'a', ['nullableUnion must be of type int|float, string given']];

        yield 'union with a class' => ['classInUnion', 1, ['classInUnion must be of type string, int given or classInUnion must be of type array|' . Line::class . ', int given']];

        yield 'union with a class, a string' => ['classInUnion', 'a', []];

        yield 'union with a class, its array' => ['classInUnion', ['sku' => 'A', 'qty' => 1], []];

        yield 'union with a class, another array' => ['classInUnion', ['sku' => 'A'], ['classInUnion must be of type string, array given or classInUnion.qty must exist']];

        yield 'nullable' => ['nullable', null, []];

        yield 'nullable, not null' => ['nullable', 'a', ['nullable must be of type int, string given']];

        yield 'required, nullable' => ['requiredNullable', 'a', []];

        yield 'mixed takes null to the rules' => ['notEmpty', null, ['notEmpty must not be empty']];

        yield 'not nullable' => ['string', null, ['string must be of type string, null given']];

        yield 'backed enum' => ['backed', 'paid', []];

        yield 'backed enum, a case' => ['backed', Status::Paid, []];

        yield 'backed enum, wrong' => ['backed', 'x', ['backed must be one of ["new", "paid"]']];

        yield 'pure enum' => ['pure', Kind::Retail, []];

        yield 'pure enum, a name' => ['pure', 'Retail', []];

        yield 'pure enum, no name of it' => ['pure', 'retail', ['pure must be one of ["Retail", "Wholesale"]']];

        yield 'pure enum, an object of another class' => ['pure', Status::New, ['pure must be of type ' . Kind::class . ', ' . Status::class . ' given']];

        yield 'a date' => ['internal', '2026-12-12T10:00:00Z', []];

        yield 'a date, an object' => ['internal', new DateTimeImmutable(), []];

        yield 'a date of another class' => ['internal', new \DateTime(), ['internal must be of type DateTimeImmutable, DateTime given']];

        yield 'not a date' => ['internal', '2026', ['internal must be a date and time (RFC 3339) or internal must be a date (YYYY-MM-DD)']];

        yield 'a date by #[Date]' => ['day', '31.12.2026', ['day must be a date (YYYY-MM-DD)']];

        yield 'a date by #[DateTime]' => ['moment', '2026-12-12', ['moment must be a date and time (RFC 3339)']];

        yield 'a date by #[DateFormat]' => ['formatted', '2026-12-12', ['formatted must be a date in the format d.m.Y']];

        yield 'not a date, a number' => ['internal', 1, ['internal must be of type string, int given']];

        yield 'internal interface' => ['interface', 'a', ['interface must be of type Countable, string given']];

        yield 'internal interface, an object' => ['interface', new ArrayObject(), []];

        yield 'a class of PHP, an object' => ['file', new SplFileInfo(__FILE__), []];

        yield 'a class of PHP, a string' => ['file', 'a.txt', ['file must be of type SplFileInfo, string given']];

        yield 'a class of PHP, an array' => ['file', ['path' => 'a.txt'], ['file must be of type SplFileInfo, array given']];

        yield 'an interface of yours, an array' => ['shape', [], ['shape must be of type ' . Shape::class . ', array given']];

        yield 'nested' => ['nested', ['sku' => 'a'], ['nested.sku must match "/^[A-Z0-9-]+$/"', 'nested.qty must exist']];

        yield 'nested, an object' => ['nested', new Line('A', 1), []];

        yield 'nested, wrong' => ['nested', 1, ['nested must be of type array|' . Line::class . ', int given']];

        yield 'intersection' => ['intersection', [], ['intersection must be of type Countable, array given', 'intersection must be of type Traversable, array given']];

        yield 'intersection, an object' => ['intersection', new ArrayObject(), []];

        yield 'private' => ['hidden', 1, []];

        yield 'static' => ['static', 1, []];
    }

    public function testRequiredWithoutTypes(): void
    {
        self::assertSame(
            ['object must exist', 'requiredNullable must exist', 'internal must exist', 'interface must exist', 'nested must exist', 'intersection must exist'],
            self::messages(Assert::attributes(Types::class), []),
        );
    }

    public function testTellsItsRuleAndDefaults(): void
    {
        $nested = Assert::attributes(Line::class);

        self::assertSame(ClassRules::of(Line::class), $nested->rule());
        self::assertSame(['limit' => 100], $nested->defaults());
        self::assertNull(Assert::attributes(stdClass::class)->rule());
    }

    public function testReadsAClassOnce(): void
    {
        self::assertSame(ClassRules::of(Line::class), ClassRules::of(Line::class));
    }

    public function testAClassWithoutProperties(): void
    {
        self::assertNull(ClassRules::of(stdClass::class));
        self::assertSame([], self::messages(Assert::attributes(stdClass::class), []));
        self::assertSame(['value must be of type array|stdClass, int given'], self::messages(Assert::attributes(stdClass::class), 1));
    }

    public function testNegated(): void
    {
        $rule = Assert::not(Assert::attributes(Line::class));

        self::assertSame([], self::messages($rule, ['sku' => 'a', 'qty' => 1]));
        self::assertNotSame([], self::messages($rule, ['sku' => 'A', 'qty' => 1]));
    }

    public function testNestedTellsWhatItIs(): void
    {
        $violation = Assert::attributes(Line::class)->violations(1)[0] ?? self::fail('no violation');

        self::assertSame(['value' => 1, 'rule' => 'attributes'], $violation->parameters);
        self::assertSame('invalid', $violation->code);
    }

    public function testPathsAreLists(): void
    {
        self::assertSame(['a', 'b'], (new A\Field('a', ...['x' => 'b']))->path);
        self::assertSame([Line::class, Category::class], (new A\Each(Line::class, ...['x' => Category::class]))->rules);
    }

    public function testField(): void
    {
        self::assertSame(['a', 'b'], (new A\Field('a', 'b'))->path);
        self::assertSame(['period', 'from'], (new A\Field('period', 'from'))->ref()->path);
        self::assertSame(0, (new A\Field('a'))->ref()->level);
    }

    /**
     * @param Closure(): A\Constraint $attribute
     * @param list<string>            $messages
     */
    #[DataProvider('provideCountsCases')]
    public function testCounts(Closure $attribute, mixed $value, array $messages): void
    {
        $rule = $attribute()->rule(Assert::value());

        self::assertSame($messages, self::messages($rule, $value));
        self::assertCompiledAgrees($rule, $value, $messages);
    }

    /**
     * @return iterable<string, array{Closure(): A\Constraint, mixed, list<string>}>
     */
    public static function provideCountsCases(): iterable
    {
        yield 'length' => [static fn(): A\Constraint => new A\Length(2, 3), 'abcd', ['length of value must be greater than or equal to 2 and less than or equal to 3']];

        yield 'length, min' => [static fn(): A\Constraint => new A\Length(min: 2), 'a', ['length of value must be greater than or equal to 2']];

        yield 'length, max' => [static fn(): A\Constraint => new A\Length(max: 2), 'abc', ['length of value must be less than or equal to 2']];

        yield 'length, holds' => [static fn(): A\Constraint => new A\Length(2, 3), 'abc', []];

        yield 'bytes' => [static fn(): A\Constraint => new A\ByteLength(2, 3), 'жж', ['byte length of value must be greater than or equal to 2 and less than or equal to 3']];

        yield 'bytes, min' => [static fn(): A\Constraint => new A\ByteLength(min: 2), 'a', ['byte length of value must be greater than or equal to 2']];

        yield 'bytes, max' => [static fn(): A\Constraint => new A\ByteLength(max: 2), 'ж1', ['byte length of value must be less than or equal to 2']];

        yield 'bytes, holds' => [static fn(): A\Constraint => new A\ByteLength(2, 3), 'ж', []];

        yield 'count' => [static fn(): A\Constraint => new A\Count(1, 2), [], ['count of value must be greater than or equal to 1 and less than or equal to 2']];

        yield 'count, min' => [static fn(): A\Constraint => new A\Count(min: 1), [], ['count of value must be greater than or equal to 1']];

        yield 'count, max' => [static fn(): A\Constraint => new A\Count(max: 1), [1, 2], ['count of value must be less than or equal to 1']];

        yield 'not blank' => [static fn(): A\Constraint => new A\NotBlank(), ' ', ['value must not be blank']];

        yield 'not empty' => [static fn(): A\Constraint => new A\NotEmpty(), [], ['value must not be empty']];

        yield 'each, attributes' => [
            static fn(): A\Constraint => new A\Each(new A\Length(max: 1), new Alpha()),
            ['a', 'bc', '1'],
            ['length of [1] must be less than or equal to 1', '[2] must contain only letters'],
        ];

        yield 'each, a class' => [static fn(): A\Constraint => new A\Each(Line::class), [['sku' => 'A', 'qty' => 0]], ['[0].qty must be greater than 0']];
    }

    public function testLengthNeedsALimit(): void
    {
        $this->expectExceptionObject(new LogicException('Length needs min, max or both.'));

        new A\Length();
    }

    public function testByteLengthNeedsALimit(): void
    {
        $this->expectExceptionObject(new LogicException('ByteLength needs min, max or both.'));

        new A\ByteLength();
    }

    public function testCountNeedsALimit(): void
    {
        $this->expectExceptionObject(new LogicException('Count needs min, max or both.'));

        new A\Count();
    }

    public function testEachIsAboutAValue(): void
    {
        $this->expectExceptionObject(new LogicException('Each checks the elements of a value, not of its length or count.'));

        (new A\Each(new Alpha()))->rule(Assert::length(Assert::value()));
    }

    /**
     * @return list<string>
     */
    private static function messages(Rule $rule, mixed $data): array
    {
        return array_map(static fn($violation): string => $violation->message, $rule->violations($data));
    }
}

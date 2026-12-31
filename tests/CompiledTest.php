<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Promises\Hidden;
use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Compilation\Hot;
use ArrayObject;
use Closure;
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
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\InvalidOperand;
use EugeneErg\Assert\Expressions\Length;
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
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Rules\Logic;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use EugeneErg\Assert\Types;
use EugeneErg\Assert\Violation;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\TypeRules;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Category;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Invoice;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Line;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Closed;
use EugeneErg\Assert\Tests\Fixtures\Hydration\ClosedBase;
use EugeneErg\Assert\Tests\Fixtures\Hydration\ClosedChild;
use EugeneErg\Assert\Tests\Fixtures\Hydration\ClosedEmpty;
use EugeneErg\Assert\Tests\Fixtures\Hydration\ClosedLine;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Pascal;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Order;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Shipment;
use stdClass;
use EugeneErg\Assert\Expressions\ByteLength;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Calls;
use EugeneErg\Assert\Attributes\Reading;

/**
 * @internal
 */
#[CoversClass(Assert::class)]
#[CoversClass(Builtins::class)]
#[CoversClass(Compiled::class)]
#[CoversClass(Compiler::class)]
#[CoversClass(Pruning::class)]
#[CoversClass(Runtime::class)]
#[UsesClass(ByteLength::class)]
#[UsesClass(EachKey::class)]
#[CoversClass(Slot::class)]
#[UsesClass(Checks::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Context::class)]
#[UsesClass(Count::class)]
#[UsesClass(Format::class)]
#[UsesClass(Guards::class)]
#[UsesClass(InvalidOperand::class)]
#[UsesClass(Length::class)]
#[UsesClass(Literal::class)]
#[UsesClass(Message::class)]
#[UsesClass(Operand::class)]
#[UsesClass(Operands::class)]
#[UsesClass(Ref::class)]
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
#[UsesClass(ClassRules::class)]
#[UsesClass(TypeRules::class)]
#[CoversClass(Nested::class)]
#[UsesClass(A\Constraint::class)]
#[UsesClass(A\From::class)]
#[UsesClass(A\KeyCase::class)]
#[CoversClass(A\Keys::class)]
#[UsesClass(Reading::class)]
#[UsesClass(Calls::class)]
#[UsesClass(A\Field::class)]
#[UsesClass(A\Each::class)]
#[UsesClass(A\Length::class)]
#[UsesClass(A\Count::class)]
#[UsesClass(A\Email::class)]
#[UsesClass(A\DateTime::class)]
#[UsesClass(A\Regex::class)]
#[UsesClass(A\Positive::class)]
#[UsesClass(A\LessThanOrEqual::class)]
#[UsesClass(A\GreaterThanOrEqual::class)]
#[UsesClass(A\NotBlank::class)]
#[UsesClass(Hot::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Walk::class)]
#[UsesClass(Findings::class)]
#[UsesClass(Session::class)]
#[UsesClass(Inward::class)]
#[UsesClass(Hidden::class)]
final class CompiledTest extends TestCase
{
    use CompiledAssertions;

    /**
     * @param Closure(): Rule                  $rule
     * @param list<array{mixed, list<string>}> $cases
     */
    #[DataProvider('provideAgreesWithTheRuleCases')]
    public function testAgreesWithTheRule(Closure $rule, array $cases): void
    {
        foreach ($cases as [$data, $expected]) {
            self::assertSame($expected, array_map(static fn(Violation $violation): string => $violation->message, $rule()->violations($data)));
            self::assertCompiledAgrees($rule(), $data, $expected);
        }
    }

    /**
     * Each case: a rule, then data with the messages the rule gives for them.
     *
     * @return iterable<string, array{Closure(): Rule, list<array{mixed, list<string>}>}>
     */
    public static function provideAgreesWithTheRuleCases(): iterable
    {
        yield 'attributes' => [
            static fn(): Rule => Assert::attributes(Line::class),
            [
                [['sku' => 'A', 'qty' => 1], []],
                [['sku' => 'A', 'qty' => 101], ['qty must be less than or equal to limit']],
                [['sku' => 'A', 'qty' => 5, 'limit' => 4], ['qty must be less than or equal to limit']],
                [new Line('A', 1), []],
                [new Line('A', 0), ['qty must be greater than 0']],
                [[], ['sku must exist', 'qty must exist']],
                ['a', ['value must be of type array|' . Line::class . ', string given']],
                [new stdClass(), ['value must be of type array|' . Line::class . ', stdClass given']],
            ],
        ];

        yield 'attributes of a property' => [
            static fn(): Rule => Assert::attributes(Shipment::class),
            [
                [['line' => ['sku' => 'A', 'qty' => 1]], []],
                [['line' => ['sku' => 'a', 'qty' => 101]], ['line.sku must match "/^[A-Z0-9-]+$/"', 'line.qty must be less than or equal to line.limit']],
                [['line' => 1], ['line must be of type array|' . Line::class . ', int given']],
            ],
        ];

        yield 'attributes that look up' => [
            static fn(): Rule => Assert::attributes(Invoice::class),
            [
                [['currency' => 'RUB', 'payment' => ['currency' => 'RUB']], []],
                [['currency' => 'RUB', 'payment' => ['currency' => 'EUR']], ['payment.currency must be identical to currency']],
            ],
        ];

        yield 'attributes at a key' => [
            static fn(): Rule => Assert::key('lines')->each(Assert::attributes(Line::class)),
            [
                [['lines' => [['sku' => 'A', 'qty' => 1]]], []],
                [['lines' => [['sku' => 'a', 'qty' => 1], 1]], ['lines[0].sku must match "/^[A-Z0-9-]+$/"', 'lines[1] must be of type array|' . Line::class . ', int given']],
            ],
        ];

        yield 'attributes of a class without properties' => [
            static fn(): Rule => Assert::attributes(stdClass::class),
            [[[], []], [new stdClass(), []], [1, ['value must be of type array|stdClass, int given']]],
        ];

        yield 'attributes of a class that holds itself' => [
            static fn(): Rule => Assert::attributes(Category::class),
            [
                [['name' => 'a', 'children' => [['name' => 'b']]], []],
                [['name' => 'a', 'parent' => ['name' => ' ']], ['parent.name must not be blank']],
            ],
        ];

        yield 'a predicate of its own' => [
            static fn(): Rule => new Predicate('mine', ['value' => Assert::value()], static fn(Operands $operands): bool => $operands->value('value') === 1, 'be one'),
            [[1, []], [2, ['value must be one']]],
        ];

        yield 'an expression of its own' => [
            static fn(): Rule => Assert::isString(new readonly class implements Expression {
                #[Override]
                public function evaluate(Context $context): Operand
                {
                    return new Operand($context->value, 'mine');
                }
            }),
            [['a', []], [1, ['mine must be of type string, int given']]],
        ];

        yield 'a length of an expression of its own' => [
            static fn(): Rule => Assert::lessThan(Assert::length(new readonly class implements Expression {
                #[Override]
                public function evaluate(Context $context): Operand
                {
                    return new Operand($context->value, 'mine');
                }
            }), 2),
            [['a', []], ['abc', ['length of mine must be less than 2']]],
        ];

        yield 'a predicate of its own under a known name' => [
            static fn(): Rule => new Predicate('type', ['value' => Assert::value()], static fn(Operands $operands): bool => $operands->value('value') === 1, 'be one', options: ['type' => 'string']),
            [[1, []], ['a', ['value must be one']]],
        ];

        yield 'a sequence, negated' => [
            static fn(): Rule => Assert::not(new Sequence(Assert::isString(Assert::value()), Assert::uuid(Assert::value()))),
            [['abc', []], [1, []], ['123e4567-e89b-12d3-a456-426614174000', ['value must not be of type string, string given or value must not be a UUID']]],
        ];

        yield 'a chain over an expression of its own' => [
            static fn(): Rule => Assert::that(Assert::length(Assert::value()))->lessThan(2),
            [['a', []], ['abc', ['length of value must be less than 2']]],
        ];

        yield 'a chain over a literal' => [static fn(): Rule => Assert::that(5)->isInt(), [[null, []]]];

        yield 'a literal list with a float' => [
            static fn(): Rule => Assert::in(Assert::value(), [1, 1.5]),
            [[1.5, []], [2, ['value must be one of [1, 1.5]']]],
        ];

        yield 'a literal object' => [
            static fn(): Rule => Assert::in(Assert::value(), [1, [new stdClass()]]),
            [[1, []], [2, ['value must be one of [1, [stdClass]]']]],
        ];

        yield 'keys of an ArrayAccess' => [
            static fn(): Rule => Assert::key('a', 'b')->isString(),
            [[new ArrayObject(['a' => new ArrayObject(['b' => 'x'])]), []], [new ArrayObject(['a' => []]), ['a.b must be of type string, null given']]],
        ];

        yield 'an optional path' => [
            static fn(): Rule => Assert::key('a', 'b')->optional()->isString(),
            [[['a' => ['b' => 'x']], []], [['a' => []], []], [[], []], [['a' => ['b' => 1]], ['a.b must be of type string, int given']]],
        ];

        yield 'a path that exists' => [
            static fn(): Rule => Assert::exists(Assert::ref('a', 'b')),
            [[['a' => ['b' => null]], []], [['a' => (object) ['b' => 1]], []], [['a' => 1], ['a.b must exist']]],
        ];
    }

    /**
     * @param Closure(): Rule $rule
     */
    #[DataProvider('provideWritesKnownRulesAsCodeCases')]
    public function testWritesKnownRulesAsCode(Closure $rule): void
    {
        self::assertStringNotContainsString('->check(', Compiler::compile($rule())[0]);
        self::assertStringNotContainsString('->check(', Compiler::compile(Assert::not($rule()))[0]);
    }

    /**
     * @return iterable<string, array{Closure(): Rule}>
     */
    public static function provideWritesKnownRulesAsCodeCases(): iterable
    {
        $value = static fn(): Ref => Assert::value();

        yield 'attributes' => [static fn(): Rule => Assert::attributes(Order::class)];

        yield 'attributes of a class without properties' => [static fn(): Rule => Assert::attributes(stdClass::class)];

        yield 'attributes at a key' => [static fn(): Rule => Assert::key('a')->each(Assert::attributes(Line::class))];

        yield 'types' => [static fn(): Rule => Assert::all(
            Assert::isString($value()),
            Assert::isInt($value()),
            Assert::isFloat($value()),
            Assert::isBool($value()),
            Assert::isNull($value()),
            Assert::isArray($value()),
            Assert::isList($value()),
            Assert::type($value(), 'list|int'),
            Assert::isObject($value()),
            Assert::isIterable($value()),
            Assert::isCallable($value()),
            Assert::isNumeric($value()),
            Assert::type($value(), 'scalar'),
            Assert::type($value(), 'mixed'),
            Assert::type($value(), 'int|string'),
            Assert::instanceOf($value(), stdClass::class),
        )];

        yield 'values' => [static fn(): Rule => Assert::all(
            Assert::exists(Assert::ref('a')),
            Assert::equal($value(), 1),
            Assert::in($value(), [1]),
            Assert::empty($value()),
        )];

        yield 'comparisons' => [static fn(): Rule => Assert::all(
            Assert::lessThan($value(), 1),
            Assert::lessThanOrEqual($value(), 1),
            Assert::greaterThan($value(), 1),
            Assert::greaterThanOrEqual($value(), 1),
            Assert::between($value(), 1, 2, false, false),
            Assert::lessThan(Assert::length($value()), 1),
            Assert::lessThan(Assert::count($value()), 1),
        )];

        yield 'a pattern' => [static fn(): Rule => Assert::regex($value(), '/a/')];

        yield 'logic' => [static fn(): Rule => Assert::any(
            Assert::not(Assert::isNull($value())),
            Assert::when(Assert::isNull($value()), Assert::isNull($value()), Assert::isNull($value())),
            Assert::each($value(), Assert::isNull($value())),
            Assert::some($value(), Assert::isNull($value())),
            new Sequence(Assert::isNull($value()), Assert::isNull($value())),
        )];

        yield 'chains' => [static fn(): Rule => Assert::key('a', 'b')->optional()->nullable()->isString()->length()->lessThan(3)];

        yield 'formats' => [static fn(): Rule => Assert::all(
            Assert::email($value(), true),
            Assert::uuid($value()),
            Assert::url($value(), ['ftp']),
            Assert::dateFormat($value(), 'Y'),
            Assert::ip($value()),
            Assert::hostname($value()),
            Assert::uri($value()),
            Assert::uriReference($value()),
            Assert::date($value()),
            Assert::dateTime($value()),
            Assert::time($value()),
            Assert::duration($value()),
            Assert::jsonPointer($value()),
            Assert::json($value()),
            Assert::base64($value()),
            Assert::ulid($value()),
            Assert::macAddress($value()),
            Assert::bic($value()),
            Assert::cidr($value()),
            Assert::cidr($value(), 6),
            Assert::encoding($value(), 'ASCII'),
            Assert::timezone($value()),
        )];

        yield 'strings, numbers, arrays' => [static fn(): Rule => Assert::all(
            Assert::alpha($value(), true),
            Assert::alphanumeric($value()),
            Assert::digits($value()),
            Assert::lowercase($value()),
            Assert::uppercase($value()),
            Assert::blank($value()),
            Assert::slug($value()),
            Assert::hexColor($value()),
            Assert::semver($value()),
            Assert::startsWith($value(), 'a'),
            Assert::endsWith($value(), Assert::ref('a')),
            Assert::contains($value(), 1),
            Assert::multipleOf($value(), 2),
            Assert::multipleOf($value(), Assert::ref('a')),
            Assert::unique($value()),
        )];

        yield 'codes' => [static fn(): Rule => Assert::all(
            Assert::countryCode($value()),
            Assert::currencyCode($value()),
            Assert::languageCode($value()),
            Assert::iban($value()),
            Assert::luhn($value()),
            Assert::isbn($value(), 13),
        )];
    }

    /**
     * @param Closure(): Rule $rule
     */
    #[DataProvider('provideCallsOtherRulesCases')]
    public function testCallsOtherRules(Closure $rule): void
    {
        self::assertStringContainsString('->check(', Compiler::compile($rule())[0]);
    }

    /**
     * @return iterable<string, array{Closure(): Rule}>
     */
    public static function provideCallsOtherRulesCases(): iterable
    {
        yield 'a class that holds itself' => [static fn(): Rule => Assert::attributes(Category::class)];

        yield 'loose' => [static fn(): Rule => Assert::equal(Assert::value(), 1, false)];

        yield 'loosely one of' => [static fn(): Rule => Assert::in(Assert::value(), [1], false)];

        yield 'one of choices from the data' => [static fn(): Rule => Assert::in(Assert::value(), Assert::ref('a'))];

        yield 'a pattern from the data' => [static fn(): Rule => Assert::regex(Assert::value(), Assert::ref('a'))];

        yield 'an invalid pattern' => [static fn(): Rule => Assert::regex(Assert::value(), '/(/')];

        yield 'keys' => [static fn(): Rule => Assert::keys(Assert::value())];
    }

    #[DataProvider('providePrunesCases')]
    public function testPrunes(string $code, string $pruned): void
    {
        self::assertSame($pruned, Pruning::of($code));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function providePrunesCases(): iterable
    {
        $guard = static fn(string $condition, string $leave = 'return false;'): string => "if (!({$condition})) {\n{$leave}\n}\n";

        yield 'a check made again' => [$guard('A') . $guard('A'), $guard('A')];

        yield 'a check made again, leaving by goto' => [$guard('A', 'goto l3;') . $guard('A', 'goto l4;'), $guard('A', 'goto l3;')];

        yield 'another check' => [$guard('A') . $guard('B'), $guard('A') . $guard('B')];

        yield 'what follows a proven check' => [$guard('A') . $guard('A || B'), $guard('A')];

        yield 'what follows another check' => [$guard('A') . $guard('B || A'), $guard('A') . $guard('B || A')];

        yield 'an int is a number' => [
            $guard('\is_int($v1)') . $guard('(\is_int($v1) || \is_float($v1)) || R'),
            $guard('\is_int($v1)'),
        ];

        yield 'a float is a number' => [
            $guard('\is_float($v12)') . $guard('(\is_int($v12) || \is_float($v12))'),
            $guard('\is_float($v12)'),
        ];

        yield 'an int of an expression' => [
            $guard('\is_int(f($v1))') . $guard('(\is_int(f($v1)) || \is_float(f($v1)))'),
            $guard('\is_int(f($v1))') . $guard('(\is_int(f($v1)) || \is_float(f($v1)))'),
        ];

        yield 'not only an int' => [
            $guard('x \is_int($v1)') . $guard('(\is_int($v1) || \is_float($v1))'),
            $guard('x \is_int($v1)') . $guard('(\is_int($v1) || \is_float($v1))'),
        ];

        yield 'a label: code may jump in' => [$guard('A') . "goto l1;\nl1:\n" . $guard('A'), $guard('A') . "goto l1;\nl1:\n" . $guard('A')];

        yield 'a label nothing jumps to' => [$guard('A') . "goto l12;\nl1:\n" . $guard('A'), $guard('A') . "goto l12;\n"];

        yield 'a block in' => [$guard('A') . 'foreach ($v0 as $v1) {' . "\n" . $guard('A') . "}\n", $guard('A') . 'foreach ($v0 as $v1) {' . "\n" . $guard('A') . "}\n"];

        yield 'a line that only ends as a label' => [$guard('A') . "x l1:\n" . $guard('A'), $guard('A') . "x l1:\n"];

        yield 'a line that only starts as a label' => [$guard('A') . "l1: x\n" . $guard('A'), $guard('A') . "l1: x\n"];

        yield 'not a guard: before it' => ["x if (!(A)) {\nreturn false;\n}\n" . $guard('A'), "x if (!(A)) {\nreturn false;\n}\n" . $guard('A')];

        yield 'not a guard: after it' => ["if (!(A)) { x\nreturn false;\n}\n" . $guard('A'), "if (!(A)) { x\nreturn false;\n}\n" . $guard('A')];

        yield 'not leaving: before' => ["if (!(A)) {\nx return false;\n}\n" . $guard('A'), "if (!(A)) {\nx return false;\n}\n" . $guard('A')];

        yield 'not leaving: after' => ["if (!(A)) {\nreturn false; x\n}\n" . $guard('A'), "if (!(A)) {\nreturn false; x\n}\n" . $guard('A')];

        yield 'not closed' => ["if (!(A)) {\nreturn false;\n} x\n" . $guard('A'), "if (!(A)) {\nreturn false;\n} x\n" . $guard('A')];

        $read = static fn(string $into, string $from, string $key = "'a'"): string => "{$into} = (\\is_array({$from}) ? ({$from}[{$key}] ?? null) : \\EugeneErg\\Assert\\Compilation\\Runtime::read({$from}, {$key}));\n";

        yield 'a key read again' => [
            $read('$v1', '$v0') . $guard('\is_string($v1)') . $read('$v2', '$v0') . $guard('\is_string($v2)') . $guard('f($v2)', 'goto l$v2;'),
            $read('$v1', '$v0') . $guard('\is_string($v1)') . $guard('f($v1)', 'goto l$v1;'),
        ];

        yield 'another key' => [
            $read('$v1', '$v0') . $read('$v2', '$v0', "'b'") . $guard('f($v1, $v2)'),
            $read('$v1', '$v0') . $read('$v2', '$v0', "'b'") . $guard('f($v1, $v2)'),
        ];

        yield 'a key of another value' => [
            $read('$v2', '$v0') . $read('$v3', '$v1') . $guard('f($v2, $v3)'),
            $read('$v2', '$v0') . $read('$v3', '$v1') . $guard('f($v2, $v3)'),
        ];

        yield 'a key read again past a label' => [
            $read('$v1', '$v0') . $guard('f($v1)', 'goto l9;') . "l9:\n" . $read('$v2', '$v0') . $guard('f($v2)'),
            $read('$v1', '$v0') . $guard('f($v1)', 'goto l9;') . "l9:\n" . $read('$v2', '$v0') . $guard('f($v2)'),
        ];

        yield 'a key read again in a block' => [
            $read('$v1', '$v0') . $guard('f($v1)') . "{\n" . $read('$v2', '$v0') . $guard('f($v2)') . "}\n",
            $read('$v1', '$v0') . $guard('f($v1)') . "{\n" . $read('$v2', '$v0') . $guard('f($v2)') . "}\n",
        ];

        yield 'a key of a key read again' => [
            $read('$v1', '$v0') . $read('$v2', '$v0') . $read('$v3', '$v2', "'b'") . $guard('f($v1, $v3)'),
            $read('$v1', '$v0') . $read('$v3', '$v1', "'b'") . $guard('f($v1, $v3)'),
        ];

        yield 'a key nothing uses' => [$read('$v1', '$v0') . $guard('A'), $guard('A')];

        yield 'a key of a key nothing uses' => [
            $read('$v1', '$v0') . $read('$v2', '$v1', "'b'") . $read('$v3', '$v2', "'c'") . $guard('A'),
            $guard('A'),
        ];

        yield 'not only a read' => ["\$v1 = g() + {$read('$v1', '$v0')}" . $guard('A'), "\$v1 = g() + {$read('$v1', '$v0')}" . $guard('A')];

        yield 'an array is iterable' => [
            $guard('\is_array($v3)') . $guard('is_iterable($v3)') . $guard('is_iterable($v4)'),
            $guard('\is_array($v3)') . $guard('is_iterable($v4)'),
        ];

        yield 'an array of an expression' => [
            $guard('\is_array(f($v3))') . $guard('is_iterable($v3)'),
            $guard('\is_array(f($v3))') . $guard('is_iterable($v3)'),
        ];

        yield 'not only an array' => [
            $guard('x \is_array($v3)') . $guard('is_iterable($v3)'),
            $guard('x \is_array($v3)') . $guard('is_iterable($v3)'),
        ];
    }

    /**
     * @param class-string $class
     * @param list<string> $messages
     */
    #[DataProvider('provideOtherKeysOfAClassCases')]
    public function testOtherKeysOfAClass(string $class, mixed $data, array $messages): void
    {
        $rule = Assert::attributes($class);

        self::assertSame($messages, array_map(static fn(Violation $violation): string => $violation->message, $rule->violations($data)));
        self::assertCompiledAgrees($rule, $data, $messages);
    }

    /**
     * @return iterable<string, array{class-string, mixed, list<string>}>
     */
    public static function provideOtherKeysOfAClassCases(): iterable
    {
        yield 'its keys' => [Closed::class, ['order_id' => 'a', 'prio' => 'high', 'secret' => 5], []];

        yield 'another key' => [Closed::class, ['order_id' => 'a', 'prioritty' => 'high'], ['prioritty must not exist']];

        yield 'the name of a property that has a key' => [Closed::class, ['order_id' => 'a', 'priority' => 'high'], ['priority must not exist']];

        yield 'a number' => [Closed::class, ['order_id' => 'a', 7 => null], ['[7] must not exist']];

        yield 'after the violations of its keys' => [Closed::class, ['other' => 1], ['order_id must exist', 'other must not exist']];

        yield 'a class inside that takes any' => [Closed::class, ['order_id' => 'a', 'open' => ['UserName' => 'b', 'other' => 1]], []];

        yield 'a class inside that does not' => [
            Closed::class,
            ['order_id' => 'a', 'lines' => [['theSku' => 'b'], ['theSku' => 'c', 'made' => 1]]],
            ['lines[1].made must not exist'],
        ];

        yield 'an object of a child class' => [ClosedBase::class, new ClosedChild('a', 'more'), []];

        yield 'an object of a child class, broken' => [ClosedBase::class, new ClosedChild('', 'more'), ['length of name must be greater than or equal to 1']];

        yield 'an array of a child class' => [ClosedBase::class, ['name' => 'a', 'more' => 'b'], ['more must not exist']];

        yield 'a class without properties, nothing' => [ClosedEmpty::class, [], []];

        yield 'a class without properties, its object' => [ClosedEmpty::class, new ClosedEmpty(), []];

        yield 'a class without properties, a key' => [ClosedEmpty::class, ['a' => 1], ['a must not exist']];

        yield 'a class that says nothing of them' => [Pascal::class, ['UserName' => 'a', 'other' => 1], []];

        yield 'no array' => [Closed::class, 5, ['value must be of type array|' . Closed::class . ', int given']];
    }

    /**
     * @param list<string> $messages
     */
    #[DataProvider('provideKeysOfAnyDataCases')]
    public function testKeysOfAnyData(bool $extra, mixed $data, array $messages): void
    {
        $rule = Assert::keys(Assert::value(), ['a'], ['b'], $extra);

        self::assertSame($messages, array_map(static fn(Violation $violation): string => $violation->message, $rule->violations($data)));
        self::assertCompiledAgrees($rule, $data, $messages);
    }

    /**
     * @return iterable<string, array{bool, mixed, list<string>}>
     */
    public static function provideKeysOfAnyDataCases(): iterable
    {
        yield 'the required' => [false, ['a' => null], []];

        yield 'all' => [false, ['a' => 1, 'b' => 2], []];

        yield 'none' => [false, [], ['a must exist']];

        yield 'another' => [false, ['a' => 1, 'c' => 1], ['c must not exist']];

        yield 'another, let by' => [true, ['a' => 1, 'c' => 1], []];

        yield 'none, others let by' => [true, ['c' => 1], ['a must exist']];

        yield 'an object' => [false, (object) ['a' => 1], []];

        yield 'an object with another' => [false, (object) ['a' => 1, 'c' => 1], ['c must not exist']];

        yield 'no array' => [false, 5, ['value must be of type array|object, int given']];
    }

    public function testADefaultOfAClass(): void
    {
        // the limit missing is the default, 100
        $valid = Assert::compile(Assert::attributes(Line::class))->closure();

        self::assertTrue($valid(['sku' => 'A', 'qty' => 50]));
        self::assertFalse($valid(['sku' => 'A', 'qty' => 101]));
    }

    public function testAClosureOfValues(): void
    {
        $valid = Assert::compile(Assert::that(Assert::value())->isString()->byteLength()->lessThanOrEqual(2))->closure();

        self::assertTrue($valid('ж'));
        self::assertFalse($valid('жж1'));
        self::assertFalse($valid(5));
    }

    public function testInsideAnotherRule(): void
    {
        // the context it is given: of an element, under the data; of a key that is missing
        $element = Assert::each(Assert::ref('items'), Assert::compile(Assert::lessThan(Assert::value(), Assert::parent(2, 'max'))));
        $missing = Assert::compile(Assert::exists(Assert::ref('a')));

        self::assertSame([], $element->violations(['max' => 3, 'items' => [1, 2]]));
        self::assertSame(['items[1] must be less than max'], array_map(static fn(Violation $violation): string => $violation->message, $element->violations(['max' => 2, 'items' => [1, 2]])));
        self::assertSame([], $missing->check(Context::root(['x' => ['a' => 1]])->child('x')));
        self::assertNotSame([], $missing->check(Context::root(['x' => ['a' => 1]])->child('y')));
    }

    /**
     * @param Closure(): Rule $rule
     */
    #[DataProvider('provideWritesThisCodeCases')]
    public function testWritesThisCode(string $name, Closure $rule): void
    {
        self::assertStringEqualsFile(__DIR__ . '/Fixtures/compiled/' . $name . '.txt', Compiler::compile($rule())[0] . "\n");
    }

    /**
     * The code itself, pinned: the shortcuts it takes (a key read once, numbers checked inline) are
     * invisible in what it answers.
     *
     * @return iterable<string, array{string, Closure(): Rule}>
     */
    public static function provideWritesThisCodeCases(): iterable
    {
        yield 'order' => ['order', static fn(): Rule => Assert::all(
            Assert::key('id')->isString()->length()->between(1, 36),
            Assert::key('maxQty')->nullable()->isInt()->greaterThanOrEqual(Assert::ref('minQty')),
            Assert::key('lines')->optional()->isArray()->each(Assert::all(
                Assert::key('sku')->regex('/^[A-Z]+$/'),
                Assert::key('qty')->between(1, Assert::parent(2, 'maxQty'), false, false),
            )),
        )];

        yield 'negated' => ['negated', static fn(): Rule => Assert::not(Assert::all(
            Assert::when(Assert::exists(Assert::ref('a', 'b')), Assert::equal(Assert::ref('a', 'b'), 'x'), Assert::empty(Assert::value())),
            Assert::when(Assert::isNull(Assert::value()), Assert::lessThan(Assert::count(Assert::value()), 2)),
            Assert::any(Assert::isNull(Assert::value()), Assert::isBool(Assert::value())),
            Assert::some(Assert::value(), Assert::isInt(Assert::value())),
            new Sequence(Assert::isString(Assert::value()), Assert::isNumeric(Assert::value())),
        ))];

        yield 'fallback' => ['fallback', static fn(): Rule => Assert::each(
            Assert::ref('a', 'b'),
            Assert::all(Assert::eachKey(Assert::parent(1, 'c'), Assert::isString(Assert::value())), Assert::exists(Assert::parent(1, 'd'))),
        )];

        yield 'a class' => ['line', static fn(): Rule => Assert::attributes(Line::class)];

        yield 'a class of no other keys' => ['closed', static fn(): Rule => Assert::attributes(ClosedLine::class)];

        yield 'bytes' => ['bytes', static fn(): Rule => Assert::that(Assert::value())->isString()->byteLength()->lessThanOrEqual(64)];

        yield 'callback' => ['callback', static fn(): Rule => Assert::all(
            Assert::callback(Assert::ref('a'), static fn(mixed $value): bool => $value === 1),
            Assert::not(Assert::callback(Assert::ref('b'), static fn(mixed $value): bool => $value === 2)),
        )];

        yield 'above' => ['above', static fn(): Rule => Assert::all(
            Assert::isString(Assert::parent(1, 'x')),
            Assert::exists(Assert::parent(2, 'x', 'y')),
            Assert::exists(Assert::ref('z')),
        )];

        yield 'literals' => ['literals', static fn(): Rule => Assert::all(
            Assert::in(Assert::value(), [1, 1.5]),
            Assert::in(Assert::value(), ['a', null, true]),
            Assert::lessThan(Assert::value(), 2.5),
            Assert::lessThanOrEqual(Assert::ref('a'), 'b'),
            Assert::greaterThan(Assert::value(), Assert::ref('b')),
            Assert::lessThan(Assert::length(Assert::ref('c')), 3),
            Assert::equal(Assert::value(), ['k' => [1], 2 => 'v']),
        )];

        yield 'formats' => ['formats', static fn(): Rule => Assert::all(
            Assert::email(Assert::value(), true),
            Assert::url(Assert::ref('a'), ['ftp', 'sftp']),
            Assert::ip(Assert::value()),
            Assert::ip(Assert::value(), 6),
            Assert::dateFormat(Assert::value(), 'Y-m-d'),
            Assert::date(Assert::value()),
        )];

        yield 'strings' => ['strings', static fn(): Rule => Assert::all(
            Assert::alpha(Assert::value(), true),
            Assert::startsWith(Assert::value(), 'a'),
            Assert::endsWith(Assert::value(), Assert::ref('a')),
            Assert::multipleOf(Assert::ref('b'), 2.5),
            Assert::multipleOf(Assert::ref('b'), Assert::ref('c')),
            Assert::unique(Assert::ref('d')),
        )];

        yield 'types' => ['types', static fn(): Rule => Assert::all(
            Assert::isIterable(Assert::value()),
            Assert::type(Assert::value(), 'int|string'),
            Assert::isNull(Assert::value()),
            Assert::type(Assert::value(), 'mixed'),
            Assert::instanceOf(Assert::value(), stdClass::class),
            Assert::isCallable(Assert::value()),
            Assert::isFloat(Assert::value()),
            Assert::isObject(Assert::value()),
            Assert::type(Assert::value(), 'scalar'),
            Assert::isList(Assert::value()),
        )];
    }

    public function testKeepsTheRule(): void
    {
        $rule = Assert::isString(Assert::value());

        self::assertSame($rule, Assert::compile($rule)->rule);
    }

    public function testWorksInsideOtherRules(): void
    {
        $compiled = Assert::compile(Assert::all(
            Assert::lessThan(Assert::ref('qty'), Assert::parent(2, 'max')),
            Assert::exists(Assert::parent(2, 'max')),
        ));
        $rule = Assert::each(Assert::ref('lines'), $compiled);

        self::assertTrue($rule->validate(['max' => 5, 'lines' => [['qty' => 1]]]));
        self::assertSame(
            ['lines[0].qty must be less than max'],
            array_map(static fn(Violation $violation): string => $violation->message, $rule->violations(['max' => 5, 'lines' => [['qty' => 9]]])),
        );
        self::assertFalse(Assert::compile(Assert::each(Assert::ref('lines'), Assert::exists(Assert::parent(2, 'max'))))->validate(['lines' => [1]]));
    }

    public function testNegatedAsksTheRule(): void
    {
        $rule = Assert::not(Assert::compile(Assert::isString(Assert::value())));

        self::assertTrue($rule->validate(1));
        self::assertSame(['value must not be of type string, string given'], array_map(static fn(Violation $violation): string => $violation->message, $rule->violations('a')));
        // a guard fails the rule both ways: the length of what is not a string
        self::assertFalse(Assert::not(Assert::compile(Assert::lessThan(Assert::length(Assert::value()), 3)))->validate(5));
    }

    public function testAChainWithoutRules(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The chain has no rules.');

        Assert::compile(Assert::key('a'))->validate([]);
    }

    public function testReferencesAboveTheRoot(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('above the root of the data');

        Assert::compile(Assert::isString(Assert::parent()))->validate(1);
    }
}

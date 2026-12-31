<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Compilation\Hot;
use ArrayObject;
use Closure;
use Countable;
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
use LogicException;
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
#[CoversClass(Chain::class)]
#[UsesClass(Calls::class)]
#[UsesClass(Checks::class)]
#[UsesClass(Assert::class)]
#[UsesClass(Builtins::class)]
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
final class ChainTest extends TestCase
{
    use CompiledAssertions;

    /**
     * @param Closure(): Rule $rule
     * @param list<string>    $expected
     */
    #[DataProvider('provideRules')]
    #[DataProvider('provideChains')]
    public function testMessages(Closure $rule, mixed $data, array $expected): void
    {
        self::assertSame(
            $expected,
            array_map(static fn(Violation $violation): string => $violation->message, $rule()->violations($data)),
        );
        self::assertCompiledAgrees($rule(), $data, $expected);
    }

    /**
     * Every rule method, failing.
     *
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideRules(): iterable
    {
        yield 'exists' => [static fn(): Rule => Assert::key('x')->exists(), [], ['x must exist']];

        yield 'type' => [static fn(): Rule => Assert::key('x')->type('int|null'), ['x' => 'a'], ['x must be of type int|null, string given']];

        yield 'isString' => [static fn(): Rule => Assert::key('x')->isString(), ['x' => 1], ['x must be of type string, int given']];

        yield 'isInt' => [static fn(): Rule => Assert::key('x')->isInt(), ['x' => 'a'], ['x must be of type int, string given']];

        yield 'isFloat' => [static fn(): Rule => Assert::key('x')->isFloat(), ['x' => 1], ['x must be of type float, int given']];

        yield 'isBool' => [static fn(): Rule => Assert::key('x')->isBool(), ['x' => 1], ['x must be of type bool, int given']];

        yield 'isNull' => [static fn(): Rule => Assert::key('x')->isNull(), ['x' => 1], ['x must be of type null, int given']];

        yield 'isArray' => [static fn(): Rule => Assert::key('x')->isArray(), ['x' => 1], ['x must be of type array, int given']];

        yield 'isObject' => [static fn(): Rule => Assert::key('x')->isObject(), ['x' => 1], ['x must be of type object, int given']];

        yield 'isIterable' => [static fn(): Rule => Assert::key('x')->isIterable(), ['x' => 1], ['x must be of type iterable, int given']];

        yield 'isCallable' => [static fn(): Rule => Assert::key('x')->isCallable(), ['x' => 1], ['x must be of type callable, int given']];

        yield 'isNumeric' => [static fn(): Rule => Assert::key('x')->isNumeric(), ['x' => 'a'], ['x must be of type numeric, string given']];

        yield 'instanceOf' => [static fn(): Rule => Assert::key('x')->instanceOf(Countable::class), ['x' => new stdClass()], ['x must be of type Countable, stdClass given']];

        yield 'isA' => [static fn(): Rule => Assert::key('x')->isA(Countable::class), ['x' => ArrayObject::class], ['x must be a "Countable"']];

        yield 'isA with class names' => [static fn(): Rule => Assert::key('x')->isA(Countable::class, true), ['x' => ArrayObject::class], []];

        yield 'isSubclassOf' => [static fn(): Rule => Assert::key('x')->isSubclassOf(Exception::class), ['x' => RuntimeException::class], ['x must be a subclass of "Exception"']];

        yield 'isSubclassOf with class names' => [static fn(): Rule => Assert::key('x')->isSubclassOf(Exception::class, true), ['x' => RuntimeException::class], []];

        yield 'equal' => [static fn(): Rule => Assert::key('x')->equal(1), ['x' => '1'], ['x must be identical to 1']];

        yield 'equal, loose' => [static fn(): Rule => Assert::key('x')->equal(1, false), ['x' => '1'], []];

        yield 'in' => [static fn(): Rule => Assert::key('x')->in([1]), ['x' => '1'], ['x must be one of [1]']];

        yield 'in, loose' => [static fn(): Rule => Assert::key('x')->in([1], false), ['x' => '1'], []];

        yield 'empty' => [static fn(): Rule => Assert::key('x')->empty(), ['x' => 1], ['x must be empty']];

        yield 'notEmpty' => [static fn(): Rule => Assert::key('x')->notEmpty(), ['x' => ''], ['x must not be empty']];

        yield 'callback' => [static fn(): Rule => Assert::key('x')->callback(static fn(mixed $value): bool => false, 'be odd'), ['x' => 1], ['x must be odd']];

        yield 'callback, default expectation' => [static fn(): Rule => Assert::key('x')->callback(static fn(mixed $value): bool => false), ['x' => 1], ['x must satisfy the callback']];

        yield 'lessThan' => [static fn(): Rule => Assert::key('x')->lessThan(1), ['x' => 1], ['x must be less than 1']];

        yield 'lessThanOrEqual' => [static fn(): Rule => Assert::key('x')->lessThanOrEqual(1), ['x' => 2], ['x must be less than or equal to 1']];

        yield 'greaterThan' => [static fn(): Rule => Assert::key('x')->greaterThan(1), ['x' => 1], ['x must be greater than 1']];

        yield 'greaterThanOrEqual' => [static fn(): Rule => Assert::key('x')->greaterThanOrEqual(1), ['x' => 0], ['x must be greater than or equal to 1']];

        yield 'between' => [static fn(): Rule => Assert::key('x')->between(1, 3), ['x' => 4], ['x must be greater than or equal to 1 and less than or equal to 3']];

        yield 'between, exclusive' => [static fn(): Rule => Assert::key('x')->between(1, 3, false, false), ['x' => 3], ['x must be greater than 1 and less than 3']];

        yield 'regex' => [static fn(): Rule => Assert::key('x')->regex('/a/'), ['x' => 'b'], ['x must match "/a/"']];

        yield 'keys' => [static fn(): Rule => Assert::key('u')->keys(['id'], ['name']), ['u' => ['x' => 1]], ['u.id must exist', 'u.x must not exist']];

        yield 'keys, extra allowed' => [static fn(): Rule => Assert::key('u')->keys(['id'], extra: true), ['u' => ['id' => 1, 'x' => 1]], []];

        yield 'keys, defaults' => [static fn(): Rule => Assert::key('u')->keys(), ['u' => ['x' => 1]], ['u.x must not exist']];

        yield 'email' => [static fn(): Rule => Assert::key('x')->email(), ['x' => 'жена@example.com'], ['x must be an email address']];

        yield 'email, unicode' => [static fn(): Rule => Assert::key('x')->email(true), ['x' => 'жена@example.com'], []];

        yield 'uuid' => [static fn(): Rule => Assert::key('x')->uuid(), ['x' => 'a'], ['x must be a UUID']];

        yield 'url' => [static fn(): Rule => Assert::key('x')->url(), ['x' => 'ftp://a.b'], ['x must be a URL (http, https)']];

        yield 'url, schemes' => [static fn(): Rule => Assert::key('x')->url(['ftp']), ['x' => 'ftp://a.b'], []];

        yield 'dateFormat' => [static fn(): Rule => Assert::key('x')->dateFormat('Y-m-d'), ['x' => '2026-13-01'], ['x must be a date in the format Y-m-d']];

        yield 'ip' => [static fn(): Rule => Assert::key('x')->ip(), ['x' => 'a'], ['x must be an IP address']];

        yield 'ip, version' => [static fn(): Rule => Assert::key('x')->ip(4), ['x' => '::1'], ['x must be an IPv4 address']];

        yield 'hostname' => [static fn(): Rule => Assert::key('x')->hostname(), ['x' => '-'], ['x must be a host name']];

        yield 'uri' => [static fn(): Rule => Assert::key('x')->uri(), ['x' => 'a'], ['x must be a URI']];

        yield 'uriReference' => [static fn(): Rule => Assert::key('x')->uriReference(), ['x' => 'a b'], ['x must be a URI reference']];

        yield 'date' => [static fn(): Rule => Assert::key('x')->date(), ['x' => '2026-13-01'], ['x must be a date (YYYY-MM-DD)']];

        yield 'dateTime' => [static fn(): Rule => Assert::key('x')->dateTime(), ['x' => '2026'], ['x must be a date and time (RFC 3339)']];

        yield 'time' => [static fn(): Rule => Assert::key('x')->time(), ['x' => '25:00:00Z'], ['x must be a time (RFC 3339)']];

        yield 'duration' => [static fn(): Rule => Assert::key('x')->duration(), ['x' => 'P'], ['x must be a duration (ISO 8601)']];

        yield 'jsonPointer' => [static fn(): Rule => Assert::key('x')->jsonPointer(), ['x' => 'a'], ['x must be a JSON pointer']];

        yield 'json' => [static fn(): Rule => Assert::key('x')->json(), ['x' => '{'], ['x must be valid JSON']];

        yield 'base64' => [static fn(): Rule => Assert::key('x')->base64(), ['x' => '!'], ['x must be base64']];

        yield 'ulid' => [static fn(): Rule => Assert::key('x')->ulid(), ['x' => 'a'], ['x must be a ULID']];

        yield 'bic' => [static fn(): Rule => Assert::key('x')->bic(), ['x' => 'a'], ['x must be a BIC']];

        yield 'cidr' => [static fn(): Rule => Assert::key('x')->cidr(4), ['x' => '::/0'], ['x must be a range of IPv4 addresses (CIDR)']];

        yield 'encoding' => [static fn(): Rule => Assert::key('x')->encoding('ASCII'), ['x' => 'ё'], ['x must be text in ASCII']];

        yield 'encoding: UTF-8' => [static fn(): Rule => Assert::key('x')->encoding(), ['x' => "\xFF"], ['x must be text in UTF-8']];

        yield 'isList' => [static fn(): Rule => Assert::key('x')->isList(), ['x' => ['a' => 1]], ['x must be of type list, array given']];

        yield 'macAddress' => [static fn(): Rule => Assert::key('x')->macAddress(), ['x' => 'a'], ['x must be a MAC address']];

        yield 'timezone' => [static fn(): Rule => Assert::key('x')->timezone(), ['x' => 'a'], ['x must be a time zone']];

        yield 'alpha' => [static fn(): Rule => Assert::key('x')->alpha(), ['x' => 'ёж'], ['x must contain only letters']];

        yield 'alpha, unicode' => [static fn(): Rule => Assert::key('x')->alpha(true), ['x' => 'ёж1'], ['x must contain only letters']];

        yield 'alphanumeric' => [static fn(): Rule => Assert::key('x')->alphanumeric(), ['x' => 'ж1'], ['x must contain only letters and digits']];

        yield 'alphanumeric, unicode' => [static fn(): Rule => Assert::key('x')->alphanumeric(true), ['x' => 'ж-'], ['x must contain only letters and digits']];

        yield 'digits' => [static fn(): Rule => Assert::key('x')->digits(), ['x' => 'a'], ['x must contain only digits']];

        yield 'lowercase' => [static fn(): Rule => Assert::key('x')->lowercase(), ['x' => 'A'], ['x must be lowercase']];

        yield 'uppercase' => [static fn(): Rule => Assert::key('x')->uppercase(), ['x' => 'a'], ['x must be uppercase']];

        yield 'blank' => [static fn(): Rule => Assert::key('x')->blank(), ['x' => 'a'], ['x must be blank']];

        yield 'slug' => [static fn(): Rule => Assert::key('x')->slug(), ['x' => 'A'], ['x must be a slug']];

        yield 'hexColor' => [static fn(): Rule => Assert::key('x')->hexColor(), ['x' => 'a'], ['x must be a hexadecimal color']];

        yield 'semver' => [static fn(): Rule => Assert::key('x')->semver(), ['x' => '1'], ['x must be a semantic version']];

        yield 'startsWith' => [static fn(): Rule => Assert::key('x')->startsWith('b'), ['x' => 'a'], ['x must start with "b"']];

        yield 'endsWith' => [static fn(): Rule => Assert::key('x')->endsWith('b'), ['x' => 'a'], ['x must end with "b"']];

        yield 'contains' => [static fn(): Rule => Assert::key('x')->contains('b'), ['x' => 'a'], ['x must contain "b"']];

        yield 'positive' => [static fn(): Rule => Assert::key('x')->positive(), ['x' => 0], ['x must be greater than 0']];

        yield 'negative' => [static fn(): Rule => Assert::key('x')->negative(), ['x' => 0], ['x must be less than 0']];

        yield 'multipleOf' => [static fn(): Rule => Assert::key('x')->multipleOf(2), ['x' => 3], ['x must be a multiple of 2']];

        yield 'unique' => [static fn(): Rule => Assert::key('x')->unique(), ['x' => [1, 1]], ['x must contain no duplicates']];

        yield 'countryCode' => [static fn(): Rule => Assert::key('x')->countryCode(), ['x' => 'ru'], ['x must be a country code (ISO 3166-1 alpha-2)']];

        yield 'currencyCode' => [static fn(): Rule => Assert::key('x')->currencyCode(), ['x' => 'rub'], ['x must be a currency code (ISO 4217)']];

        yield 'languageCode' => [static fn(): Rule => Assert::key('x')->languageCode(), ['x' => 'RU'], ['x must be a language code (ISO 639-1)']];

        yield 'iban' => [static fn(): Rule => Assert::key('x')->iban(), ['x' => 'DE00'], ['x must be an IBAN']];

        yield 'luhn' => [static fn(): Rule => Assert::key('x')->luhn(), ['x' => '12'], ['x must have a valid Luhn check digit']];

        yield 'isbn' => [static fn(): Rule => Assert::key('x')->isbn(), ['x' => '1'], ['x must be an ISBN']];

        yield 'isbn, type' => [static fn(): Rule => Assert::key('x')->isbn(13), ['x' => '0306406152'], ['x must be an ISBN-13']];

        yield 'isRegex' => [static fn(): Rule => Assert::key('x')->isRegex(), ['x' => '/a'], ['x must be a valid regular expression']];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideChains(): iterable
    {
        $email = static fn(): Rule => Assert::key('email')->isString()->regex('/@/');

        yield 'chain holds' => [$email, ['email' => 'a@b'], []];

        yield 'chain stops at the first failure' => [$email, ['email' => 5], ['email must be of type string, int given']];

        yield 'chain: second rule fails' => [$email, ['email' => 'ab'], ['email must match "/@/"']];

        yield 'not chain' => [
            static fn(): Rule => Assert::not(Assert::key('age')->isInt()->greaterThan(5)),
            ['age' => 7],
            ['age must not be of type int, int given or age must not be greater than 5'],
        ];

        yield 'that: a literal' => [static fn(): Rule => Assert::that(7)->lessThan(5), null, ['7 must be less than 5']];

        yield 'that: an expression' => [static fn(): Rule => Assert::that(Assert::value())->isInt(), 'a', ['value must be of type int, string given']];

        yield 'length' => [static fn(): Rule => Assert::key('name')->isString()->length()->between(2, 3), ['name' => 'a'], ['length of name must be greater than or equal to 2 and less than or equal to 3']];

        yield 'byte length' => [static fn(): Rule => Assert::key('name')->isString()->byteLength()->lessThanOrEqual(3), ['name' => 'жж'], ['byte length of name must be less than or equal to 3']];

        yield 'length keeps earlier rules on the value' => [static fn(): Rule => Assert::key('name')->isString()->length()->between(2, 3), ['name' => 5], ['name must be of type string, int given']];

        yield 'count' => [static fn(): Rule => Assert::key('tags')->count()->greaterThan(0), ['tags' => []], ['count of tags must be greater than 0']];

        yield 'optional: missing passes' => [static fn(): Rule => Assert::key('age')->optional()->isInt(), [], []];

        yield 'optional: present is checked' => [static fn(): Rule => Assert::key('age')->optional()->isInt(), ['age' => null], ['age must be of type int, null given']];

        yield 'optional: negated, missing fails' => [static fn(): Rule => Assert::not(Assert::key('age')->optional()->isInt()), [], ['age must exist']];

        yield 'optional keeps the length' => [static fn(): Rule => Assert::key('n')->length()->optional()->lessThan(2), ['n' => 'abc'], ['length of n must be less than 2']];

        yield 'optional keeps nullable' => [static fn(): Rule => Assert::key('n')->nullable()->optional()->isString(), ['n' => null], []];

        yield 'nullable: null passes' => [static fn(): Rule => Assert::key('nick')->nullable()->isString(), ['nick' => null], []];

        yield 'nullable: missing is null' => [static fn(): Rule => Assert::key('nick')->nullable()->isString(), [], []];

        yield 'nullable: a value is checked' => [static fn(): Rule => Assert::key('nick')->nullable()->isString(), ['nick' => 1], ['nick must be of type string, int given']];

        yield 'nullable looks at the value, not the length' => [static fn(): Rule => Assert::key('n')->length()->nullable()->lessThan(2), ['n' => null], []];

        yield 'nullable keeps optional' => [static fn(): Rule => Assert::key('n')->optional()->nullable()->isString(), [], []];

        yield 'nullable keeps the length' => [static fn(): Rule => Assert::key('n')->length()->nullable()->lessThan(2), ['n' => 'abc'], ['length of n must be less than 2']];

        yield 'length keeps the flags' => [static fn(): Rule => Assert::key('n')->optional()->nullable()->length()->lessThan(2), [], []];

        yield 'count keeps the flags' => [static fn(): Rule => Assert::key('n')->optional()->nullable()->count()->lessThan(2), ['n' => null], []];

        yield 'rule keeps the flags' => [static fn(): Rule => Assert::key('n')->optional()->nullable()->rule(Assert::isString(Assert::ref('n'))), [], []];

        yield 'rule' => [static fn(): Rule => Assert::key('a')->rule(Assert::isString(Assert::ref('b'))), ['b' => 1], ['b must be of type string, int given']];

        yield 'each' => [
            static fn(): Rule => Assert::key('items')->each(Assert::key('qty')->between(1, Assert::parent(2, 'max'))),
            ['max' => 3, 'items' => [['qty' => 1], ['qty' => 4]]],
            ['items[1].qty must be greater than or equal to 1 and less than or equal to max'],
        ];

        yield 'some' => [
            static fn(): Rule => Assert::key('roles')->some(Assert::that(Assert::value())->equal('admin')),
            ['roles' => ['user']],
            ['roles[0] must be identical to "admin"'],
        ];

        yield 'some: one is enough' => [
            static fn(): Rule => Assert::key('roles')->some(Assert::that(Assert::value())->equal('admin')),
            ['roles' => ['user', 'admin']],
            [],
        ];
    }

    public function testChainWithoutRules(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The chain has no rules.');

        Assert::key('a')->violations([]);
    }

    /**
     * @param Closure(Chain): Chain $use
     */
    #[DataProvider('provideKeyOnlyCases')]
    public function testKeyOnly(Closure $use): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Only a chain on a key can check presence or elements: start it with Assert::key().');

        $use(Assert::that(5));
    }

    /**
     * @return iterable<string, array{Closure(Chain): Chain}>
     */
    public static function provideKeyOnlyCases(): iterable
    {
        yield 'optional' => [static fn(Chain $chain): Chain => $chain->optional()];

        yield 'exists' => [static fn(Chain $chain): Chain => $chain->exists()];

        yield 'keys' => [static fn(Chain $chain): Chain => $chain->keys()];

        yield 'each' => [static fn(Chain $chain): Chain => $chain->each(Assert::isString(Assert::value()))];

        yield 'some' => [static fn(Chain $chain): Chain => $chain->some(Assert::isString(Assert::value()))];
    }

    public function testIsImmutable(): void
    {
        $base = Assert::key('a');
        $string = $base->isString();

        self::assertSame([], $base->rules);
        self::assertCount(1, $string->rules);
        self::assertNotSame($base, $base->optional());
        self::assertFalse($base->optional);
        self::assertFalse($base->nullable);
        self::assertTrue($base->optional()->optional);
        self::assertTrue($base->nullable()->nullable);
        self::assertSame($base->root, $base->length()->root);
        self::assertEquals(new Length($base->root), $base->length()->subject);
        self::assertEquals(new Count($base->root), $base->count()->subject);
        self::assertEquals(new Literal(5), Assert::that(5)->subject);
        self::assertSame($base->root, Chain::of($base->root)->root);
    }

    public function testKeyPath(): void
    {
        self::assertEquals(new Ref(0, 'a', 1), Assert::key('a', 1)->root);
        self::assertSame([], Assert::key('a', 1)->isInt()->check(Context::root(['a' => [1 => 5]])));
    }
}

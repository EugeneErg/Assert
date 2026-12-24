<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use Psr\Http\Message\UploadedFileInterface;
use SplFileInfo;
use EugeneErg\Assert\Expressions\Count;
use EugeneErg\Assert\Expressions\FileSize;
use EugeneErg\Assert\Expressions\ImageSide;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\ByteLength;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Attributes\Parameters;
use EugeneErg\Assert\Promises\Inspector;
use LogicException;
use ValueError;
use InvalidArgumentException;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Rules\Known;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\When;

/**
 * Builds rules. The first argument of a rule is its subject; any argument is either
 * a literal value or an expression over the validated data:
 *
 *     Assert::lessThan(Assert::ref('min'), Assert::ref('max'))->assert($data);
 *     Assert::lessThan(Assert::value(), 5)->assert(3);
 *     Assert::lessThan(3, 5)->assert();
 */
final class Assert
{
    // Expressions

    /**
     * The rule with its check written as plain PHP code: many times faster on valid data, same violations.
     */
    public static function compile(Rule $rule): Compiled
    {
        return new Compiled($rule);
    }

    /**
     * The value being checked: the data itself, or the current element inside {@see self::each()}.
     */
    public static function value(): Ref
    {
        return new Ref();
    }

    /**
     * A key (or a path of keys) of the value being checked.
     */
    public static function ref(int|string $key, int|string ...$path): Ref
    {
        return new Ref(0, $key, ...$path);
    }

    /**
     * A node $levels up from the value being checked, then down along $path.
     */
    public static function parent(int $levels = 1, int|string ...$path): Ref
    {
        return new Ref($levels, ...$path);
    }

    /**
     * Number of characters in a string.
     */
    public static function length(mixed $of): Length
    {
        return new Length(self::expression($of));
    }

    /**
     * Number of bytes in a string, as strlen() counts them.
     */
    public static function byteLength(mixed $of): ByteLength
    {
        return new ByteLength(self::expression($of));
    }

    /**
     * Size of a file in bytes: an SplFileInfo (an uploaded file of Symfony or Laravel) or an uploaded file of PSR-7.
     */
    public static function fileSize(mixed $of): FileSize
    {
        return new FileSize(self::expression($of));
    }

    /**
     * Width of an image in pixels, by its content: a file as fileSize() takes it, of a format getimagesize() reads
     * (not SVG, which has no size of its own).
     */
    public static function imageWidth(mixed $of): ImageSide
    {
        return new ImageSide(self::expression($of), 'width');
    }

    /**
     * Height of an image in pixels, as {@see imageWidth()}.
     */
    public static function imageHeight(mixed $of): ImageSide
    {
        return new ImageSide(self::expression($of), 'height');
    }

    /**
     * Number of elements in an array or a Countable.
     */
    public static function count(mixed $of): Count
    {
        return new Count(self::expression($of));
    }

    // Chains

    /**
     * The rules of a class, from its public properties: their types, their defaults and the attributes of
     * {@see Attributes}. Checks an array of the properties (a request before it becomes the object) or an object of
     * the class. Read once per class.
     *
     *     Assert::attributes(Order::class)->validate($request->all());
     *
     * @param class-string $class
     */
    public static function attributes(string $class): Nested
    {
        return new Nested(self::value(), $class);
    }

    /**
     * The object of a class from data that passes its attributes: checked first, then built through the
     * constructor. Within, an array becomes the class of its property, a value of a backed enum its case,
     * a date string a date, an array of a collection the collection, and the elements of #[Each(Line::class)]
     * lines. An object of the class is checked and returned as it is. Nothing is set after the constructor: a public
     * property it does not take is its own to fill, and what the data tell of it is checked and left.
     *
     *     $order = Assert::hydrate(Order::class, $request->toArray());
     *
     * @template T of object
     * @template E of \Throwable = ValidationException
     *
     * @param class-string<T>                                     $class
     * @param null|(Closure(non-empty-list<Violation>): E)|string $message what assert() takes
     *
     * @return T
     *
     * @throws E
     */
    public static function hydrate(string $class, mixed $data, Closure|string|null $message = null): object
    {
        if (Promise::isIn($data)) {
            throw new LogicException(\sprintf('A promise is no object %s can be made with: put the object itself in the data, or check them with Assert::inspect().', $class));
        }

        return Once::over(
            static fn() => Hydration::rule($class)->assert($data, $message),
            static fn(): object => Hydration::build($class, $data),
        );
    }

    /**
     * Tells the observer of every check from now on: of violations(), validate(), assert() and hydrate(), by whatever
     * code they are called. A check made within another is a part of it. The {@see Compiled::closure()} of a compiled
     * rule is not observed: it is the check with nothing around it. Null stops it.
     *
     *     $before = Assert::observe($log);
     *
     * @return null|Observer the one set before, to be set back or told too
     */
    public static function observe(?Observer $observer): ?Observer
    {
        $before = Watch::$observer;
        Watch::$observer = $observer;

        return $before;
    }

    /**
     * What is wrong with the data hydrate() would be given, when some objects are not made yet: a {@see Promise} stands
     * for each. No object is made, a default "new Clock()" neither, and no question of known() is asked.
     *
     *     Assert::inspect(Service::class, ['repo' => new Promise(Repo::class)])->violations
     *
     * @param class-string $class
     */
    public static function inspect(string $class, mixed $data): Inspection
    {
        return (new Inspector())->inspect($class, $data);
    }

    /**
     * What hydrate() takes from the data for an object of the class: the parameters of its constructor in order.
     *
     * @param class-string $class
     *
     * @return list<Parameter>
     */
    public static function parameters(string $class): array
    {
        return Parameters::of($class);
    }

    /**
     * The data of an object, as hydrate() takes them back: its public properties at their keys (#[From], #[Keys]),
     * the objects inside as their data, a case of an enum as its value or name, a date in the format of its
     * attribute (RFC 3339 by default), a collection as an array. Nothing is checked: the object is built already.
     *
     *     return new JsonResponse(Assert::extract($order));
     *
     * @return array<array-key, mixed>
     */
    public static function extract(object $object): array
    {
        return Hydration::extract($object);
    }

    /**
     * A chain of rules about a key of the value being checked:
     * Assert::key('email')->isString()->regex('/@/').
     */
    public static function key(int|string $key, int|string ...$path): Chain
    {
        return Chain::of(new Ref(0, $key, ...$path));
    }

    /**
     * A chain of rules about any subject: Assert::that(Assert::value())->isInt()->greaterThan(0).
     */
    public static function that(mixed $subject): Chain
    {
        return Chain::of($subject);
    }

    // Logic

    public static function all(Rule $rule, Rule ...$rules): AllOf
    {
        return new AllOf($rule, ...$rules);
    }

    public static function any(Rule $rule, Rule ...$rules): AnyOf
    {
        return new AnyOf($rule, ...$rules);
    }

    public static function not(Rule $rule): Not
    {
        return new Not($rule);
    }

    /**
     * The rule must hold for every element of the iterable.
     */
    public static function each(Ref $subject, Rule $rule): Each
    {
        return new Each($subject, $rule);
    }

    /**
     * The rule must hold for at least one element of the iterable.
     */
    public static function some(Ref $subject, Rule $rule): Each
    {
        return new Each($subject, $rule, true);
    }

    /**
     * The rule must hold for every key of the iterable: Assert::value() is the key inside it.
     */
    public static function eachKey(Ref $subject, Rule $rule): EachKey
    {
        return new EachKey($subject, $rule);
    }

    /**
     * If $condition holds, $then must hold; otherwise $else must hold, when given.
     */
    public static function when(Rule $condition, Rule $then, ?Rule $else = null): When
    {
        return new When($condition, $then, $else);
    }

    /**
     * If the key is present, the rule must hold; a missing key passes.
     * A present key with a null value is checked like any other value.
     */
    public static function optional(Ref $subject, Rule $rule): When
    {
        return new When(self::exists($subject), $rule);
    }

    // Presence and types

    /**
     * The required keys must be present and, unless $extra, no other key than the required and optional ones.
     *
     * @param list<int|string> $required
     * @param list<int|string> $optional
     */
    public static function keys(Ref $subject, array $required = [], array $optional = [], bool $extra = false): Keys
    {
        return new Keys($subject, $required, $optional, $extra);
    }

    /**
     * The referenced key must be present (its value may be null).
     */
    public static function exists(Ref $subject): Predicate
    {
        return self::builtin(new Predicate(
            'exists',
            ['value' => $subject],
            static fn(Operands $operands): bool => $operands->get('value')->defined,
            'exist',
        ));
    }

    /**
     * @param string $type a type as {@see get_debug_type()} names it, a class, an interface, or a union: "int|string"
     */
    public static function type(mixed $subject, string $type): Predicate
    {
        Types::assertKnown($type);
        $matches = Types::checker($type);

        return self::builtin(new Predicate(
            'type',
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => $matches($operands->value('value')),
            'be of type {expected}, {given} given',
            options: ['type' => $type],
            details: static fn(Operands $operands): array => ['expected' => $type, 'given' => get_debug_type($operands->value('value'))],
        ));
    }

    public static function isString(mixed $subject): Predicate
    {
        return self::type($subject, 'string');
    }

    public static function isInt(mixed $subject): Predicate
    {
        return self::type($subject, 'int');
    }

    public static function isFloat(mixed $subject): Predicate
    {
        return self::type($subject, 'float');
    }

    public static function isBool(mixed $subject): Predicate
    {
        return self::type($subject, 'bool');
    }

    public static function isNull(mixed $subject): Predicate
    {
        return self::type($subject, 'null');
    }

    public static function isArray(mixed $subject): Predicate
    {
        return self::type($subject, 'array');
    }

    /**
     * An array with the keys 0, 1, 2 and on, as an array of JSON is read; [] is one, an object of JSON is not.
     */
    public static function isList(mixed $subject): Predicate
    {
        return self::type($subject, 'list');
    }

    public static function isObject(mixed $subject): Predicate
    {
        return self::type($subject, 'object');
    }

    public static function isIterable(mixed $subject): Predicate
    {
        return self::type($subject, 'iterable');
    }

    public static function isCallable(mixed $subject): Predicate
    {
        return self::type($subject, 'callable');
    }

    /**
     * An int, a float or a numeric string.
     */
    public static function isNumeric(mixed $subject): Predicate
    {
        return self::type($subject, 'numeric');
    }

    /**
     * @param class-string|object $class
     */
    public static function instanceOf(mixed $subject, object|string $class): Predicate
    {
        return self::type($subject, \is_object($class) ? $class::class : $class);
    }

    /**
     * The subject must be an object of the class, or with $allowString, the name of the class or of its descendant.
     */
    public static function isA(mixed $subject, mixed $class, bool $allowString = false): Predicate
    {
        return self::builtin(new Predicate(
            'isA',
            ['value' => self::expression($subject), 'class' => self::expression($class)],
            static function (Operands $operands) use ($allowString): bool {
                $value = $operands->value('value');

                $class = $operands->string('class');

                return match (true) {
                    \is_object($value) => $value instanceof $class,
                    $allowString && \is_string($value) => is_a($value, $class, true),
                    default => false,
                };
            },
            'be a {class}',
            self::unlessLiteral('class', Guards::className(), $class),
            ['allowString' => $allowString],
        ));
    }

    /**
     * Like {@see self::isA()}, but the class itself does not match.
     */
    public static function isSubclassOf(mixed $subject, mixed $class, bool $allowString = false): Predicate
    {
        return self::builtin(new Predicate(
            'isSubclassOf',
            ['value' => self::expression($subject), 'class' => self::expression($class)],
            static function (Operands $operands) use ($allowString): bool {
                $value = $operands->value('value');

                $class = $operands->string('class');

                return match (true) {
                    \is_object($value) => is_subclass_of($value, $class),
                    $allowString && \is_string($value) => is_subclass_of($value, $class, true),
                    default => false,
                };
            },
            'be a subclass of {class}',
            self::unlessLiteral('class', Guards::className(), $class),
            ['allowString' => $allowString],
        ));
    }

    // Values

    public static function equal(mixed $subject, mixed $expected, bool $strict = true): Predicate
    {
        return self::builtin(new Predicate(
            'equal',
            ['value' => self::expression($subject), 'expected' => self::expression($expected)],
            static fn(Operands $operands): bool => $strict
                ? $operands->value('value') === $operands->value('expected')
                : self::looselyEquals($operands->value('value'), $operands->value('expected')),
            $strict ? 'be identical to {expected}' : 'be equal to {expected}',
            options: ['strict' => $strict],
        ));
    }

    public static function in(mixed $subject, mixed $choices, bool $strict = true): Predicate
    {
        return self::builtin(new Predicate(
            'in',
            ['value' => self::expression($subject), 'choices' => self::expression($choices)],
            static fn(Operands $operands): bool => self::includes($operands->array('choices'), $operands->value('value'), $strict),
            'be one of {choices}',
            self::unlessLiteral('choices', Guards::type('array'), $choices),
            ['strict' => $strict],
        ));
    }

    /**
     * Empty as PHP's empty() sees it: null, false, 0, 0.0, "", "0" or [].
     */
    public static function empty(mixed $subject): Predicate
    {
        return self::builtin(new Predicate(
            'empty',
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => \in_array($operands->value('value'), [null, false, 0, 0.0, '', '0', []], true),
            'be empty',
        ));
    }

    /**
     * Not empty: the negation of {@see self::empty()}, its violations those of empty() negated.
     */
    public static function notEmpty(mixed $subject): Rule
    {
        return self::not(self::empty($subject));
    }

    /**
     * @param Closure(mixed): bool $test
     * @param string               $expectation completes "<subject> must ...", e.g. "be a prime number"
     */
    public static function callback(mixed $subject, Closure $test, string $expectation = 'satisfy the callback'): Predicate
    {
        return self::builtin(new Predicate(
            'callback',
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => $test($operands->value('value')),
            $expectation,
        ), $test);
    }

    /**
     * What the data cannot tell: the value is known elsewhere, in a database or at another service. The function is
     * given the values and returns those it knows; not() asks for a value nobody has.
     *
     *     Assert::known(Assert::ref('userId'), static fn(array $ids): array => $users->existing($ids), 'be a user')
     *     Assert::not(Assert::known(Assert::ref('email'), $taken, 'be taken'))
     *
     * It is asked once about all the values of the data, those of each row of a list among them, and only when the
     * rest holds. With $with it is given arrays, ["value" => ..., "tenant" => ...], and returns some of them.
     *
     * @param Closure(non-empty-list<mixed>): iterable<mixed> $find
     * @param array<string, mixed>                            $with what else tells the value, by names of your own
     */
    public static function known(mixed $subject, Closure $find, string $expectation = 'be known', array $with = []): Known
    {
        return new Known(self::expression($subject), $find, $expectation, array_map(self::expression(...), $with));
    }

    // Comparison

    public static function lessThan(mixed $subject, mixed $limit): Predicate
    {
        return self::compare('lessThan', $subject, $limit, 'be less than {limit}', static fn(int $order): bool => $order < 0);
    }

    public static function lessThanOrEqual(mixed $subject, mixed $limit): Predicate
    {
        return self::compare('lessThanOrEqual', $subject, $limit, 'be less than or equal to {limit}', static fn(int $order): bool => $order <= 0);
    }

    public static function greaterThan(mixed $subject, mixed $limit): Predicate
    {
        return self::compare('greaterThan', $subject, $limit, 'be greater than {limit}', static fn(int $order): bool => $order > 0);
    }

    public static function greaterThanOrEqual(mixed $subject, mixed $limit): Predicate
    {
        return self::compare('greaterThanOrEqual', $subject, $limit, 'be greater than or equal to {limit}', static fn(int $order): bool => $order >= 0);
    }

    public static function between(mixed $subject, mixed $from, mixed $to, bool $fromInclusive = true, bool $toInclusive = true): Predicate
    {
        return self::builtin(new Predicate(
            'between',
            ['value' => self::expression($subject), 'from' => self::expression($from), 'to' => self::expression($to)],
            static function (Operands $operands) use ($fromInclusive, $toInclusive): bool {
                $lower = $operands->value('value') <=> $operands->value('from');
                $upper = $operands->value('value') <=> $operands->value('to');

                return ($fromInclusive ? $lower >= 0 : $lower > 0) && ($toInclusive ? $upper <= 0 : $upper < 0);
            },
            'be greater than ' . ($fromInclusive ? 'or equal to ' : '') . '{from}'
                . ' and less than ' . ($toInclusive ? 'or equal to ' : '') . '{to}',
            ['value' => Guards::comparableWith('from'), 'to' => Guards::comparableWith('from')]
                + self::unlessLiteral('from', Guards::comparable(), $from),
            ['fromInclusive' => $fromInclusive, 'toInclusive' => $toInclusive],
        ));
    }

    // Strings

    public static function regex(mixed $subject, mixed $pattern): Predicate
    {
        return self::builtin(new Predicate(
            'regex',
            ['value' => self::expression($subject), 'pattern' => self::expression($pattern)],
            static fn(Operands $operands): bool => preg_match($operands->string('pattern'), $operands->string('value')) === 1,
            'match {pattern}',
            ['value' => Guards::type('string')]
                + self::unlessLiteral('pattern', Guards::regularExpression(), $pattern),
        ));
    }

    public static function isRegex(mixed $subject): Predicate
    {
        return self::builtin(new Predicate(
            'isRegex',
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => Guards::regularExpressionError($operands->string('value')) === null,
            'be a valid regular expression',
            ['value' => Guards::type('string')],
        ));
    }

    // Formats

    /**
     * An email address as PHP's filter_var() accepts it; with $unicode, also with non-ASCII characters in the local part.
     */
    public static function email(mixed $subject, bool $unicode = false): Predicate
    {
        return self::format('email', $subject, static fn(string $value): bool => Checks::email($value, $unicode), 'be an email address', ['unicode' => $unicode]);
    }

    /**
     * A UUID in its canonical form, any version: 8-4-4-4-12 hexadecimal digits.
     */
    public static function uuid(mixed $subject): Predicate
    {
        return self::format('uuid', $subject, Checks::uuid(...), 'be a UUID');
    }

    /**
     * An absolute URL with one of the schemes.
     *
     * @param non-empty-list<string> $schemes
     */
    public static function url(mixed $subject, array $schemes = ['http', 'https']): Predicate
    {
        return self::format('url', $subject, static fn(string $value): bool => Checks::url($value, $schemes), 'be a URL ({schemes})', ['schemes' => $schemes], ['schemes' => implode(', ', $schemes)]);
    }

    /**
     * A date written exactly in the format of DateTimeImmutable::createFromFormat(): "2026-02-30" is not a Y-m-d date.
     */
    public static function dateFormat(mixed $subject, string $format): Predicate
    {
        return self::format('dateFormat', $subject, static fn(string $value): bool => Checks::dateFormat($value, $format), 'be a date in the format {format}', ['format' => $format], ['format' => $format]);
    }

    /**
     * An IP address: IPv4 in dotted decimal without leading zeros, or IPv6; $version 4 or 6 takes only that one.
     *
     * @param null|4|6 $version
     */
    public static function ip(mixed $subject, ?int $version = null): Predicate
    {
        $expectation = match ($version) {
            4 => 'be an IPv4 address',
            6 => 'be an IPv6 address',
            default => 'be an IP address',
        };

        return self::format('ip', $subject, static fn(string $value): bool => Checks::ip($value, $version), $expectation, ['version' => $version]);
    }

    /**
     * A range of addresses: "10.0.0.0/8", "2001:db8::/32". Bits after those of the network are let by: "10.0.0.1/8".
     *
     * @param null|4|6 $version of the addresses, null for either
     */
    public static function cidr(mixed $subject, ?int $version = null): Predicate
    {
        $expectation = match ($version) {
            4 => 'be a range of IPv4 addresses (CIDR)',
            6 => 'be a range of IPv6 addresses (CIDR)',
            default => 'be a range of IP addresses (CIDR)',
        };

        return self::format('cidr', $subject, static fn(string $value): bool => Checks::cidr($value, $version), $expectation, ['version' => $version]);
    }

    /**
     * A host name of RFC 1123: "example.com", "localhost". The contents of punycode labels ("xn--...") are not decoded.
     */
    public static function hostname(mixed $subject): Predicate
    {
        return self::format('hostname', $subject, Checks::hostname(...), 'be a host name');
    }

    /**
     * An absolute URI of RFC 3986, any scheme: "https://a.b/c", "urn:isbn:0451450523", "mailto:a@b.c".
     */
    public static function uri(mixed $subject): Predicate
    {
        return self::format('uri', $subject, Checks::uri(...), 'be a URI');
    }

    /**
     * A URI or a relative reference of RFC 3986: "../a?b#c", "#top", "".
     */
    public static function uriReference(mixed $subject): Predicate
    {
        return self::format('uriReference', $subject, Checks::uriReference(...), 'be a URI reference');
    }

    /**
     * A date of RFC 3339: "2026-12-07"; the day must exist.
     */
    public static function date(mixed $subject): Predicate
    {
        return self::format('date', $subject, Checks::date(...), 'be a date (YYYY-MM-DD)');
    }

    /**
     * A date and time of RFC 3339 with an offset: "2026-12-07T10:20:30Z", "2026-12-07T10:20:30.5+03:00".
     */
    public static function dateTime(mixed $subject): Predicate
    {
        return self::format('dateTime', $subject, Checks::dateTime(...), 'be a date and time (RFC 3339)');
    }

    /**
     * A time of RFC 3339 with an offset: "10:20:30Z", "10:20:30+03:00".
     */
    public static function time(mixed $subject): Predicate
    {
        return self::format('time', $subject, Checks::time(...), 'be a time (RFC 3339)');
    }

    /**
     * A duration of ISO 8601 as RFC 3339 writes it: "P1Y2M3DT4H5M6S", "PT15M", "P2W".
     */
    public static function duration(mixed $subject): Predicate
    {
        return self::format('duration', $subject, Checks::duration(...), 'be a duration (ISO 8601)');
    }

    /**
     * A JSON Pointer of RFC 6901: "", "/a/0", "/a~1b" for the key "a/b".
     */
    public static function jsonPointer(mixed $subject): Predicate
    {
        return self::format('jsonPointer', $subject, Checks::jsonPointer(...), 'be a JSON pointer');
    }

    /**
     * A JSON text: "{}", "[1, 2]", "\"a\"", "null".
     */
    public static function json(mixed $subject): Predicate
    {
        return self::format('json', $subject, Checks::json(...), 'be valid JSON');
    }

    /**
     * Base64 of RFC 4648 with its padding: "aGk=". The empty string encodes nothing and is base64.
     */
    public static function base64(mixed $subject): Predicate
    {
        return self::format('base64', $subject, Checks::base64(...), 'be base64');
    }

    /**
     * A ULID: 26 characters of Crockford's base32, "01ARZ3NDEKTSV4RRFFQ69G5FAV".
     */
    public static function ulid(mixed $subject): Predicate
    {
        return self::format('ulid', $subject, Checks::ulid(...), 'be a ULID');
    }

    /**
     * A MAC address: "01:23:45:67:89:ab", "01-23-45-67-89-AB" or "0123.4567.89ab".
     */
    public static function macAddress(mixed $subject): Predicate
    {
        return self::format('macAddress', $subject, Checks::macAddress(...), 'be a MAC address');
    }

    /**
     * A time zone of the IANA database that PHP knows: "Europe/Moscow", "UTC".
     */
    public static function timezone(mixed $subject): Predicate
    {
        return self::format('timezone', $subject, Checks::timezone(...), 'be a time zone');
    }

    // Strings

    /**
     * Letters only, at least one: ASCII, or with $unicode any letter with its marks.
     */
    public static function alpha(mixed $subject, bool $unicode = false): Predicate
    {
        return self::format('alpha', $subject, static fn(string $value): bool => Checks::alpha($value, $unicode), 'contain only letters', ['unicode' => $unicode]);
    }

    /**
     * Letters and digits only, at least one: ASCII, or with $unicode any letter, mark and digit.
     */
    public static function alphanumeric(mixed $subject, bool $unicode = false): Predicate
    {
        return self::format('alphanumeric', $subject, static fn(string $value): bool => Checks::alphanumeric($value, $unicode), 'contain only letters and digits', ['unicode' => $unicode]);
    }

    /**
     * The digits 0-9 only, at least one: no sign, point or spaces. A string of digits, not a number.
     */
    public static function digits(mixed $subject): Predicate
    {
        return self::format('digits', $subject, Checks::digits(...), 'contain only digits');
    }

    /**
     * No uppercase letters, in any alphabet; digits and signs are neither.
     */
    public static function lowercase(mixed $subject): Predicate
    {
        return self::format('lowercase', $subject, Checks::lowercase(...), 'be lowercase');
    }

    /**
     * No lowercase letters, in any alphabet; digits and signs are neither.
     */
    public static function uppercase(mixed $subject): Predicate
    {
        return self::format('uppercase', $subject, Checks::uppercase(...), 'be uppercase');
    }

    /**
     * Empty or white space only, in any alphabet. Assert::not(Assert::blank($x)) is "has text".
     */
    public static function blank(mixed $subject): Predicate
    {
        return self::format('blank', $subject, Checks::blank(...), 'be blank');
    }

    /**
     * Text whose bytes are right in the encoding, as mbstring names it: "UTF-8", "ASCII", "Windows-1251". JSON is in
     * UTF-8 always; a form or a file may be in anything.
     *
     * @throws InvalidArgumentException for an encoding mbstring does not know
     */
    public static function encoding(mixed $subject, string $encoding = 'UTF-8'): Predicate
    {
        try {
            $known = mb_check_encoding('', $encoding);
        } catch (ValueError) {
            $known = false;
        }

        if (!$known) {
            throw new InvalidArgumentException(\sprintf('Unknown encoding "%s".', $encoding));
        }

        return self::format('encoding', $subject, static fn(string $value): bool => Checks::encoding($value, $encoding), 'be text in {encoding}', ['encoding' => $encoding], ['encoding' => $encoding]);
    }

    /**
     * Lowercase ASCII letters and digits in words joined by single hyphens: "hello-world-2".
     */
    public static function slug(mixed $subject): Predicate
    {
        return self::format('slug', $subject, Checks::slug(...), 'be a slug');
    }

    /**
     * A color in hexadecimal as CSS writes it: "#fff", "#ffff", "#ffffff", "#ffffffff".
     */
    public static function hexColor(mixed $subject): Predicate
    {
        return self::format('hexColor', $subject, Checks::hexColor(...), 'be a hexadecimal color');
    }

    /**
     * A version of Semantic Versioning 2.0: "1.2.3", "1.0.0-rc.1+build.5"; no "v" in front.
     */
    public static function semver(mixed $subject): Predicate
    {
        return self::format('semver', $subject, Checks::semver(...), 'be a semantic version');
    }

    public static function startsWith(mixed $subject, mixed $prefix): Predicate
    {
        return self::affix('startsWith', $subject, 'prefix', $prefix, 'start with {prefix}', static fn(string $value, string $prefix): bool => str_starts_with($value, $prefix));
    }

    public static function endsWith(mixed $subject, mixed $suffix): Predicate
    {
        return self::affix('endsWith', $subject, 'suffix', $suffix, 'end with {suffix}', static fn(string $value, string $suffix): bool => str_ends_with($value, $suffix));
    }

    /**
     * A string within the string. For an item of an iterable, see {@see self::some()} and {@see self::in()}.
     */
    public static function contains(mixed $subject, mixed $needle): Predicate
    {
        return self::affix('contains', $subject, 'needle', $needle, 'contain {needle}', static fn(string $value, string $needle): bool => str_contains($value, $needle));
    }

    // Codes and check digits

    /**
     * A country of ISO 3166-1 in two capital letters: "RU", "DE".
     */
    public static function countryCode(mixed $subject): Predicate
    {
        return self::format('countryCode', $subject, Checks::countryCode(...), 'be a country code (ISO 3166-1 alpha-2)');
    }

    /**
     * A currency of ISO 4217 in three capital letters: "RUB", "EUR".
     */
    public static function currencyCode(mixed $subject): Predicate
    {
        return self::format('currencyCode', $subject, Checks::currencyCode(...), 'be a currency code (ISO 4217)');
    }

    /**
     * A language of ISO 639-1 in two lowercase letters: "ru", "en".
     */
    public static function languageCode(mixed $subject): Predicate
    {
        return self::format('languageCode', $subject, Checks::languageCode(...), 'be a language code (ISO 639-1)');
    }

    /**
     * An IBAN without spaces: a country of the IBAN registry, the account number in its format, check digits right.
     */
    public static function iban(mixed $subject): Predicate
    {
        return self::format('iban', $subject, Checks::iban(...), 'be an IBAN');
    }

    /**
     * A BIC (SWIFT code) of ISO 9362: "DEUTDEFF", "DEUTDEFF500". Whether the bank is there only the register tells.
     */
    public static function bic(mixed $subject): Predicate
    {
        return self::format('bic', $subject, Checks::bic(...), 'be a BIC');
    }

    /**
     * Digits whose last is the check digit of Luhn: numbers of cards, IMEI.
     */
    public static function luhn(mixed $subject): Predicate
    {
        return self::format('luhn', $subject, Checks::luhn(...), 'have a valid Luhn check digit');
    }

    /**
     * An ISBN-10 or ISBN-13 with its check digit, hyphens between digits allowed; $type 10 or 13 takes only that one.
     *
     * @param null|10|13 $type
     */
    public static function isbn(mixed $subject, ?int $type = null): Predicate
    {
        $expectation = match ($type) {
            10 => 'be an ISBN-10',
            13 => 'be an ISBN-13',
            default => 'be an ISBN',
        };

        return self::format('isbn', $subject, static fn(string $value): bool => Checks::isbn($value, $type), $expectation, ['type' => $type]);
    }

    // Numbers

    /**
     * Greater than 0: the same rule as Assert::greaterThan($x, 0), with its code and message.
     */
    public static function positive(mixed $subject): Predicate
    {
        return self::greaterThan($subject, 0);
    }

    /**
     * Less than 0: the same rule as Assert::lessThan($x, 0), with its code and message.
     */
    public static function negative(mixed $subject): Predicate
    {
        return self::lessThan($subject, 0);
    }

    /**
     * A whole number of divisors; the divisor is greater than 0. Floats count within their precision: 0.3 is a multiple of 0.1.
     */
    public static function multipleOf(mixed $subject, mixed $divisor): Predicate
    {
        return self::builtin(new Predicate(
            'multipleOf',
            ['value' => self::expression($subject), 'divisor' => self::expression($divisor)],
            static fn(Operands $operands): bool => Checks::multipleOf($operands->number('value'), $operands->number('divisor')),
            'be a multiple of {divisor}',
            ['value' => Guards::type('int|float')] + self::unlessLiteral('divisor', Guards::positiveNumber(), $divisor),
        ));
    }

    // Arrays

    /**
     * No two items identical (===): 1 and 1.0 differ, so do "1" and 1; NAN is identical to nothing.
     */
    public static function unique(mixed $subject): Predicate
    {
        return self::builtin(new Predicate(
            'unique',
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => Checks::unique($operands->array('value')),
            'contain no duplicates',
            ['value' => Guards::type('array')],
        ));
    }

    /**
     * A file whose content is of one of the media types: "image/png", or "image/*" for every image. The type is
     * told by the content (ext-fileinfo), not by the name or what the client said.
     *
     * @param non-empty-list<string> $types
     */
    public static function mimeType(mixed $subject, array $types): Predicate
    {
        return new Predicate(
            'mimeType',
            ['value' => self::expression($subject)],
            static function (Operands $operands) use ($types): bool {
                /** @var SplFileInfo|UploadedFileInterface $file the guard passed */
                $file = $operands->value('value');
                $type = Files::type($file);

                return $type !== null && Files::typeIn($type, $types);
            },
            'be a file of type {types}',
            ['value' => Guards::file()],
            ['types' => $types],
            static fn(): array => ['types' => implode(', ', $types)],
        );
    }

    /**
     * A file whose name ends with one of the extensions, without the dot: "jpg"; case does not matter. An uploaded
     * file is told by the name it was sent with.
     *
     * @param non-empty-list<string> $extensions
     */
    public static function extension(mixed $subject, array $extensions): Predicate
    {
        return new Predicate(
            'extension',
            ['value' => self::expression($subject)],
            static function (Operands $operands) use ($extensions): bool {
                /** @var SplFileInfo|UploadedFileInterface $file the guard passed */
                $file = $operands->value('value');

                return Files::extensionIn(Files::name($file), $extensions);
            },
            'be a file with the extension {extensions}',
            ['value' => Guards::file()],
            ['extensions' => $extensions],
            static fn(): array => ['extensions' => implode(', ', $extensions)],
        );
    }

    /**
     * A rule on a test of {@see Checks}: the one named $code, given the options in order.
     *
     * @param Closure(string): bool $test
     * @param array<string, mixed>  $options
     * @param array<string, string> $details placeholders of the expectation other than the operands
     */
    private static function format(string $code, mixed $subject, Closure $test, string $expectation, array $options = [], array $details = []): Predicate
    {
        return self::builtin(new Predicate(
            $code,
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => $test($operands->string('value')),
            $expectation,
            ['value' => Guards::type('string')],
            $options,
            $details === [] ? null : static fn(): array => $details,
        ));
    }

    /**
     * A test of a string against another string: both strings, the other may come from the data.
     *
     * @param Closure(string, string): bool $test
     */
    private static function affix(string $code, mixed $subject, string $name, mixed $other, string $expectation, Closure $test): Predicate
    {
        return self::builtin(new Predicate(
            $code,
            ['value' => self::expression($subject), $name => self::expression($other)],
            static fn(Operands $operands): bool => $test($operands->string('value'), $operands->string($name)),
            $expectation,
            ['value' => Guards::type('string')] + self::unlessLiteral($name, Guards::type('string'), $other),
        ));
    }

    /**
     * The guard of one operand, unless the argument is a literal that passes it: it would pass on every check.
     * Only for guards that look at their own operand alone.
     *
     * @param Closure(mixed): ?Message $guard
     *
     * @return array<string, Closure(mixed): ?Message>
     */
    private static function unlessLiteral(string $name, Closure $guard, mixed $argument): array
    {
        return !$argument instanceof Expression && $guard($argument) === null ? [] : [$name => $guard];
    }

    private static function expression(mixed $value): Expression
    {
        return $value instanceof Expression ? $value : new Literal($value);
    }

    /**
     * @param Closure(int): bool $accepts gets the result of <=>
     */
    private static function compare(string $code, mixed $subject, mixed $limit, string $expectation, Closure $accepts): Predicate
    {
        return self::builtin(new Predicate(
            $code,
            ['value' => self::expression($subject), 'limit' => self::expression($limit)],
            static fn(Operands $operands): bool => $accepts($operands->value('value') <=> $operands->value('limit')),
            $expectation,
            ['value' => Guards::comparableWith('limit')] + self::unlessLiteral('limit', Guards::comparable(), $limit),
        ));
    }

    /**
     * @param array<mixed> $haystack
     */
    private static function includes(array $haystack, mixed $needle, bool $strict): bool
    {
        if ($strict) {
            return \in_array($needle, $haystack, true);
        }

        foreach ($haystack as $item) {
            if (self::looselyEquals($item, $needle)) {
                return true;
            }
        }

        return false;
    }

    private static function looselyEquals(mixed $a, mixed $b): bool
    {
        return $a == $b; // @phpstan-ignore equal.notAllowed (loose comparison is what the caller asked for)
    }

    /**
     * @param null|Closure(mixed): mixed $callback the function of a callback
     */
    private static function builtin(Predicate $predicate, ?Closure $callback = null): Predicate
    {
        return Builtins::mark($predicate, $callback);
    }
}

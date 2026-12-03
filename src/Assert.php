<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use EugeneErg\Assert\Expressions\Count;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\Length;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\Not;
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
     * Number of elements in an array or a Countable.
     */
    public static function count(mixed $of): Count
    {
        return new Count(self::expression($of));
    }

    // Chains

    /**
     * A chain of rules about a key of the value being checked:
     * Assert::key('email')->isString()->matchesRegularExpression('/@/').
     */
    public static function key(int|string $key, int|string ...$path): Chain
    {
        return Chain::of(new Ref(0, $key, ...$path));
    }

    /**
     * A chain of rules about any subject: Assert::that(Assert::value())->isInteger()->greaterThan(0).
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
     * The referenced key must be present (its value may be null).
     */
    public static function exists(Ref $subject): Predicate
    {
        return new Predicate(
            'exists',
            ['value' => $subject],
            static fn(Operands $operands): bool => $operands->get('value')->defined,
            'exist',
        );
    }

    /**
     * @param string $type a type as {@see get_debug_type()} names it, a class, an interface, or a union: "int|string"
     */
    public static function type(mixed $subject, string $type): Predicate
    {
        Types::assertKnown($type);

        return new Predicate(
            'type',
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => Types::matches($operands->value('value'), $type),
            static fn(Operands $operands): string => 'be of type ' . $type . ', '
                . get_debug_type($operands->value('value')) . ' given',
            options: ['type' => $type],
        );
    }

    public static function isString(mixed $subject): Predicate
    {
        return self::type($subject, 'string');
    }

    public static function isInteger(mixed $subject): Predicate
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
        return new Predicate(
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
        );
    }

    /**
     * Like {@see self::isA()}, but the class itself does not match.
     */
    public static function isSubclassOf(mixed $subject, mixed $class, bool $allowString = false): Predicate
    {
        return new Predicate(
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
        );
    }

    // Values

    public static function equal(mixed $subject, mixed $expected, bool $strict = true): Predicate
    {
        return new Predicate(
            'equal',
            ['value' => self::expression($subject), 'expected' => self::expression($expected)],
            static fn(Operands $operands): bool => $strict
                ? $operands->value('value') === $operands->value('expected')
                : self::looselyEquals($operands->value('value'), $operands->value('expected')),
            $strict ? 'be identical to {expected}' : 'be equal to {expected}',
            options: ['strict' => $strict],
        );
    }

    public static function in(mixed $subject, mixed $choices, bool $strict = true): Predicate
    {
        return new Predicate(
            'in',
            ['value' => self::expression($subject), 'choices' => self::expression($choices)],
            static fn(Operands $operands): bool => self::contains($operands->array('choices'), $operands->value('value'), $strict),
            'be one of {choices}',
            self::unlessLiteral('choices', Guards::type('array'), $choices),
            ['strict' => $strict],
        );
    }

    /**
     * Empty as PHP's empty() sees it: null, false, 0, 0.0, "", "0" or [].
     */
    public static function empty(mixed $subject): Predicate
    {
        return new Predicate(
            'empty',
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => \in_array($operands->value('value'), [null, false, 0, 0.0, '', '0', []], true),
            'be empty',
        );
    }

    /**
     * @param Closure(mixed): bool $test
     * @param string               $expectation completes "<subject> must ...", e.g. "be a prime number"
     */
    public static function callback(mixed $subject, Closure $test, string $expectation = 'satisfy the callback'): Predicate
    {
        return new Predicate(
            'callback',
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => $test($operands->value('value')),
            $expectation,
        );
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
        return new Predicate(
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
        );
    }

    // Strings

    public static function matchesRegularExpression(mixed $subject, mixed $pattern): Predicate
    {
        return new Predicate(
            'matchesRegularExpression',
            ['value' => self::expression($subject), 'pattern' => self::expression($pattern)],
            static fn(Operands $operands): bool => preg_match($operands->string('pattern'), $operands->string('value')) === 1,
            'match {pattern}',
            ['value' => Guards::type('string')]
                + self::unlessLiteral('pattern', Guards::regularExpression(), $pattern),
        );
    }

    public static function isRegularExpression(mixed $subject): Predicate
    {
        return new Predicate(
            'isRegularExpression',
            ['value' => self::expression($subject)],
            static fn(Operands $operands): bool => Guards::regularExpressionError($operands->string('value')) === null,
            'be a valid regular expression',
            ['value' => Guards::type('string')],
        );
    }

    /**
     * The guard of one operand, unless the argument is a literal that passes it: it would pass on every check.
     * Only for guards that look at their own operand alone.
     *
     * @param Closure(mixed): ?string $guard
     *
     * @return array<string, Closure(mixed): ?string>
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
        return new Predicate(
            $code,
            ['value' => self::expression($subject), 'limit' => self::expression($limit)],
            static fn(Operands $operands): bool => $accepts($operands->value('value') <=> $operands->value('limit')),
            $expectation,
            ['value' => Guards::comparableWith('limit')] + self::unlessLiteral('limit', Guards::comparable(), $limit),
        );
    }

    /**
     * @param array<mixed> $haystack
     */
    private static function contains(array $haystack, mixed $needle, bool $strict): bool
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
}

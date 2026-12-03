<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use DateTimeInterface;
use EugeneErg\Assert\Expressions\Operands;

/**
 * Preconditions on operands. A guard returns null when the value is acceptable,
 * otherwise what the value must be ("be of type string, int given").
 * A failed guard is a violation whether or not the rule is negated.
 *
 * @internal
 */
final class Guards
{
    /**
     * @return Closure(mixed): ?string
     */
    public static function type(string $type): Closure
    {
        return static fn(mixed $value): ?string => Types::matches($value, $type)
            ? null
            : 'be of type ' . $type . ', ' . get_debug_type($value) . ' given';
    }

    /**
     * A number, a string or a date.
     *
     * @return Closure(mixed): ?string
     */
    public static function comparable(): Closure
    {
        return static fn(mixed $value): ?string => self::kind($value) === null
            ? 'be of type int|float|string|' . DateTimeInterface::class . ', ' . get_debug_type($value) . ' given'
            : null;
    }

    /**
     * A number, a string or a date of the same kind as the other operand,
     * so that "10" is never silently compared with 9.
     *
     * @return Closure(mixed, Operands): ?string
     */
    public static function comparableWith(string $other): Closure
    {
        return static function (mixed $value, Operands $operands) use ($other): ?string {
            $kind = self::kind($value);

            if ($kind === null) {
                return self::comparable()($value);
            }

            $operand = $operands->get($other);
            $otherKind = self::kind($operand->value);

            return $otherKind === null || $otherKind === $kind
                ? null
                : 'be of type ' . $otherKind . ' to compare with ' . $operand->label() . ', ' . get_debug_type($value) . ' given';
        };
    }

    /**
     * @return Closure(mixed): ?string
     */
    public static function className(): Closure
    {
        return static fn(mixed $value): ?string => match (true) {
            !\is_string($value) => 'be of type class-string, ' . get_debug_type($value) . ' given',
            !Types::isClass($value) => 'be an existing class, interface or enum',
            default => null,
        };
    }

    /**
     * @return Closure(mixed): ?string
     */
    public static function regularExpression(): Closure
    {
        return static function (mixed $value): ?string {
            if (!\is_string($value)) {
                return 'be of type string, ' . get_debug_type($value) . ' given';
            }

            $error = self::regularExpressionError($value);

            return $error === null ? null : 'be a valid regular expression (' . $error . ')';
        };
    }

    /**
     * @return null|string the compilation error, or null for a valid pattern
     */
    public static function regularExpressionError(string $pattern): ?string
    {
        $error = null;
        set_error_handler(static function (int $level, string $message) use (&$error): bool {
            $error = preg_replace('/^preg_match\(\): /', '', $message);

            return true;
        });

        $result = preg_match($pattern, '');
        restore_error_handler();

        return $result === false ? ($error ?? preg_last_error_msg()) : null;
    }

    private static function kind(mixed $value): ?string
    {
        return match (true) {
            \is_int($value), \is_float($value) => 'int|float',
            \is_string($value) => 'string',
            $value instanceof DateTimeInterface => DateTimeInterface::class,
            default => null,
        };
    }
}

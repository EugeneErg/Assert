<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use DateTimeInterface;
use EugeneErg\Assert\Expressions\Operands;

/**
 * Preconditions on operands. A guard returns null when the value is acceptable,
 * otherwise what the value must be ("be of type {expected}, {given} given").
 * A failed guard is a violation whether or not the rule is negated.
 *
 * @internal
 */
final class Guards
{
    /**
     * @return Closure(mixed): ?Message
     */
    public static function type(string $type): Closure
    {
        $matches = Types::checker($type);

        return static fn(mixed $value): ?Message => $matches($value) ? null : self::mismatch($type, $value);
    }

    /**
     * A number, a string or a date.
     *
     * @return Closure(mixed): ?Message
     */
    public static function comparable(): Closure
    {
        return static fn(mixed $value): ?Message => self::kind($value) === null
            ? self::mismatch('int|float|string|' . DateTimeInterface::class, $value)
            : null;
    }

    /**
     * A number, a string or a date of the same kind as the other operand,
     * so that "10" is never silently compared with 9.
     *
     * @return Closure(mixed, Operands): ?Message
     */
    public static function comparableWith(string $other): Closure
    {
        return static function (mixed $value, Operands $operands) use ($other): ?Message {
            $kind = self::kind($value);

            if ($kind === null) {
                return self::comparable()($value);
            }

            $operand = $operands->get($other);
            $otherKind = self::kind($operand->value);

            return $otherKind === null || $otherKind === $kind
                ? null
                : new Message('be of type {expected} to compare with {other}, {given} given', [
                    'expected' => $otherKind,
                    'other' => $operand->label(),
                    'given' => get_debug_type($value),
                ]);
        };
    }

    /**
     * @return Closure(mixed): ?Message
     */
    public static function className(): Closure
    {
        return static fn(mixed $value): ?Message => match (true) {
            !\is_string($value) => self::mismatch('class-string', $value),
            !Types::isClass($value) => new Message('be an existing class, interface or enum'),
            default => null,
        };
    }

    /**
     * @return Closure(mixed): ?Message
     */
    public static function regularExpression(): Closure
    {
        return static function (mixed $value): ?Message {
            if (!\is_string($value)) {
                return self::mismatch('string', $value);
            }

            $error = self::regularExpressionError($value);

            return $error === null ? null : new Message('be a valid regular expression ({error})', ['error' => $error]);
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

    /**
     * "be of type {expected}, {given} given".
     */
    /**
     * A number greater than zero.
     *
     * @return Closure(mixed): ?Message
     */
    public static function positiveNumber(): Closure
    {
        return static fn(mixed $value): ?Message => match (true) {
            !\is_int($value) && !\is_float($value) => self::mismatch('int|float', $value),
            $value > 0 => null,
            default => new Message('be greater than 0'),
        };
    }

    /**
     * A file: an SplFileInfo or an uploaded file of PSR-7.
     *
     * @return Closure(mixed): ?Message
     */
    public static function file(): Closure
    {
        return static fn(mixed $value): ?Message => Files::is($value) ? null : new Message('be a file, {given} given', ['given' => get_debug_type($value)]);
    }

    public static function mismatch(string $expected, mixed $value): Message
    {
        return new Message('be of type {expected}, {given} given', ['expected' => $expected, 'given' => get_debug_type($value)]);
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

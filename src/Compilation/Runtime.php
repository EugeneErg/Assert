<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Compilation;

use ArrayAccess;
use DateTimeInterface;
use EugeneErg\Assert\Context;

/**
 * Helpers the compiled code calls where inline code would be long: they read data as {@see Context} does.
 *
 * @internal
 */
final class Runtime
{
    /**
     * The value under a key of an object or an ArrayAccess; arrays are read inline.
     */
    public static function read(mixed $container, int|string $key): mixed
    {
        if ($container instanceof ArrayAccess) {
            return $container->offsetExists($key) ? $container->offsetGet($key) : null;
        }

        return \is_object($container) ? (get_object_vars($container)[$key] ?? null) : null;
    }

    /**
     * Whether a key exists in an array, an ArrayAccess or among the public properties of an object.
     */
    public static function has(mixed $container, int|string $key): bool
    {
        return match (true) {
            \is_array($container) => \array_key_exists($key, $container),
            $container instanceof ArrayAccess => $container->offsetExists($key),
            \is_object($container) => \array_key_exists($key, get_object_vars($container)),
            default => false,
        };
    }

    /**
     * The value along a path of keys; null where a key is missing.
     *
     * @param non-empty-list<int|string> $path
     */
    public static function path(mixed $value, array $path): mixed
    {
        foreach ($path as $key) {
            $value = \is_array($value) ? ($value[$key] ?? null) : self::read($value, $key);
        }

        return $value;
    }

    /**
     * Whether every key of a path exists, each in the value under the one before.
     *
     * @param non-empty-list<int|string> $path
     */
    public static function defined(mixed $value, array $path): bool
    {
        foreach ($path as $key) {
            if (!self::has($value, $key)) {
                return false;
            }

            $value = \is_array($value) ? $value[$key] ?? null : self::read($value, $key);
        }

        return true;
    }

    /**
     * Whether values can be compared: all numbers, all strings or all dates, as the guards of comparisons demand.
     */
    public static function comparable(mixed $value, mixed ...$others): bool
    {
        $kind = self::kind($value);

        if ($kind === null) {
            return false;
        }

        foreach ($others as $other) {
            if (self::kind($other) !== $kind) {
                return false;
            }
        }

        return true;
    }

    private static function kind(mixed $value): ?string
    {
        return match (true) {
            \is_int($value), \is_float($value) => 'number',
            \is_string($value) => 'string',
            $value instanceof DateTimeInterface => 'date',
            default => null,
        };
    }
}

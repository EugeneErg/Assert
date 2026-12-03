<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use InvalidArgumentException;

/**
 * Type names as PHP writes them ({@see get_debug_type()}): int, float, string, bool, array, null,
 * object, iterable, callable, numeric, scalar, mixed, a class, an interface or an enum,
 * and unions of them: "int|string".
 *
 * @internal
 */
final class Types
{
    private const array BUILTIN = [
        'int', 'float', 'string', 'bool', 'array', 'null', 'object',
        'iterable', 'callable', 'numeric', 'scalar', 'mixed',
    ];

    /**
     * @throws InvalidArgumentException for an unknown type name
     */
    public static function assertKnown(string $type): void
    {
        foreach (explode('|', $type) as $name) {
            if (!\in_array($name, self::BUILTIN, true) && !self::isClass($name)) {
                throw new InvalidArgumentException(\sprintf('Unknown type "%s".', $name));
            }
        }
    }

    public static function matches(mixed $value, string $type): bool
    {
        foreach (explode('|', $type) as $name) {
            if (self::matchesOne($value, $name)) {
                return true;
            }
        }

        return false;
    }

    public static function isClass(string $name): bool
    {
        return class_exists($name) || interface_exists($name) || enum_exists($name);
    }

    private static function matchesOne(mixed $value, string $name): bool
    {
        return match ($name) {
            'int' => \is_int($value),
            'float' => \is_float($value),
            'string' => \is_string($value),
            'bool' => \is_bool($value),
            'array' => \is_array($value),
            'null' => $value === null,
            'object' => \is_object($value),
            'iterable' => is_iterable($value),
            'callable' => \is_callable($value),
            'numeric' => is_numeric($value),
            'scalar' => \is_scalar($value),
            'mixed' => true,
            default => $value instanceof $name,
        };
    }
}

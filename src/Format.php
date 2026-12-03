<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use DateTimeInterface;
use UnitEnum;

/**
 * Renders values for messages.
 *
 * @internal
 */
final class Format
{
    private const int MAX_ITEMS = 5;
    private const int MAX_DEPTH = 2;

    public static function value(mixed $value, int $depth = 0): string
    {
        return match (true) {
            \is_bool($value) => $value ? 'true' : 'false',
            \is_int($value) => (string) $value,
            \is_float($value) => var_export($value, true),
            \is_string($value) => '"' . addcslashes($value, "\"\0..\37") . '"',
            \is_array($value) => self::array($value, $depth),
            $value instanceof UnitEnum => $value::class . '::' . $value->name,
            $value instanceof DateTimeInterface => $value->format(DateTimeInterface::ATOM),
            default => get_debug_type($value),
        };
    }

    /**
     * @param array<mixed> $value
     */
    private static function array(array $value, int $depth): string
    {
        if ($depth >= self::MAX_DEPTH) {
            return 'array(' . \count($value) . ')';
        }

        $list = array_is_list($value);
        $items = [];

        foreach (\array_slice($value, 0, self::MAX_ITEMS, true) as $key => $item) {
            $items[] = ($list ? '' : self::value($key) . ': ') . self::value($item, $depth + 1);
        }

        if (\count($value) > self::MAX_ITEMS) {
            $items[] = '...';
        }

        return ($list ? '[' : '{') . implode(', ', $items) . ($list ? ']' : '}');
    }
}

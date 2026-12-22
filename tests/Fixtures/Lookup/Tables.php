<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Lookup;

/**
 * A database: what its tables hold, and what it was asked.
 */
final class Tables
{
    /** @var array<string, list<int|string>> */
    public static array $rows = [];

    /** @var list<array{string, list<mixed>}> */
    public static array $asked = [];

    /**
     * @param array<string, list<int|string>> $rows
     */
    public static function fill(array $rows): void
    {
        self::$rows = $rows;
        self::$asked = [];
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return list<int|string>
     */
    public static function find(string $table, array $values): array
    {
        self::$asked[] = [$table, array_values($values)];

        return array_values(array_intersect(self::$rows[$table] ?? [], array_filter($values, is_scalar(...))));
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Lookup;

use EugeneErg\Assert\Lookup\Rows;
use Override;

/**
 * A table of a database that does not tell "Ann" from "ann".
 */
final class People implements Rows
{
    /** @var list<array<string, non-empty-list<null|string>>> */
    public array $queries = [];

    /** @var list<array{array<string, null|string>, null|string}> */
    public array $single = [];

    /**
     * @param list<array<string, null|string>> $rows
     */
    public function __construct(private readonly array $rows) {}

    #[Override]
    public function among(array $values, bool $keys): iterable
    {
        $this->queries[] = $values;

        foreach ($this->rows as $row) {
            foreach ($values as $column => $wanted) {
                if (!\in_array(self::folded($row[$column] ?? null), array_map(self::folded(...), $wanted), true)) {
                    continue 2;
                }
            }

            $found = array_map(static fn(string $column): bool|string|null => $column === 'active' ? ($row[$column] ?? null) === '1' : $row[$column] ?? null, array_keys($values));

            // a database gives a flag as true, and an identifier as an object
            yield $keys ? [...$found, new Identifier($row['id'] ?? '')] : $found;
        }
    }

    #[Override]
    public function has(array $row, ?string $except): bool
    {
        $this->single[] = [$row, $except];

        foreach ($this->rows as $other) {
            if (($other['id'] ?? null) !== $except && array_map(self::folded(...), array_intersect_key($other, $row)) === array_map(self::folded(...), $row)) {
                return true;
            }
        }

        return false;
    }

    private static function folded(?string $value): ?string
    {
        return $value === null ? null : strtolower($value);
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Lookup;

/**
 * The rows of a table, as a {@see Search} asks about them; the adapters of the databases implement it.
 * They are given every value as a string, or null: a number compared with a column of strings would equal "abc" to MySQL.
 */
interface Rows
{
    /**
     * The rows whose every column holds one of the values given for it: those searched for, and maybe others.
     *
     * @param array<string, non-empty-list<null|string>> $values by column, each once
     * @param bool                                       $keys   whether the key of the row goes after its columns
     *
     * @return iterable<list<mixed>> the columns of each row in the order given, as the database gives them
     */
    public function among(array $values, bool $keys): iterable;

    /**
     * Whether there is a row with these values, as the database compares them.
     *
     * @param non-empty-array<string, null|string> $row    by column
     * @param null|string                          $except the key of a row that does not count
     */
    public function has(array $row, ?string $except): bool;
}

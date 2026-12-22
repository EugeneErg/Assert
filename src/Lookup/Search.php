<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Lookup;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Field;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rules\Known;
use Stringable;

/**
 * A question to a table: which of the values have a row. What an attribute of a database is made of.
 *
 *     $search = new Search($rows, 'email', except: new Field('id'));
 *     Assert::not($search->rule($subject, 'be taken'));
 */
final readonly class Search
{
    /** how many values go in one query: databases limit them */
    private const int VALUES = 500;

    /** the names of the operands of the rule: never that of a column alone, which may be "value" */
    private const string WITH = 'with ';

    private const string EXCEPT = 'except';

    /**
     * @param array<string, null|bool|Field|int|string> $with   other columns of the row, with what they hold
     * @param null|Field                                $except the property with the key of a row that does not count
     */
    public function __construct(
        private Rows $rows,
        private string $column,
        private array $with = [],
        private ?Field $except = null,
    ) {}

    public function rule(Expression $subject, string $expectation): Known
    {
        $operands = [];

        foreach ($this->with as $column => $value) {
            $operands[self::WITH . $column] = $value instanceof Field ? $value->ref() : $value;
        }

        if ($this->except !== null) {
            $operands[self::EXCEPT] = $this->except->ref();
        }

        return Assert::known($subject, $this->find(...), $expectation, $operands);
    }

    /**
     * @param non-empty-list<mixed> $items the values; arrays of "value" and the operands when there are any
     *
     * @return list<mixed> those that have a row
     */
    private function find(array $items): array
    {
        $found = [];

        foreach (array_chunk($items, self::VALUES) as $chunk) {
            array_push($found, ...$this->among($chunk));
        }

        return $found;
    }

    /**
     * One query tells the rows written as the items are. A row found that is written as none of them equals one to the
     * database, which may not tell "Ann" from "ann": then it is asked about each item left.
     *
     * @param non-empty-list<mixed> $items
     *
     * @return list<mixed>
     */
    private function among(array $items): array
    {
        $keys = $this->keys($items);
        $found = [];
        $left = [];
        $asked = [];

        foreach ($items as $item) {
            $row = serialize(array_values($this->row($item)));
            $except = $this->except($item);

            if (array_filter($keys[$row] ?? [], static fn(?string $key): bool => $key !== $except) !== []) {
                $found[] = $item;
            } else {
                $left[] = $item;
            }

            $asked[] = $row;
        }

        if (array_diff_key($keys, array_flip($asked)) === []) {
            return $found;
        }

        foreach ($left as $item) {
            if ($this->rows->has($this->row($item), $this->except($item))) {
                $found[] = $item;
            }
        }

        return $found;
    }

    /**
     * The keys of the rows that may be those of the items, by how each row is written.
     *
     * @param non-empty-list<mixed> $items
     *
     * @return array<string, non-empty-list<null|string>>
     */
    private function keys(array $items): array
    {
        $values = [];

        foreach ($items as $item) {
            foreach ($this->row($item) as $column => $value) {
                // null and an empty string are two
                $values[$column][serialize($value)] = $value;
            }
        }

        $keys = [];

        foreach ($this->rows->among(array_map(array_values(...), $values), $this->except !== null) as $row) {
            $row = array_map(self::text(...), $row);
            // when no row is left out, any key will do: not null, which leaves out none
            $key = $this->except === null ? '' : array_pop($row);
            $keys[serialize($row)][] = $key;
        }

        return $keys;
    }

    /**
     * What the columns of a row of the item hold.
     *
     * @return non-empty-array<string, null|string>
     */
    private function row(mixed $item): array
    {
        $row = [$this->column => self::text(\is_array($item) ? $item['value'] ?? null : $item)];

        foreach (array_keys($this->with) as $column) {
            $row[$column] = self::text(\is_array($item) ? $item[self::WITH . $column] ?? null : null);
        }

        return $row;
    }

    private function except(mixed $item): ?string
    {
        return self::text(\is_array($item) ? $item[self::EXCEPT] ?? null : null);
    }

    private static function text(mixed $value): ?string
    {
        return match (true) {
            \is_bool($value) => (string) (int) $value,
            \is_scalar($value), $value instanceof Stringable => (string) $value,
            default => null,
        };
    }
}

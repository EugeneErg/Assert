<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Lookup;

use Closure;
use LogicException;
use Stringable;

/**
 * The values a function of Assert::known() is asked about, each once.
 *
 * @internal
 */
final class Items
{
    /** @var array<string, mixed> */
    private array $items = [];

    /**
     * @param list<string> $names of what goes with a value; without them an item is the value itself
     */
    public function __construct(private readonly array $names) {}

    /**
     * @param array<string, mixed> $parameters of a violation: "value" and the names
     */
    public function add(array $parameters): void
    {
        $item = ['value' => $parameters['value'] ?? null];

        foreach ($this->names as $name) {
            $item[$name] = $parameters[$name] ?? null;
        }

        $this->items[$this->key($item)] = $this->names === [] ? $item['value'] : $item;
    }

    /**
     * Asks the function, and tells for the parameters of a violation whether their value is known.
     *
     * @param Closure(non-empty-list<mixed>): iterable<mixed> $find
     *
     * @return Closure(array<string, mixed>): bool
     */
    public function known(Closure $find): Closure
    {
        $items = array_values($this->items);
        $known = [];

        foreach ($items === [] ? [] : $find($items) as $item) {
            $known[] = $this->key($this->names === [] ? ['value' => $item] : $item);
        }

        $known = array_flip($known);

        return fn(array $parameters): bool => isset($known[$this->key($parameters)]);
    }

    /**
     * @throws LogicException for what none of the items given could be
     */
    private function key(mixed $item): string
    {
        $key = [];

        foreach (['value', ...$this->names] as $name) {
            if (!\is_array($item) || !\array_key_exists($name, $item)) {
                throw new LogicException(\sprintf(
                    'The function of known() is given arrays of "%s", and returns some of them, not %s.',
                    implode('", "', ['value', ...$this->names]),
                    \is_array($item) ? 'an array of "' . implode('", "', array_keys($item)) . '"' : get_debug_type($item),
                ));
            }

            $key[] = self::text($item[$name]);
        }

        return serialize($key);
    }

    /**
     * A database may give 5 back as "5", and an identifier as an object: they are one value.
     *
     * @throws LogicException
     */
    private static function text(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            \is_bool($value) => (string) (int) $value,
            \is_scalar($value), $value instanceof Stringable => (string) $value,
            default => throw new LogicException(\sprintf('The function of known() returns some of the values it is given, not %s.', get_debug_type($value))),
        };
    }
}

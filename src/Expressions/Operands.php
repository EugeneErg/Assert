<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use LogicException;

/**
 * The evaluated operands of a rule, by name. The first one is the subject.
 */
final readonly class Operands
{
    /**
     * @param non-empty-array<string, Operand> $items
     */
    public function __construct(public array $items) {}

    public function subject(): Operand
    {
        return array_values($this->items)[0];
    }

    public function get(string $name): Operand
    {
        return $this->items[$name] ?? self::unknown($name);
    }

    public function value(string $name): mixed
    {
        return ($this->items[$name] ?? self::unknown($name))->value;
    }

    /**
     * Reads an operand that a guard has already checked to be a string.
     */
    public function string(string $name): string
    {
        $value = ($this->items[$name] ?? self::unknown($name))->value;

        return \is_string($value) ? $value : throw new LogicException(\sprintf('Operand "%s" is not a string.', $name));
    }

    /**
     * Reads an operand that a guard has already checked to be an integer or a float.
     */
    public function number(string $name): int|float
    {
        $value = ($this->items[$name] ?? self::unknown($name))->value;

        return \is_int($value) || \is_float($value) ? $value : throw new LogicException(\sprintf('Operand "%s" is not a number.', $name));
    }

    /**
     * Reads an operand that a guard has already checked to be an array.
     *
     * @return array<mixed>
     */
    public function array(string $name): array
    {
        $value = ($this->items[$name] ?? self::unknown($name))->value;

        return \is_array($value) ? $value : throw new LogicException(\sprintf('Operand "%s" is not an array.', $name));
    }

    private static function unknown(string $name): never
    {
        throw new LogicException(\sprintf('Unknown operand "%s".', $name));
    }
}

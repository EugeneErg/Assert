<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use ArrayAccess;
use EugeneErg\Assert\Expressions\Ref;
use LogicException;

/**
 * A node of the validated data: its value, where it lies and its parent node.
 */
final readonly class Context
{
    /**
     * @param list<int|string> $path
     */
    private function __construct(
        public mixed $value,
        public array $path = [],
        public ?self $parent = null,
        public bool $defined = true,
    ) {}

    public static function root(mixed $value): self
    {
        return new self($value);
    }

    /**
     * Steps into a key of an array, an {@see ArrayAccess} or a public property of an object.
     * A missing key gives an undefined node with a null value.
     */
    public function child(int|string $key): self
    {
        if (\is_array($this->value)) {
            $defined = \array_key_exists($key, $this->value);

            return new self($defined ? $this->value[$key] : null, [...$this->path, $key], $this, $defined && $this->defined);
        }

        [$defined, $value] = self::read($this->value, $key);

        return new self($value, [...$this->path, $key], $this, $defined && $this->defined);
    }

    /**
     * A node for an element already read while iterating this one.
     */
    public function element(int|string $key, mixed $value): self
    {
        return new self($value, [...$this->path, $key], $this);
    }

    public function resolve(Ref $ref): self
    {
        $node = $this;

        for ($level = 0; $level < $ref->level; ++$level) {
            $node = $node->parent ?? throw new LogicException(\sprintf(
                'Reference goes %d level(s) up from "%s", above the root of the data.',
                $ref->level,
                $this->label(),
            ));
        }

        foreach ($ref->path as $key) {
            $node = $node->child($key);
        }

        return $node;
    }

    /**
     * The path as written in messages: "items[1].qty"; "value" for the root.
     */
    public function label(): string
    {
        $label = '';

        foreach ($this->path as $key) {
            $label .= \is_int($key) ? '[' . $key . ']' : ($label === '' ? '' : '.') . $key;
        }

        return $label === '' ? 'value' : $label;
    }

    /**
     * @return array{bool, mixed}
     */
    private static function read(mixed $container, int|string $key): array
    {
        if ($container instanceof ArrayAccess) {
            return $container->offsetExists($key) ? [true, $container->offsetGet($key)] : [false, null];
        }

        if (\is_object($container)) {
            $properties = get_object_vars($container);

            return \array_key_exists($key, $properties) ? [true, $properties[$key]] : [false, null];
        }

        return [false, null];
    }
}

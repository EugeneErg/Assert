<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use ArrayAccess;
use EugeneErg\Assert\Expressions\Ref;
use LogicException;
use Traversable;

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
        /** @internal one for all the nodes of the data */
        public Findings $findings,
        public array $path = [],
        public ?self $parent = null,
        public bool $defined = true,
    ) {}

    public static function root(mixed $value): self
    {
        return new self($value, new Findings());
    }

    /**
     * A value of greater data, with what has been found in them.
     *
     * @internal
     *
     * @param list<int|string> $path
     */
    public static function at(mixed $value, array $path, Findings $findings): self
    {
        return new self($value, $findings, $path);
    }

    /**
     * Steps into a key of an array, an {@see ArrayAccess} or a public property of an object.
     * A missing key gives an undefined node with a null value.
     */
    public function child(int|string $key): self
    {
        if (\is_array($this->value)) {
            $defined = \array_key_exists($key, $this->value);

            return new self($defined ? $this->value[$key] : null, $this->findings, [...$this->path, $key], $this, $defined && $this->defined);
        }

        [$defined, $value] = self::read($this->value, $key);

        return new self($value, $this->findings, [...$this->path, $key], $this, $defined && $this->defined);
    }

    /**
     * The keys of an array, of a Traversable object, or the public properties of another object;
     * null for anything else.
     *
     * @return null|list<int|string>
     */
    public function keys(): ?array
    {
        if (\is_array($this->value)) {
            return array_keys($this->value);
        }

        if ($this->value instanceof Traversable) {
            $keys = [];

            foreach ($this->value as $key => $item) {
                if (\is_int($key) || \is_string($key)) {
                    $keys[] = $key;
                }
            }

            return $keys;
        }

        return \is_object($this->value) ? array_keys(get_object_vars($this->value)) : null;
    }

    /**
     * A node for an element already read while iterating this one.
     */
    /**
     * The same node with another value: an array of properties completed with their defaults.
     *
     * @internal
     */
    public function with(mixed $value): self
    {
        return new self($value, $this->findings, $this->path, $this->parent, $this->defined);
    }

    public function element(int|string $key, mixed $value): self
    {
        return new self($value, $this->findings, [...$this->path, $key], $this);
    }

    public function resolve(Ref $ref): self
    {
        $node = $this->ancestor($ref->level);

        foreach ($ref->path as $key) {
            $node = $node->child($key);
        }

        return $node;
    }

    /**
     * The node $levels up: 0 is this node, 1 its parent.
     *
     * @internal
     *
     * @throws LogicException above the root of the data
     */
    public function ancestor(int $levels): self
    {
        $node = $this;

        for ($level = 0; $level < $levels; ++$level) {
            $node = $node->parent ?? throw new LogicException(\sprintf(
                'Reference goes %d level(s) up from "%s", above the root of the data.',
                $levels,
                $this->label(),
            ));
        }

        return $node;
    }

    /**
     * The path as written in messages: "items[1].qty"; "value" for the root.
     */
    public function label(): string
    {
        return self::labelOf($this->path);
    }

    /**
     * The label of a path, as {@see label()} writes it.
     *
     * @internal
     *
     * @param list<int|string> $path
     */
    public static function labelOf(array $path): string
    {
        $label = '';

        foreach ($path as $key) {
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

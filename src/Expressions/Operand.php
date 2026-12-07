<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use EugeneErg\Assert\Context;

/**
 * The value of an expression for particular data, with the label used in messages.
 */
final readonly class Operand
{
    /**
     * @param null|Context|string   $source where the label comes from: the node of the data, the label itself,
     *                                      or null for the path; a node or a path is turned into a label only when a message needs it
     * @param null|list<int|string> $path   where the value lies in the data; null for a literal
     * @param string                $prefix put before the label, e.g. "length of "
     */
    public function __construct(
        public mixed $value,
        private Context|string|null $source,
        public ?array $path = null,
        public bool $defined = true,
        private string $prefix = '',
    ) {}

    /**
     * How messages name the operand: "items[1].qty", "5", "length of name".
     */
    public function label(): string
    {
        return $this->prefix . match (true) {
            \is_string($this->source) => $this->source,
            $this->source === null => Context::labelOf($this->path ?? []),
            default => $this->source->label(),
        };
    }

    /**
     * A measure of this operand at the same place: its length or its count.
     *
     * @internal
     */
    public function measured(mixed $value, string $measure): self
    {
        return new self($value, $this->source, $this->path, true, $measure . ' of ' . $this->prefix);
    }
}

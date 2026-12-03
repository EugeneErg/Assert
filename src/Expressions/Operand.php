<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

/**
 * The value of an expression for particular data, with the label used in messages.
 */
final readonly class Operand
{
    /**
     * @param null|list<int|string> $path where the value lies in the data; null for a literal
     */
    public function __construct(
        public mixed $value,
        public string $label,
        public ?array $path = null,
        public bool $defined = true,
    ) {}
}

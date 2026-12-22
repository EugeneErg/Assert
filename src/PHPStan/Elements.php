<?php

declare(strict_types=1);

namespace EugeneErg\Assert\PHPStan;

/**
 * The elements of a list by its PHPDoc: of which class, and how many lists deep they lie.
 *
 * @internal
 */
final readonly class Elements
{
    /**
     * @param int<1, max> $depth 1 for list<Line>, 2 for list<list<Line>>
     */
    public function __construct(public string $class, public int $depth) {}

    /**
     * The attribute that tells Assert the same: #[Each(\App\Line::class)].
     */
    public function attribute(): string
    {
        return '#[Each(' . str_repeat('new Each(', $this->depth - 1) . '\\' . $this->class . '::class' . str_repeat(')', $this->depth) . ']';
    }
}

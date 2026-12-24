<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use EugeneErg\Assert\Attributes\FromData;

/**
 * Made of an array by its constructor and of a list of two numbers in a string by its method.
 */
final readonly class Point
{
    public function __construct(public float $x, public float $y) {}

    /**
     * @param non-empty-string $separator
     */
    #[FromData]
    public static function parse(string $text, string $separator = ','): self
    {
        $numbers = array_map(floatval(...), explode($separator, $text));

        return new self($numbers[0], $numbers[1] ?? 0.0);
    }
}

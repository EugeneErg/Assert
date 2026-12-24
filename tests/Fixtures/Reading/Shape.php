<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use EugeneErg\Assert\Attributes\FromData;

/**
 * One of several classes, by what is in the data.
 */
abstract readonly class Shape
{
    /**
     * @param array{radius?: int, side?: int} $data
     */
    #[FromData]
    final public static function of(array $data): self
    {
        return isset($data['radius']) ? new Circle($data['radius']) : new Square($data['side'] ?? 0);
    }
}

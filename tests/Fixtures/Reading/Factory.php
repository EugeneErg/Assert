<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use ArrayObject;
use Countable;

/**
 * Makes objects of other classes.
 */
final class Factory
{
    /**
     * @param array{text: string} $data
     */
    public static function child(array $data): Child
    {
        return Child::parse($data['text']);
    }

    /**
     * @return ArrayObject<int, string>|Countable
     */
    public static function countable(string $text): Countable
    {
        return new ArrayObject([$text]);
    }
}

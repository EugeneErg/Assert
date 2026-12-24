<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\ValidationException;
use UnhandledMatchError;

/**
 * A tree whose class is told by the data at each level, and which checks what is inside itself.
 */
abstract class Filter
{
    /** how many times the method was called */
    public static int $calls = 0;

    /**
     * @param array<string, mixed> $data
     *
     * @throws ValidationException
     */
    #[FromData(refuses: UnhandledMatchError::class)]
    final public static function of(array $data): self
    {
        ++self::$calls;

        // @phpstan-ignore match.unhandled (that is the refusal)
        return Assert::hydrate(match ($data['is'] ?? null) {
            'range' => Range::class,
            'none' => None::class,
        }, $data);
    }
}

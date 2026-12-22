<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

use EugeneErg\Assert\Attributes as A;

/**
 * A constructor that takes what no public property shows.
 */
#[A\Keys(A\KeyCase::Snake)]
final class Sealed
{
    public string $shown = '';

    private int $count;

    public function __construct(
        #[A\Length(max: 3)]
        private readonly string $theToken,
        int $theCount,
        private readonly ?self $parent = null,
        private readonly int $level = 1,
    ) {
        $this->count = $theCount;
    }

    /**
     * @return array{string, int, null|self, int}
     */
    public function all(): array
    {
        return [$this->theToken, $this->count, $this->parent, $this->level];
    }
}

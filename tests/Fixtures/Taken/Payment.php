<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Taken;

use DateTimeImmutable;
use EugeneErg\Assert\Attributes as A;

/**
 * Types of several members.
 */
final readonly class Payment
{
    public function __construct(
        public Card|Cash $by,
        public DateTimeImmutable|string|null $at = null,
        public string|false $note = false,
        public true $agreed = true,
        public Card|int|null $fee = null,
        #[A\DateFormat('d.m.Y')]
        public DateTimeImmutable|string|null $day = null,
    ) {}
}

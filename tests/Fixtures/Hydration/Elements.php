<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use DateTimeImmutable;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Kind;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Line;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Status;

/**
 * Lists of everything #[Each] names by a class.
 */
final readonly class Elements
{
    /**
     * @param list<Status>            $statuses
     * @param list<Kind>              $kinds
     * @param list<DateTimeImmutable> $dates
     * @param iterable<Line>          $lines
     */
    public function __construct(
        #[A\Each(Status::class)]
        public array $statuses = [],
        #[A\Each(Kind::class)]
        public array $kinds = [],
        #[A\Each(DateTimeImmutable::class)]
        public array $dates = [],
        #[A\Each(Line::class)]
        public iterable $lines = [],
    ) {}
}

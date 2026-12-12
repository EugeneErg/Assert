<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Line;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Shipment;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Status;

/**
 * Of everything a constructor takes: dates, unions, arrays of arrays; and a property outside it.
 */
final class Event
{
    public string $note = '';

    public readonly string $code;

    /**
     * @param list<list<Line>>  $grid
     * @param list<int>         $numbers
     * @param array<mixed>      $plain
     * @param array<mixed>|Line $either
     */
    public function __construct(
        #[A\DateFormat('d.m.Y')]
        public readonly DateTimeImmutable $day,
        public readonly DateTimeInterface $at,
        public readonly Line|Shipment|null $item,
        public readonly Status|string $state,
        #[A\Each(new A\Each(Line::class))]
        public readonly array $grid = [],
        #[A\Each(new A\Type('int'))]
        public readonly array $numbers = [],
        public readonly array $plain = [],
        #[A\Date]
        public readonly ?DateTime $mutable = null,
        public readonly Line|string $label = '',
        public readonly Line|array $either = [],
        string $code = 'none',
    ) {
        $this->code = strtoupper($code);
    }
}

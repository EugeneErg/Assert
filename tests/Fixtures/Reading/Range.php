<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use EugeneErg\Assert\Attributes\Field;
use EugeneErg\Assert\Attributes\GreaterThan;
use EugeneErg\Assert\Attributes\Length;

final class Range extends Filter
{
    public function __construct(
        public readonly int $from,
        #[GreaterThan(new Field('from'))]
        public readonly int $to,
        #[Length(max: 3)]
        public readonly string|int $unit = 'day',
    ) {}
}

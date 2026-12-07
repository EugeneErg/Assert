<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Attributes;

use EugeneErg\Assert\Attributes as A;

final readonly class Line
{
    public function __construct(
        #[A\Regex('/^[A-Z0-9-]+$/')]
        public string $sku,
        #[A\Positive]
        #[A\LessThanOrEqual(new A\Field('limit'))]
        public int $qty,
        public int $limit = 100,
    ) {}
}

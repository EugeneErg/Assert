<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Attributes;

final readonly class Payment
{
    public function __construct(
        #[SameAsOrder('currency')]
        public string $currency,
        // a default: the data are read with it, and a look up still counts from this object
        public ?string $note = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Attributes;

final readonly class Invoice
{
    public function __construct(
        public string $currency,
        public Payment $payment,
    ) {}
}

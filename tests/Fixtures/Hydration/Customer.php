<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use DateTimeImmutable;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Kind;

/**
 * Keys in snake case, one of its own, one compared with another, one set by the constructor.
 */
#[A\Keys(A\KeyCase::Snake)]
final class Customer
{
    #[A\From('ref')]
    public readonly string $referenceCode;

    public function __construct(
        #[A\Length(min: 1)]
        public readonly string $firstName,
        #[A\From('mail')]
        #[A\Email]
        public readonly string $emailAddress,
        public readonly int $minOrderQty,
        #[A\GreaterThanOrEqual(new A\Field('minOrderQty'))]
        public readonly int $maxOrderQty,
        public readonly Kind $kind,
        #[A\Date]
        public readonly DateTimeImmutable $bornOn,
        public readonly ?DateTimeImmutable $seenAt = null,
        string $referenceCode = 'none',
    ) {
        $this->referenceCode = strtoupper($referenceCode);
    }
}

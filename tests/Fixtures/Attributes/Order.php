<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Attributes;

use DateTimeImmutable;
use EugeneErg\Assert\Attributes as A;

final readonly class Order
{
    /**
     * @param list<array<string, mixed>|Line> $lines
     */
    public function __construct(
        #[A\Length(1, 36)]
        public string $id,
        public int $minQty,
        #[A\GreaterThanOrEqual(new A\Field('minQty'))]
        public int $maxQty,
        #[A\Count(min: 1)]
        #[A\Each(Line::class)]
        public array $lines,
        public Status $status,
        #[A\Email]
        public ?string $email = null,
        #[A\DateTime]
        public DateTimeImmutable|string|null $at = null,
    ) {}
}

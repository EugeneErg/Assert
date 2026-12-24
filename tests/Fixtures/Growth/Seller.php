<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

final readonly class Seller
{
    public function __construct(#[KnownBy([2])] public int $id, public Client|self|null $friend = null) {}
}

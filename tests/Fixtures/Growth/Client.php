<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

final readonly class Client
{
    public function __construct(#[KnownBy([1])] public int $id, public Client|Seller|null $friend = null) {}
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use EugeneErg\Assert\Attributes as A;

/**
 * Other cases of keys.
 */
#[A\Keys(A\KeyCase::Kebab)]
final readonly class Server
{
    public function __construct(
        public string $HTTPServerName,
        public int $userID,
    ) {}
}

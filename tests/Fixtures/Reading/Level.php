<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\Attributes\ToData;
use EugeneErg\Assert\Attributes\In;

enum Level: int
{
    case Low = 1;
    case High = 2;

    #[FromData]
    public static function named(#[In(['low', 'high'])] string $name): self
    {
        return $name === 'low' ? self::Low : self::High;
    }

    #[ToData]
    public function word(): string
    {
        return strtolower($this->name);
    }
}

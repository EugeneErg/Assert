<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\Attributes\Length;
use EugeneErg\Assert\Attributes\ToData;
use InvalidArgumentException;

final readonly class Book
{
    /**
     * @param list<Money> $prices
     * @param list<Code>  $codes
     */
    public function __construct(
        public Money $price,
        public ?Point $shop = null,
        #[FromData(Code::class, 'fromString', InvalidArgumentException::class)]
        #[Length(max: 5)]
        #[ToData('toString')]
        public ?Code $code = null,
        #[Each(Money::class)]
        public array $prices = [],
        #[Each(new FromData(Code::class, 'fromString'))]
        #[ToData('toString')]
        public array $codes = [],
        public ?Shape $shape = null,
        public Level $level = Level::Low,
        public Money|int|null $extra = null,
    ) {}
}

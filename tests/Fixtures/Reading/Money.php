<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use DomainException;
use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\Attributes\Regex;
use EugeneErg\Assert\Attributes\ToData;

/**
 * Read from a string only, written as one, and it knows which currencies there are.
 */
final readonly class Money
{
    private function __construct(public int $cents, public string $currency) {}

    #[FromData(refuses: DomainException::class)]
    public static function parse(#[Regex('/^\d+\.\d\d [A-Z]{3}$/D')] string $text): self
    {
        $amount = substr($text, 0, -4);
        $currency = substr($text, -3);

        return \in_array($currency, ['EUR', 'USD'], true)
            ? new self((int) str_replace('.', '', $amount), $currency)
            : throw new DomainException($currency);
    }

    #[ToData]
    public function text(): string
    {
        return \sprintf('%d.%02d %s', intdiv($this->cents, 100), $this->cents % 100, $this->currency);
    }
}

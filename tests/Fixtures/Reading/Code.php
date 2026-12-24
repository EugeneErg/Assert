<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use InvalidArgumentException;
use RuntimeException;

/**
 * Of a library: it knows nothing of Assert.
 */
final class Code
{
    private function __construct(private string $code) {}

    /**
     * @throws RuntimeException
     */
    public static function fromString(string $code): self
    {
        return match ($code) {
            'WRONG' => throw new InvalidArgumentException('wrong'),
            'WORSE' => throw new RuntimeException('worse'),
            default => new self($code),
        };
    }

    public static function make(): self
    {
        return new self('made');
    }

    public static function two(string $a, string $b): self
    {
        return new self($a . $b);
    }

    public static function any(mixed $code): self
    {
        return new self(var_export($code, true));
    }

    public static function untyped(string $code) // @phpstan-ignore missingType.return
    {
        return new self($code);
    }

    public function toString(): string
    {
        return $this->code;
    }
}

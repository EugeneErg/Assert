<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Files;

use Override;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

/**
 * A stream of PSR-7 over a string; one that cannot seek fails as a moved upload does.
 */
final class Stream implements StreamInterface
{
    private int $position = 0;

    public function __construct(private readonly string $content, private readonly bool $seekable = true) {}

    #[Override]
    public function __toString(): string
    {
        return $this->content;
    }

    #[Override]
    public function close(): void {}

    #[Override]
    public function detach()
    {
        return null;
    }

    #[Override]
    public function getSize(): int
    {
        return \strlen($this->content);
    }

    #[Override]
    public function tell(): int
    {
        return $this->position;
    }

    #[Override]
    public function eof(): bool
    {
        return $this->position >= \strlen($this->content);
    }

    #[Override]
    public function isSeekable(): bool
    {
        return $this->seekable;
    }

    #[Override]
    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        if (!$this->seekable) {
            throw new RuntimeException('The stream cannot seek.');
        }

        $this->position = $offset;
    }

    #[Override]
    public function rewind(): void
    {
        $this->seek(0);
    }

    #[Override]
    public function isWritable(): bool
    {
        return false;
    }

    #[Override]
    public function write(string $string): int
    {
        throw new RuntimeException('The stream is read only.');
    }

    #[Override]
    public function isReadable(): bool
    {
        return true;
    }

    #[Override]
    public function read(int $length): string
    {
        $read = substr($this->content, $this->position, $length);
        $this->position += \strlen($read);

        return $read;
    }

    #[Override]
    public function getContents(): string
    {
        return $this->read(\strlen($this->content));
    }

    #[Override]
    public function getMetadata(?string $key = null): mixed
    {
        return $key === null ? [] : null;
    }
}

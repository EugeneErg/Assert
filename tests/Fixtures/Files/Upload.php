<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Files;

use Override;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

/**
 * An uploaded file of PSR-7; with no stream it has been moved already.
 */
final readonly class Upload implements UploadedFileInterface
{
    public function __construct(
        private ?StreamInterface $stream,
        private ?int $size,
        private ?string $name,
        private ?string $type = null,
    ) {}

    #[Override]
    public function getStream(): StreamInterface
    {
        return $this->stream ?? throw new RuntimeException('The file has been moved.');
    }

    #[Override]
    public function moveTo(string $targetPath): void {}

    #[Override]
    public function getSize(): ?int
    {
        return $this->size;
    }

    #[Override]
    public function getError(): int
    {
        return UPLOAD_ERR_OK;
    }

    #[Override]
    public function getClientFilename(): ?string
    {
        return $this->name;
    }

    #[Override]
    public function getClientMediaType(): ?string
    {
        return $this->type;
    }
}

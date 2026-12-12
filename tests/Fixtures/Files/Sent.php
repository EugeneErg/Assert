<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Files;

use SplFileInfo;

/**
 * A file sent with a name of its own, as an uploaded file of Symfony keeps it beside its temporary path.
 */
final class Sent extends SplFileInfo
{
    public function __construct(string $path, private readonly ?string $original)
    {
        parent::__construct($path);
    }

    public function getClientOriginalName(): ?string
    {
        return $this->original;
    }
}

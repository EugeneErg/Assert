<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Hydration;

use SplFileInfo;

final readonly class Upload
{
    public function __construct(public SplFileInfo $file) {}
}

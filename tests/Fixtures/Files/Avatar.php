<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Files;

use EugeneErg\Assert\Attributes as A;
use SplFileInfo;

final readonly class Avatar
{
    public function __construct(
        #[A\FileSize(max: 1024)]
        #[A\MimeType('image/*')]
        #[A\Extension('png', 'jpg')]
        public SplFileInfo $image,
    ) {}
}

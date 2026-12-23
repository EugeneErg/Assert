<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Cycles;

use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\NotBlank;

/**
 * Has only the rules of the library: checked often, it is compiled.
 */
final class Link
{
    /**
     * @param list<mixed> $links others of its kind
     */
    public function __construct(
        #[NotBlank]
        public string $name,
        public ?self $a = null,
        public ?self $b = null,
        #[Each(self::class)]
        public array $links = [],
    ) {}
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use EugeneErg\Assert\Attributes\Each;

/**
 * A tree whose branches lie in lists, in lists of lists and in collections.
 */
final readonly class Bush
{
    /**
     * @param list<Twig>       $list
     * @param list<list<Twig>> $lists
     */
    public function __construct(
        #[Counted]
        public string $kind,
        #[Each(Twig::class)]
        public array $list = [],
        #[Each(new Each(Twig::class))]
        public array $lists = [],
        public ?Twigs $twigs = null,
    ) {}
}

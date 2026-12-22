<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Services;

use ArrayObject;
use Countable;
use EugeneErg\Assert\Attributes as A;
use Traversable;

/**
 * Takes a service in each way a type can name one.
 */
final class Service
{
    public ?Clock $watch = null;

    #[A\From('name-of')]
    public string $name = 'service';

    public Books $shelf; // @phpstan-ignore property.uninitialized (hydrate() sets it)

    /**
     * @param array<array-key, mixed>                      $options
     * @param null|ArrayObject<int, int>                   $list
     * @param null|Clock|(Countable&Traversable<int, int>) $both
     */
    public function __construct(
        private readonly Repo $repo,
        private readonly Books $books,
        #[A\From('data')]
        private readonly Config|Repo|string|null $either,
        private readonly Clock $clock = new Clock(),
        private readonly array $options = ['new \Clock', 1],
        #[A\Count(min: 1)]
        public ?ArrayObject $list = null,
        private readonly (Countable&Traversable)|Clock|null $both = null,
        private readonly mixed $any = null,
    ) {}

    /**
     * @return list<mixed>
     */
    public function all(): array
    {
        return [$this->repo, $this->books, $this->either, $this->clock, $this->options, $this->both, $this->any];
    }
}

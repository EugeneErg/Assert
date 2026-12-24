<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Reading;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\ValidationException;

final readonly class Search
{
    /**
     * @param list<Filter> $more
     */
    public function __construct(
        public Filter $filter,
        #[Each(Filter::class)]
        public array $more = [],
        public Filter|Money|null $either = null,
    ) {}

    /**
     * @param array<string, mixed> $filter
     *
     * @throws ValidationException
     */
    public static function only(array $filter): Filter
    {
        return Assert::hydrate(self::class, ['filter' => $filter])->filter;
    }
}

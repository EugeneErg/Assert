<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Observed;

use EugeneErg\Assert\Check;
use EugeneErg\Assert\Observer;
use OutOfRangeException;
use Override;

final class Notes implements Observer
{
    /** @var list<Check> */
    public array $checks = [];

    #[Override]
    public function checked(Check $check): void
    {
        $this->checks[] = $check;
    }

    /**
     * @throws OutOfRangeException
     */
    public function at(int $index): Check
    {
        return $this->checks[$index] ?? throw new OutOfRangeException("No check {$index}");
    }

    /**
     * @return list<array{mixed, int}> the data and how many violations
     */
    public function told(): array
    {
        return array_map(static fn(Check $check): array => [$check->data, \count($check->violations)], $this->checks);
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

/**
 * One check of data by a rule, as an {@see Observer} is told of it.
 */
final readonly class Check
{
    /**
     * @param list<Violation> $violations   none when the data passed
     * @param float           $milliseconds how long the check took, the questions of Assert::known() included
     */
    public function __construct(public Rule $rule, public mixed $data, public array $violations, public float $milliseconds) {}
}

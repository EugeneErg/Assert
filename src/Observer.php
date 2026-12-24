<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

/**
 * Who is told of every check: a panel of a profiler, a log of what fails. See {@see Assert::observe()}.
 */
interface Observer
{
    /**
     * Called after the check, before its exception is thrown. The checks it makes itself are not observed.
     */
    public function checked(Check $check): void;
}

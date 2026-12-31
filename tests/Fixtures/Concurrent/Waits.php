<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Concurrent;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Fiber;
use Override;

/**
 * Asks somebody far away as many times as the value tells, and another fiber goes on meanwhile.
 */
#[Attribute]
final readonly class Waits extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::callback($subject, static function (mixed $times): bool {
            for ($time = 0; $time < $times; ++$time) {
                Fiber::suspend();
            }

            return true;
        });
    }
}

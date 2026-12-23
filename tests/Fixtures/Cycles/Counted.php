<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Cycles;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Is not empty, and counts how many times it was asked.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Counted extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::callback($subject, static function (mixed $value): bool {
            ++Calls::$count;

            return $value !== '';
        }, 'be named');
    }
}

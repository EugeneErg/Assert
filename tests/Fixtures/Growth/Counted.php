<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Lets anything pass and counts how many times it was asked.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Counted extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::callback($subject, static fn(): bool => ++Counter::$calls > 0);
    }
}

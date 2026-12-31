<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Concurrent;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * One of those somebody else keeps: 1, 2 or 3.
 */
#[Attribute]
final readonly class Listed extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::known($subject, static fn(): array => [1, 2, 3]);
    }
}

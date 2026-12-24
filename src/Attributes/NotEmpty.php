<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Not empty as PHP's empty() sees it. Assert::not(Assert::empty($x)).
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class NotEmpty extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::not(Assert::empty($subject));
    }
}

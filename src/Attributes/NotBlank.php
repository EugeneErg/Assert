<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * A string with text: not empty and not only white space. Assert::not(Assert::blank($x)).
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class NotBlank extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::not(Assert::blank($subject));
    }
}

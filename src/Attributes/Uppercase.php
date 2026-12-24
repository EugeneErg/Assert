<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * No lowercase letters: {@see Assert::uppercase()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Uppercase extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::uppercase($subject);
    }
}

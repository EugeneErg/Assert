<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * A date and time of RFC 3339: {@see Assert::dateTime()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class DateTime extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::dateTime($subject);
    }
}

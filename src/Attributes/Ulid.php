<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * A ULID: {@see Assert::ulid()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Ulid extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::ulid($subject);
    }
}

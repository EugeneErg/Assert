<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Less than the limit, a value or a {@see Field}: {@see Assert::lessThan()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class LessThan extends Constraint
{
    public function __construct(
        public mixed $limit,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::lessThan($subject, self::operand($this->limit));
    }
}

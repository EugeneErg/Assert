<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * A multiple of the divisor, a number or a {@see Field}: {@see Assert::multipleOf()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class MultipleOf extends Constraint
{
    public function __construct(
        public mixed $divisor,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::multipleOf($subject, self::operand($this->divisor));
    }
}

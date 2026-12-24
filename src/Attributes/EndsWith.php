<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Ends with the suffix, a string or a {@see Field}: {@see Assert::endsWith()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class EndsWith extends Constraint
{
    public function __construct(
        public mixed $suffix,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::endsWith($subject, self::operand($this->suffix));
    }
}

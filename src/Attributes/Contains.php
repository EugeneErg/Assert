<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Contains the string, or a {@see Field}: {@see Assert::contains()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Contains extends Constraint
{
    public function __construct(
        public mixed $needle,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::contains($subject, self::operand($this->needle));
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Starts with the prefix, a string or a {@see Field}: {@see Assert::startsWith()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class StartsWith extends Constraint
{
    public function __construct(
        public mixed $prefix,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::startsWith($subject, self::operand($this->prefix));
    }
}

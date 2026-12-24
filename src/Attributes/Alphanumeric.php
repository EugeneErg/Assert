<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Letters and digits only: {@see Assert::alphanumeric()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Alphanumeric extends Constraint
{
    public function __construct(
        public bool $unicode = false,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::alphanumeric($subject, $this->unicode);
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * A date in the format: {@see Assert::dateFormat()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class DateFormat extends Constraint
{
    public function __construct(
        public string $format,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::dateFormat($subject, $this->format);
    }
}

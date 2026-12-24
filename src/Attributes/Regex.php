<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Matches the pattern of PCRE, with its delimiters: {@see Assert::regex()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Regex extends Constraint
{
    public function __construct(
        public mixed $pattern,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::regex($subject, self::operand($this->pattern));
    }
}

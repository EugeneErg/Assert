<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Between the limits, values or {@see Field}s: {@see Assert::between()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Between extends Constraint
{
    public function __construct(
        public mixed $from,
        public mixed $to,
        public bool $fromInclusive = true,
        public bool $toInclusive = true,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::between($subject, self::operand($this->from), self::operand($this->to), $this->fromInclusive, $this->toInclusive);
    }
}

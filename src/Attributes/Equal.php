<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Equal to the value, or a {@see Field}: {@see Assert::equal()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Equal extends Constraint
{
    public function __construct(
        public mixed $expected,
        public bool $strict = true,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::equal($subject, self::operand($this->expected), $this->strict);
    }
}

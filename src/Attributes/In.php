<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * One of the choices: {@see Assert::in()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class In extends Constraint
{
    public function __construct(
        public mixed $choices,
        public bool $strict = true,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::in($subject, self::operand($this->choices), $this->strict);
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Text in an encoding: {@see Assert::encoding()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Encoding extends Constraint
{
    public function __construct(public string $encoding = 'UTF-8') {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::encoding($subject, $this->encoding);
    }
}

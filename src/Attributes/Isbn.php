<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * An ISBN: {@see Assert::isbn()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Isbn extends Constraint
{
    /**
     * @param null|10|13 $type
     */
    public function __construct(
        public ?int $type = null,
    ) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::isbn($subject, $this->type);
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * A type as {@see Assert::type()} names it: "string", "int|float", a class. The type of a property says it for the
 * property itself; this says it where no property does: #[Each(new Type('string'), new Email())].
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Type extends Constraint
{
    public function __construct(public string $type) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::type($subject, $this->type);
    }
}

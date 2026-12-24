<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * A country of ISO 3166-1 alpha-2: {@see Assert::countryCode()}.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class CountryCode extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::countryCode($subject);
    }
}

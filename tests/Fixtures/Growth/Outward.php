<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Growth;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * Looks at what is around the object: the "limit" of the one that holds it.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Outward extends Constraint
{
    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::lessThan($subject, Assert::parent(1, 'limit'));
    }
}

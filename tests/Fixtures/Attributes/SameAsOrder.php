<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use Override;

/**
 * An attribute of one's own: equal to the key of the object that holds this one.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class SameAsOrder extends Constraint
{
    public function __construct(public string $key) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        return Assert::equal($subject, Assert::parent(1, $this->key));
    }
}

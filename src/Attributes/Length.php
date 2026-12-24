<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use LogicException;
use Override;

/**
 * The number of characters of a string, at least $min and at most $max: #[Length(1, 36)], #[Length(max: 255)].
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Length extends Constraint
{
    /**
     * @throws LogicException without limits
     */
    public function __construct(public ?int $min = null, public ?int $max = null)
    {
        if ($min === null && $max === null) {
            throw new LogicException('Length needs min, max or both.');
        }
    }

    #[Override]
    public function rule(Expression $subject): Rule
    {
        $of = Assert::length($subject);

        return match (true) {
            $this->max === null => Assert::greaterThanOrEqual($of, $this->min),
            $this->min === null => Assert::lessThanOrEqual($of, $this->max),
            default => Assert::between($of, $this->min, $this->max),
        };
    }
}

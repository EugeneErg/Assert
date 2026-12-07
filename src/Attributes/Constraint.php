<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Assert;

/**
 * An attribute of a property that is a rule about its value; see {@see Assert::attributes()}.
 * Implement it for attributes of your own.
 */
abstract readonly class Constraint
{
    /**
     * The rule about the subject: the value of the property, or its length or count.
     */
    abstract public function rule(Expression $subject): Rule;

    /**
     * An operand as the facade takes it: a {@see Field} becomes a reference, anything else stays.
     */
    protected static function operand(mixed $value): mixed
    {
        return $value instanceof Field ? $value->ref() : $value;
    }
}

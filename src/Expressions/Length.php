<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use EugeneErg\Assert\Context;
use Override;

/**
 * Number of characters (not bytes) in a string.
 */
final readonly class Length implements Expression
{
    public function __construct(public Expression $of) {}

    #[Override]
    public function evaluate(Context $context): Operand
    {
        $operand = $this->of->evaluate($context);

        if (!\is_string($operand->value)) {
            throw new InvalidOperand($operand, 'be of type string, ' . get_debug_type($operand->value) . ' given');
        }

        return new Operand(mb_strlen($operand->value), 'length of ' . $operand->label, $operand->path);
    }
}

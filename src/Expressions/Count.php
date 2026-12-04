<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use Countable;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Guards;
use Override;

/**
 * Number of elements in an array or a {@see Countable}.
 */
final readonly class Count implements Expression
{
    public function __construct(public Expression $of) {}

    #[Override]
    public function evaluate(Context $context): Operand
    {
        $operand = $this->of->evaluate($context);

        if (!\is_array($operand->value) && !$operand->value instanceof Countable) {
            throw new InvalidOperand($operand, Guards::mismatch('array|Countable', $operand->value));
        }

        return $operand->measured(\count($operand->value), 'count');
    }
}

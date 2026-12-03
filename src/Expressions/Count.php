<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use Countable;
use EugeneErg\Assert\Context;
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
            throw new InvalidOperand(
                $operand,
                'be of type array|Countable, ' . get_debug_type($operand->value) . ' given',
            );
        }

        return new Operand(\count($operand->value), 'count of ' . $operand->label, $operand->path);
    }
}

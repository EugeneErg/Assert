<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use Exception;

/**
 * An expression could not be computed: e.g. the length of something that is not a string.
 *
 * @internal turned into a violation by the rule that evaluates the expression
 */
final class InvalidOperand extends Exception
{
    /**
     * @param string $expectation what the operand must be, e.g. "be of type string, int given"
     */
    public function __construct(public readonly Operand $operand, public readonly string $expectation)
    {
        parent::__construct($operand->label() . ' must ' . $expectation);
    }
}

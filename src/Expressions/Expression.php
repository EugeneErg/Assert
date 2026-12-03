<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use EugeneErg\Assert\Context;

/**
 * Something a rule compares: a literal, a reference into the data, or a value derived from them.
 */
interface Expression
{
    /**
     * @throws InvalidOperand when the expression cannot be computed for this data
     */
    public function evaluate(Context $context): Operand;
}

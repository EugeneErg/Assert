<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Guards;
use Override;

/**
 * The number of bytes of a string, as strlen() counts them: where a limit is in bytes, "й" is two.
 */
final readonly class ByteLength implements Expression
{
    public function __construct(public Expression $of) {}

    #[Override]
    public function evaluate(Context $context): Operand
    {
        $operand = $this->of->evaluate($context);

        if (!\is_string($operand->value)) {
            throw new InvalidOperand($operand, Guards::mismatch('string', $operand->value));
        }

        return $operand->measured(\strlen($operand->value), 'byte length');
    }
}

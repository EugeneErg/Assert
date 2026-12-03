<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Format;
use Override;

final readonly class Literal implements Expression
{
    private Operand $operand;

    public function __construct(public mixed $value)
    {
        $this->operand = new Operand($value, Format::value($value));
    }

    #[Override]
    public function evaluate(Context $context): Operand
    {
        return $this->operand;
    }
}

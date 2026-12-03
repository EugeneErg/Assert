<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Format;
use Override;

final readonly class Literal implements Expression
{
    public function __construct(public mixed $value) {}

    #[Override]
    public function evaluate(Context $context): Operand
    {
        return new Operand($this->value, Format::value($this->value));
    }
}

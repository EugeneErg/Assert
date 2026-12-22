<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Services;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\Operand;
use Override;

/**
 * An expression of a programmer.
 */
final readonly class Hash implements Expression
{
    public function __construct(private Expression $of) {}

    #[Override]
    public function evaluate(Context $context): Operand
    {
        return new Operand(md5(serialize($this->of->evaluate($context)->value)), 'hash');
    }
}

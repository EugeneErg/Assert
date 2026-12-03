<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Expressions;

use EugeneErg\Assert\Context;
use InvalidArgumentException;
use Override;

/**
 * A reference into the validated data: go $level nodes up, then down along $path.
 */
final readonly class Ref implements Expression
{
    /** @var list<int|string> */
    public array $path;

    public function __construct(public int $level = 0, int|string ...$path)
    {
        if ($level < 0) {
            throw new InvalidArgumentException('Reference level must not be negative.');
        }

        $this->path = array_values($path);
    }

    #[Override]
    public function evaluate(Context $context): Operand
    {
        $node = $context->resolve($this);

        return new Operand($node->value, $node->label(), $node->path, $node->defined);
    }
}

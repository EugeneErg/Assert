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
        // keys of arrays, the common case, are read without a node for each key
        $node = $this->level === 0 ? $context : $context->ancestor($this->level);
        $value = $node->value;
        $defined = $node->defined;

        foreach ($this->path as $key) {
            if (!\is_array($value)) {
                // objects, ArrayAccess and what lies under a missing key: through the nodes
                $target = $node->resolve(new self(0, ...$this->path));

                return new Operand($target->value, $target, $target->path, $target->defined);
            }

            $defined = $defined && \array_key_exists($key, $value);
            $value = $defined ? $value[$key] : null;
        }

        return new Operand($value, null, [...$node->path, ...$this->path], $defined);
    }
}

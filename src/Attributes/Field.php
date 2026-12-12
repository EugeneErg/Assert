<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use EugeneErg\Assert\Expressions\Ref;

/**
 * Another property of the same object, as an operand of an attribute: #[GreaterThanOrEqual(new Field('minQty'))].
 * A path goes deeper: new Field('period', 'from').
 */
final readonly class Field
{
    /** @var non-empty-list<int|string> */
    public array $path;

    public function __construct(int|string $name, int|string ...$path)
    {
        $this->path = [$name, ...array_values($path)];
    }

    public function ref(): Ref
    {
        // the first name is a property of the class: the data have it at its key
        [$name, $path] = [$this->path[0], \array_slice($this->path, 1)];

        return new Ref(0, ClassRules::keyOf($name), ...$path);
    }
}

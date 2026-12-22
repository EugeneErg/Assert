<?php

declare(strict_types=1);

namespace EugeneErg\Assert\PHPStan;

use DateTimeInterface;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ArrayType;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Reads from a type the elements Assert would make objects of, if an attribute named their class.
 *
 * @internal
 */
final readonly class ElementsReader
{
    public function __construct(private ReflectionProvider $reflection) {}

    /**
     * Null when there are none, or no attribute can tell them: scalars, elements of several classes, or null among them.
     */
    public function read(Type $type): ?Elements
    {
        // of iterable<Line> and list<Line>|null, the array
        $type = TypeCombinator::intersect($type, new ArrayType(new MixedType(), new MixedType()));
        $depth = 0;

        while ($type->isArray()->yes()) {
            $type = $type->getIterableValueType();
            ++$depth;
        }

        $classes = $type->getObjectClassNames();

        return $depth > 0 && \count($classes) === 1 && $type->isObject()->yes() && $this->isMade($classes[0])
            ? new Elements($classes[0], $depth)
            : null;
    }

    /**
     * Whether an object of the class is made from data: a case of an enum, a date, an object of a class of yours.
     * Any other, a file for one, comes in the data as it is.
     */
    private function isMade(string $name): bool
    {
        if (!$this->reflection->hasClass($name)) {
            return false;
        }

        $class = $this->reflection->getClass($name);

        return $class->isEnum()
            || $class->is(DateTimeInterface::class)
            || (!$class->isBuiltin() && $class->getNativeReflection()->isInstantiable());
    }
}

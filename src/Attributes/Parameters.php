<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use EugeneErg\Assert\Parameter;
use LogicException;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionType;
use ReflectionUnionType;

/**
 * Tells what a class is built from, by the very {@see Blueprint} it is built by.
 *
 * @internal
 */
final class Parameters
{
    /**
     * @param class-string $class
     *
     * @return list<Parameter>
     *
     * @throws LogicException when the constructor takes any number of arguments
     */
    public static function of(string $class): array
    {
        $blueprint = Blueprint::of($class);
        $parameters = [];

        foreach ((new ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $target = $blueprint->parameters[$parameter->getName()] ?? null;

            if ($target !== null) {
                $parameters[] = self::parameter($parameter->getName(), $target, $parameter->getType(), !$parameter->isDefaultValueAvailable(), true);
            }
        }

        foreach ($blueprint->properties as [$property, $target]) {
            $parameters[] = self::parameter($property->getName(), $target, $property->getType(), !$property->hasDefaultValue(), false);
        }

        return $parameters;
    }

    private static function parameter(string $name, Target $target, ?ReflectionType $type, bool $required, bool $constructor): Parameter
    {
        $intersections = [];

        foreach ($type instanceof ReflectionUnionType ? $type->getTypes() : [$type] as $member) {
            if ($member instanceof ReflectionIntersectionType) {
                /** @var non-empty-list<class-string> $classes only classes intersect */
                $classes = array_map(strval(...), $member->getTypes());
                $intersections[] = $classes;
            }
        }

        return new Parameter($name, $target->key, $target->classes, $intersections, $target->union, $type === null || $type->allowsNull(), $required, $constructor);
    }
}

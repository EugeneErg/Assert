<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use LogicException;
use ReflectionClass;
use ReflectionProperty;

/**
 * How an object of a class is built from an array: what its constructor takes, and nothing else. Read once for
 * each class.
 *
 * @internal
 */
final class Blueprint
{
    /** @var array<class-string, self> */
    private static array $classes = [];

    /**
     * @param array<string, Target>                $parameters of the constructor, by name
     * @param array<array-key, ReflectionProperty> $others     the public properties of a class with no constructor, by their keys in the data
     * @param list<ReflectionProperty>             $unset      those only the constructor may give a value to
     */
    private function __construct(
        public readonly array $parameters,
        public readonly array $others,
        public readonly array $unset,
    ) {}

    /**
     * @param class-string $class
     *
     * @throws LogicException when the constructor takes any number of arguments, or there is none and a property needs a value
     */
    public static function of(string $class): self
    {
        return self::$classes[$class] ??= self::read($class);
    }

    /**
     * @param class-string $class
     */
    private static function read(string $class): self
    {
        $reflection = new ReflectionClass($class);
        $keys = ClassRules::keys($class);
        $declared = [];

        foreach ($reflection->getProperties() as $property) {
            $declared[$property->getName()] = $property;
        }

        $parameters = [];

        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $name = $parameter->getName();

            if ($parameter->isVariadic()) {
                throw new LogicException(\sprintf('%s::__construct() takes ...$%s: no key of the data stands for the rest of the arguments.', $class, $name));
            }

            // a promoted parameter: the attributes are the property's
            $parameters[$name] = Target::of($keys[$name] ?? $name, $parameter->getType(), ClassRules::declared($parameter, $declared[$name] ?? null), $class);
        }

        $constructor = $reflection->getConstructor() !== null;
        $others = [];
        $unset = [];

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $name = $property->getName();

            if (isset($parameters[$name]) || $property->isStatic()) {
                continue;
            }

            if ($property->hasType() && !$property->hasDefaultValue()) {
                $unset[] = $constructor ? $property : throw self::untaken($property);
            }

            if (!$constructor) {
                $others[$keys[$name] ?? $name] = $property;
            }
        }

        return new self($parameters, $others, $unset);
    }

    /**
     * What the programmer is told of a property nothing gives a value to.
     */
    public static function untaken(ReflectionProperty $property): LogicException
    {
        return new LogicException(\sprintf('%s::$%s gets no value: an object is made of what its constructor takes. Take it there, or give it a default.', $property->class, $property->getName()));
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use LogicException;
use ReflectionClass;
use ReflectionProperty;

/**
 * How an object of a class is built from an array: what its constructor takes, and the public properties set after.
 * Read once for each class.
 *
 * @internal
 */
final class Blueprint
{
    /** @var array<class-string, self> */
    private static array $classes = [];

    /**
     * @param array<string, Target>                   $parameters of the constructor, by name
     * @param list<array{ReflectionProperty, Target}> $properties set after it
     */
    private function __construct(
        public readonly array $parameters,
        public readonly array $properties,
    ) {}

    /**
     * @param class-string $class
     *
     * @throws LogicException when the constructor takes any number of arguments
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
            $parameters[$name] = Target::of($keys[$name] ?? $name, $parameter->getType(), $declared[$name] ?? $parameter, $class);
        }

        $properties = [];

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $name = $property->getName();

            // a readonly property is the constructor's to set
            if (!isset($parameters[$name]) && !$property->isStatic() && !$property->isReadOnly()) {
                $properties[] = [$property, Target::of($keys[$name] ?? $name, $property->getType(), $property, $class)];
            }
        }

        return new self($parameters, $properties);
    }
}

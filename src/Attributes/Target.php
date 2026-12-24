<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;

/**
 * What a value of the data becomes in a property or a parameter, by its type and attributes: read once,
 * for {@see Hydration} to build many objects.
 *
 * @internal
 */
final readonly class Target
{
    /**
     * @param int|string                    $key      where the value stands in the data
     * @param bool                          $array    the type takes an array as it is
     * @param list<class-string>            $classes  the classes the type names
     * @param bool                          $union    of several types: which class the value is for is not known
     * @param list<class-string|Constraint> $elements the rules of #[Each]: what the elements of an array become
     * @param ?string                       $format   of a date, from #[DateFormat]
     * @param ?Reading                      $reading  the method of #[FromData] on the property
     */
    private function __construct(
        public int|string $key,
        public bool $array,
        public array $classes,
        public bool $union,
        public array $elements,
        public ?string $format,
        public ?Reading $reading,
    ) {}

    /**
     * @param class-string $self the class built, for "self" of a parameter with no class
     */
    public static function of(int|string $key, ?ReflectionType $type, ReflectionParameter|ReflectionProperty $declared, string $self): self
    {
        $array = false;
        $classes = [];

        foreach ($type instanceof ReflectionUnionType ? $type->getTypes() : [$type] as $member) {
            $name = $member instanceof ReflectionNamedType ? $member->getName() : 'mixed';
            $array = $array || $name === 'array' || $name === 'iterable';

            if ($member instanceof ReflectionNamedType && !$member->isBuiltin()) {
                /** @var class-string $class a class the type names */
                $class = $name === 'self' ? ($declared->getDeclaringClass() ?? new ReflectionClass($self))->getName() : $name;
                $classes[] = $class;
            }
        }

        $elements = [];

        foreach ($declared->getAttributes(Each::class) as $attribute) {
            $elements = $attribute->newInstance()->rules;
        }

        $format = null;

        foreach ($declared->getAttributes(DateFormat::class) as $attribute) {
            $format = $attribute->newInstance()->format;
        }

        return new self($key, $array, $classes, $type instanceof ReflectionUnionType, $elements, $format, Reading::on($declared));
    }
}

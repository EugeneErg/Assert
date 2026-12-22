<?php

declare(strict_types=1);

namespace EugeneErg\Assert\PHPStan;

use PHPStan\Reflection\AttributeReflection;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Attributes that say a class is read from data: those of Assert, over the class or its property, and others of the config.
 *
 * @internal
 */
final readonly class Marks
{
    /**
     * @param list<string> $attributes
     */
    public function __construct(private array $attributes, private ReflectionProvider $reflection) {}

    /**
     * @param list<string> $properties the names of its properties
     */
    public function areOn(string $class, array $properties): bool
    {
        $reflection = $this->reflection->getClass($class);

        if ($this->isAmong($reflection->getAttributes())) {
            return true;
        }

        foreach ($properties as $property) {
            if ($this->isAmong($reflection->getNativeProperty($property)->getAttributes())) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<AttributeReflection> $attributes
     */
    private function isAmong(array $attributes): bool
    {
        foreach ($attributes as $attribute) {
            foreach ($this->attributes as $mark) {
                if ($this->reflection->hasClass($attribute->getName()) && $this->reflection->getClass($attribute->getName())->is($mark)) {
                    return true;
                }
            }
        }

        return false;
    }
}

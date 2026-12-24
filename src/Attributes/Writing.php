<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use LogicException;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * The method of {@see ToData} that gives the data of an object.
 *
 * @internal
 */
final class Writing
{
    /** @var array<class-string, null|string> the method of each class */
    private static array $classes = [];

    /**
     * The name of the method for a value of the property; null when the object is written as any other.
     *
     * @throws LogicException when there is no such method, or it cannot be called
     */
    public static function of(object $object, ?ReflectionProperty $declared): ?string
    {
        foreach ($declared?->getAttributes(ToData::class) ?? [] as $attribute) {
            $method = $attribute->newInstance()->method;

            return $method !== null && \is_callable([$object, $method])
                ? $method
                : throw new LogicException(\sprintf('#[ToData] of a property names a method of the object: %s has no %s().', $object::class, $method ?? 'such'));
        }

        if (!\array_key_exists($object::class, self::$classes)) {
            self::$classes[$object::class] = self::find($object::class);
        }

        return self::$classes[$object::class];
    }

    /**
     * @param class-string $class
     *
     * @throws LogicException when several methods have the attribute, or the one cannot be called with nothing
     */
    private static function find(string $class): ?string
    {
        $found = array_values(array_filter(
            (new ReflectionClass($class))->getMethods(),
            static fn(ReflectionMethod $method): bool => $method->getAttributes(ToData::class) !== [],
        ));

        foreach ($found as $method) {
            if (\count($found) > 1 || $method->isStatic() || !$method->isPublic() || $method->getNumberOfRequiredParameters() > 0) {
                throw new LogicException(\sprintf('%s::%s() of #[ToData] has to be the only one, public, not static and callable with nothing.', $class, $method->getName()));
            }
        }

        return isset($found[0]) ? $found[0]->getName() : null;
    }
}

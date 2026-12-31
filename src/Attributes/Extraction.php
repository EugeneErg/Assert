<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use BackedEnum;
use DateTimeInterface;
use EugeneErg\Assert\Files;
use EugeneErg\Collections\CollectionShape;
use LogicException;
use ReflectionClass;
use ReflectionProperty;
use Traversable;
use UnitEnum;
use WeakMap;

/**
 * Makes data of an object, those {@see Hydration} would build it of.
 *
 * @internal
 */
final class Extraction
{
    /** @var WeakMap<object, array<array-key, mixed>|false> the data of the objects met, false until they are made */
    private WeakMap $made;

    private function __construct()
    {
        /** @var WeakMap<object, array<array-key, mixed>|false> $made */
        $made = new WeakMap();
        $this->made = $made;
    }

    /**
     * The data of an object, as Assert::hydrate() takes them: its public properties at their keys, an object of
     * a class of yours as its data, a case of an enum as its value (or the name of one with no values), a date in
     * the format of its attribute (RFC 3339 by default), a collection as an array.
     *
     * @return array<array-key, mixed>
     */
    public static function of(object $object): array
    {
        $data = (new self())->plain($object, null);

        return \is_array($data) ? $data : get_object_vars($object);
    }

    /**
     * @param null|ReflectionProperty $declared the property the value is of, for the format of a date
     */
    private function plain(mixed $value, ?ReflectionProperty $declared): mixed
    {
        $method = \is_object($value) ? Writing::of($value, $declared) : null;

        if ($method !== null) {
            return $this->plain($value->{$method}(), null); // @phpstan-ignore method.dynamicName
        }

        if (\is_object($value) && self::isLost($value, $declared)) {
            throw new LogicException(\sprintf('%s is read by a method of #[FromData], and an array is not what it takes: tell by #[ToData] which method writes it.', $value::class));
        }

        return match (true) {
            $value instanceof UnitEnum => $value instanceof BackedEnum ? $value->value : $value->name,
            $value instanceof DateTimeInterface => $value->format(self::format($declared)),
            \is_array($value) => array_map(fn(mixed $element): mixed => $this->plain($element, $declared), $value),
            !\is_object($value) => $value,
            $value instanceof Traversable && class_exists(CollectionShape::class) && CollectionShape::isCollection($value::class) => $this->entries($value, $declared),
            // a file is data as it is: an uploaded file of Symfony or PSR-7 is no class of PHP
            (new ReflectionClass($value))->isInternal() || Files::is($value) => $value,
            default => $this->apart($value),
        };
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws LogicException for an object that holds itself: arrays cannot
     */
    private function apart(object $object): array
    {
        if (!isset($this->made[$object])) {
            $this->made[$object] = false;
            $this->made[$object] = $this->properties($object);
        }

        return $this->made[$object] !== false
            ? $this->made[$object]
            : throw new LogicException(\sprintf('%s holds itself, by its properties or by theirs: no array can be made of it.', $object::class));
    }

    /**
     * Whether the object, written as an array, could not be read back.
     */
    private static function isLost(object $object, ?ReflectionProperty $declared): bool
    {
        $class = $object::class;
        $reading = ($declared === null ? null : Reading::on($declared)) ?? (TypeRules::isBuilt($class) ? null : Reading::of($class));

        return $reading !== null && !$reading->takesArrays();
    }

    /**
     * The elements of a collection at their keys; a key that is a case of an enum, at its value.
     *
     * @param Traversable<mixed, mixed> $collection
     *
     * @return array<array-key, mixed>
     */
    private function entries(Traversable $collection, ?ReflectionProperty $declared): array
    {
        $data = [];

        foreach ($collection as $key => $element) {
            $plain = $this->plain($key, null);

            if (!\is_int($plain) && !\is_string($plain)) {
                throw new LogicException(\sprintf('A key of %s is no key of an array: %s.', $collection::class, get_debug_type($key)));
            }

            $data[$plain] = $this->plain($element, $declared);
        }

        return $data;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function properties(object $object): array
    {
        $keys = ClassRules::keys($object::class);
        // the public properties set, as seen from outside
        $values = get_object_vars($object);
        $data = [];

        foreach ((new ReflectionClass($object::class))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $name = $property->getName();

            if (\array_key_exists($name, $values)) {
                $data[$keys[$name] ?? $name] = $this->plain($values[$name], $property);
            }
        }

        return $data;
    }

    /**
     * The format of a date of a property: its #[DateFormat], #[Date], or RFC 3339.
     */
    private static function format(?ReflectionProperty $declared): string
    {
        foreach ($declared?->getAttributes(DateFormat::class) ?? [] as $attribute) {
            return $attribute->newInstance()->format;
        }

        return $declared?->getAttributes(Date::class) === [] || $declared === null ? DateTimeInterface::RFC3339 : 'Y-m-d';
    }
}

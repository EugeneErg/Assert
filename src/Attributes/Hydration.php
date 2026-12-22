<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use BackedEnum;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Files;
use EugeneErg\Collections\CollectionShape;
use EugeneErg\Collections\Exception\CollectionException;
use EugeneErg\Collections\Hydrator;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\Type;
use EugeneErg\Collections\Type\UnionType;
use Exception;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Traversable;
use UnitEnum;

/**
 * Builds an object of a class from data its attributes have passed: the constructor takes the keys by name,
 * a public property outside it is set after. Within the data, an array becomes the class of its property,
 * a value of a backed enum its case, a date string a date, an array of a collection the collection,
 * and the elements of #[Each(Line::class)] lines.
 *
 * @internal
 */
final class Hydration
{
    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    public static function build(string $class, mixed $data): object
    {
        // the data passed the rules of the class: it is an object of it, or one is built
        return self::value($class, $data); // @phpstan-ignore return.type
    }

    /**
     * The data of an object, as Assert::hydrate() takes them: its public properties at their keys, an object of
     * a class of yours as its data, a case of an enum as its value (or the name of one with no values), a date in
     * the format of its attribute (RFC 3339 by default), a collection as an array.
     *
     * @return array<array-key, mixed>
     */
    public static function extract(object $object): array
    {
        $data = self::plain($object, null);

        return \is_array($data) ? $data : get_object_vars($object);
    }

    /**
     * @param null|ReflectionProperty $declared the property the value is of, for the format of a date
     */
    private static function plain(mixed $value, ?ReflectionProperty $declared): mixed
    {
        return match (true) {
            $value instanceof UnitEnum => $value instanceof BackedEnum ? $value->value : $value->name,
            $value instanceof DateTimeInterface => $value->format(self::format($declared)),
            \is_array($value) => array_map(static fn(mixed $element): mixed => self::plain($element, $declared), $value),
            !\is_object($value) => $value,
            $value instanceof Traversable && class_exists(CollectionShape::class) && CollectionShape::isCollection($value::class) => self::entries($value, $declared),
            // a file is data as it is: an uploaded file of Symfony or PSR-7 is no class of PHP
            (new ReflectionClass($value))->isInternal() || Files::is($value) => $value,
            default => self::properties($value),
        };
    }

    /**
     * The elements of a collection at their keys; a key that is a case of an enum, at its value.
     *
     * @param Traversable<mixed, mixed> $collection
     *
     * @return array<array-key, mixed>
     */
    private static function entries(Traversable $collection, ?ReflectionProperty $declared): array
    {
        $data = [];

        foreach ($collection as $key => $element) {
            $plain = self::plain($key, null);

            if (!\is_int($plain) && !\is_string($plain)) {
                throw new LogicException(\sprintf('A key of %s is no key of an array: %s.', $collection::class, get_debug_type($key)));
            }

            $data[$plain] = self::plain($element, $declared);
        }

        return $data;
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function properties(object $object): array
    {
        $keys = ClassRules::keys($object::class);
        // the public properties set, as seen from outside
        $values = get_object_vars($object);
        $data = [];

        foreach ((new ReflectionClass($object::class))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $name = $property->getName();

            if (\array_key_exists($name, $values)) {
                $data[$keys[$name] ?? $name] = self::plain($values[$name], $property);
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

    /**
     * @param class-string $class
     * @param ?string      $format the format of a date, from #[DateFormat]
     */
    private static function value(string $class, mixed $data, ?string $format = null): mixed
    {
        return match (true) {
            enum_exists($class) => self::case($class, $data),
            // a class of PHP: a date from its string; the rest as it is
            is_a($class, DateTimeInterface::class, true) && \is_string($data) => self::date($class, $data, $format),
            !\is_array($data) || (new ReflectionClass($class))->isInternal() => $data,
            class_exists(CollectionShape::class) && CollectionShape::isCollection($class) => self::collection($class, $data),
            default => self::object($class, $data),
        };
    }

    /**
     * @param class-string            $class
     * @param array<array-key, mixed> $data
     */
    private static function object(string $class, array $data): object
    {
        $reflection = new ReflectionClass($class);
        $keys = ClassRules::keys($class);
        $arguments = [];
        $taken = [];
        $properties = [];

        foreach ($reflection->getProperties() as $property) {
            $properties[$property->getName()] = $property;
        }

        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $name = $parameter->getName();
            $key = $keys[$name] ?? $name;
            $taken[] = $name;

            if ($parameter->isVariadic()) {
                throw new LogicException(\sprintf('%s::__construct() takes ...$%s: no key of the data stands for the rest of the arguments.', $class, $name));
            }

            if (\array_key_exists($key, $data)) {
                // a promoted parameter: the attributes are the property's
                $arguments[$name] = self::typed($data[$key], $parameter->getType(), $properties[$name] ?? $parameter, $class);
            }
        }

        // named arguments: the keys of the constructor
        $object = new $class(...$arguments);

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $name = $property->getName();
            $key = $keys[$name] ?? $name;

            // a readonly property is the constructor's to set
            if (!\in_array($name, $taken, true) && !$property->isStatic() && !$property->isReadOnly() && \array_key_exists($key, $data)) {
                $property->setValue($object, self::typed($data[$key], $property->getType(), $property, $class));
            }
        }

        return $object;
    }

    /**
     * A value for a type: an array becomes a class of the type, unless the type takes an array: then the elements
     * of #[Each(X::class)] become X.
     *
     * @param class-string $self the class built, for "self" and "static"
     */
    private static function typed(mixed $value, ?ReflectionType $type, ReflectionParameter|ReflectionProperty $declared, string $self): mixed
    {
        $members = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];
        $array = false;
        $classes = [];
        foreach ($members as $member) {
            $name = $member instanceof ReflectionNamedType ? $member->getName() : 'mixed';
            $array = $array || $name === 'array' || $name === 'iterable';

            if ($member instanceof ReflectionNamedType && !$member->isBuiltin()) {
                /** @var class-string $class a class the type names */
                $class = $name === 'self' ? ($declared->getDeclaringClass() ?? new ReflectionClass($self))->getName() : $name;
                $classes[] = $class;
            }
        }

        if (\is_array($value) && $array) {
            foreach ($declared->getAttributes(Each::class) as $attribute) {
                return self::elements($value, $attribute->newInstance()->rules);
            }

            return $value;
        }

        $format = null;

        foreach ($declared->getAttributes(DateFormat::class) as $attribute) {
            $format = $attribute->newInstance()->format;
        }

        return self::among($classes, $value, !$type instanceof ReflectionUnionType, $format);
    }

    /**
     * A value for one of the classes of a type: of several, the first whose rule it passes and that makes something
     * of it.
     *
     * @param list<class-string> $classes
     * @param bool               $only    the class is all of the type, and the value is known to pass its rule
     * @param ?string            $format  of a date: the attribute has checked the string by it
     */
    private static function among(array $classes, mixed $value, bool $only, ?string $format = null): mixed
    {
        foreach ($classes as $class) {
            if ($only || TypeRules::ofClass(Assert::value(), $class, $format !== null)?->validate($value) === true) {
                $built = self::value($class, $value, $format);

                if ($built !== $value) {
                    return $built;
                }
            }
        }

        return $value;
    }

    /**
     * An element of a collection by the type it declares.
     */
    private static function element(mixed $element, Type $type): mixed
    {
        $classes = [];

        foreach ($type instanceof UnionType ? $type->types : [$type] as $member) {
            if ($member instanceof InstanceOfType) {
                $classes[] = $member->class;
            }
        }

        return self::among($classes, $element, !$type instanceof UnionType);
    }

    /**
     * The elements by the rules of Each: a class builds them, an Each inside goes deeper.
     *
     * @param array<array-key, mixed>       $value
     * @param list<class-string|Constraint> $rules
     *
     * @return array<array-key, mixed>
     */
    private static function elements(array $value, array $rules): array
    {
        foreach ($rules as $rule) {
            if (\is_string($rule)) {
                return array_map(static fn(mixed $element): mixed => self::value($rule, $element), $value);
            }

            if ($rule instanceof Each) {
                return array_map(static fn(mixed $element): mixed => \is_array($element) ? self::elements($element, $rule->rules) : $element, $value);
            }
        }

        return $value;
    }

    /**
     * The case of a backed enum whose value the data is, strictly; the data itself when none is.
     *
     * @param class-string<UnitEnum> $class
     */
    private static function case(string $class, mixed $data): mixed
    {
        foreach ($class::cases() as $case) {
            // a value, or the name of a case of an enum with no values
            if (($case instanceof BackedEnum ? $case->value : $case->name) === $data) {
                return $case;
            }
        }

        return $data;
    }

    /**
     * A collection of eugeneerg/collections from an array, its elements built too.
     *
     * @param class-string            $class
     * @param array<array-key, mixed> $data
     *
     * @throws LogicException when the data did not pass the rules of the collection
     */
    private static function collection(string $class, array $data): object
    {
        try {
            return Hydrator::hydrate(
                $class, // @phpstan-ignore argument.type (a collection, as CollectionShape told)
                $data,
                self::element(...),
            );
        } catch (CollectionException $exception) {
            throw new LogicException(\sprintf('The data did not pass the rules of %s: %s', $class, $exception->getMessage()), previous: $exception);
        }
    }

    /**
     * A date from a string: in its format, or one PHP reads; an interface is DateTimeImmutable.
     *
     * @param class-string<DateTimeInterface> $class
     *
     * @throws LogicException when the string is not a date
     */
    private static function date(string $class, string $data, ?string $format): DateTimeInterface
    {
        /** @var class-string<DateTime|DateTimeImmutable> $class a class of PHP or a child of one */
        $class = (new ReflectionClass($class))->isInterface() ? DateTimeImmutable::class : $class;

        try {
            $date = $format === null ? new $class($data) : $class::createFromFormat('!' . $format, $data);
        } catch (Exception) {
            $date = false;
        }

        return $date !== false ? $date : throw new LogicException(\sprintf('"%s" is not a date the rules let pass.', $data));
    }
}

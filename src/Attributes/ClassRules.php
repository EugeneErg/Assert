<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use BackedEnum;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Expressions\Ref;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use UnitEnum;

/**
 * Reads the rules of a class from its public properties: their types and their attributes; and their defaults.
 *
 * @internal
 */
final class ClassRules
{
    /** the types of PHP as Assert::type() names them */
    private const array TYPES = [
        'string' => 'string',
        'int' => 'int',
        // a number in JSON: 1 is a float too
        'float' => 'int|float',
        'bool' => 'bool',
        'true' => 'bool',
        'false' => 'bool',
        'array' => 'array',
        'iterable' => 'iterable',
        'object' => 'object',
    ];

    /** @var array<class-string, array{?Rule, array<string, mixed>}> */
    private static array $classes = [];

    /**
     * The rules of the class, read once; null for a class without public properties.
     *
     * @param class-string $class
     */
    public static function of(string $class): ?Rule
    {
        return self::read($class)[0];
    }

    /**
     * The defaults of the properties: what an array of them lacks, the object would have.
     *
     * @param class-string $class
     *
     * @return array<string, mixed>
     */
    public static function defaults(string $class): array
    {
        return self::read($class)[1];
    }

    /**
     * @param class-string $class
     *
     * @return array{?Rule, array<string, mixed>}
     */
    private static function read(string $class): array
    {
        return self::$classes[$class] ??= self::reflect($class);
    }

    /**
     * @param class-string $class
     *
     * @return array{?Rule, array<string, mixed>}
     */
    private static function reflect(string $class): array
    {
        $reflection = new ReflectionClass($class);
        $parameters = [];

        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $parameters[$parameter->getName()] = $parameter;
        }

        $rules = [];
        $defaults = [];

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic()) {
                continue;
            }

            $name = $property->getName();
            $parameter = $property->isPromoted() ? $parameters[$name] ?? null : null;

            if ($parameter?->isDefaultValueAvailable() === true) {
                try {
                    $defaults[$name] = $parameter->getDefaultValue();
                } catch (ReflectionException) {
                    // it is available
                }
            } elseif ($property->hasDefaultValue()) {
                $defaults[$name] = $property->getDefaultValue();
            }

            $rules[] = self::property($property);
        }

        return [$rules === [] ? null : Assert::all(...$rules), $defaults];
    }

    private static function property(ReflectionProperty $property): Rule
    {
        $subject = Assert::ref($property->getName());
        $type = $property->getType();
        $rules = [];
        $typeRule = $type === null ? null : self::type($type, $subject, $property->getDeclaringClass()->getName());

        if ($typeRule !== null) {
            $rules[] = $typeRule;
        }

        foreach ($property->getAttributes(Constraint::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
            $rules[] = $attribute->newInstance()->rule($subject);
        }

        // a missing key is told so, not that null has a wrong type; then null may pass the rest
        $exists = Assert::exists($subject);

        if ($rules === []) {
            return $exists;
        }

        $chain = Assert::key($property->getName());
        $chain = $type !== null && $type->allowsNull() && (string) $type !== 'mixed' ? $chain->nullable() : $chain;

        foreach ($rules as $rule) {
            $chain = $chain->rule($rule);
        }

        return new Sequence($exists, $chain);
    }

    /**
     * @param class-string $self the class the property is declared in, for "self"
     */
    private static function type(ReflectionType $type, Ref $subject, string $self): ?Rule
    {
        if ($type instanceof ReflectionUnionType) {
            $names = [];

            foreach ($type->getTypes() as $member) {
                $name = $member instanceof ReflectionNamedType ? $member->getName() : '';

                if ($name !== 'null') {
                    // a class among the types: an array may stand for it, so the type is not checked
                    $names[] = self::TYPES[$name] ?? null;
                }
            }

            return \in_array(null, $names, true) ? null : Assert::type($subject, implode('|', array_unique(explode('|', implode('|', $names)))));
        }

        $name = $type instanceof ReflectionNamedType ? $type->getName() : 'mixed';

        if (isset(self::TYPES[$name])) {
            return Assert::type($subject, self::TYPES[$name]);
        }

        $class = $name === 'self' || $name === 'static' ? $self : $name;

        return match (true) {
            !class_exists($class) && !interface_exists($class) => null,
            enum_exists($class) => self::enum($subject, $class),
            // a class of PHP (DateTimeImmutable) comes as a string: its own attributes check it
            (new ReflectionClass($class))->isInternal() => null,
            default => new Nested($subject, $class),
        };
    }

    /**
     * A case of the enum; for a backed enum, also the value of a case.
     *
     * @param class-string<UnitEnum> $enum
     */
    private static function enum(Ref $subject, string $enum): Rule
    {
        $instance = Assert::instanceOf($subject, $enum);

        if (!is_subclass_of($enum, BackedEnum::class)) {
            return $instance;
        }

        // an object is the case itself, anything else its value
        return Assert::when(
            Assert::isObject($subject),
            $instance,
            Assert::in($subject, array_map(static fn(BackedEnum $case): int|string => $case->value, $enum::cases())),
        );
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use BackedEnum;
use UnitEnum;
use DateTimeInterface;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Keys as KeysRule;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Collections\CollectionShape;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\Type;
use EugeneErg\Collections\Type\UnionType;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;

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

    /** @var array<class-string, array{?Rule, array<array-key, mixed>, ?KeysRule}> */
    private static array $classes = [];

    /** @var array<class-string, array<string, int|string>> the keys of the properties of each class */
    private static array $keys = [];

    /** @var list<array<string, int|string>> the keys of the classes whose attributes are read, the last one now */
    private static array $reading = [];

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
     * The rule about an element #[Each] names the class of: an enum and a date are what they are in a property,
     * any other class is its attributes.
     *
     * @param class-string $class
     */
    public static function ofElement(string $class): Rule
    {
        $subject = Assert::value();

        return match (true) {
            enum_exists($class) => self::enum($subject, $class),
            is_a($class, DateTimeInterface::class, true) => self::date($subject, $class),
            default => new Nested($subject, $class),
        };
    }

    /**
     * The defaults of the properties, by their keys in the data: what an array of them lacks, the object would have.
     *
     * @param class-string $class
     *
     * @return array<array-key, mixed>
     */
    public static function defaults(string $class): array
    {
        return self::read($class)[1];
    }

    /**
     * The keys an array of the class may hold, when #[Keys(extra: false)] forbids others; null when it may hold any.
     * Not for an object: it holds the properties it has, those of a child class too.
     *
     * @param class-string $class
     */
    public static function closed(string $class): ?KeysRule
    {
        return self::read($class)[2];
    }

    /**
     * @param class-string $class
     *
     * @return array{?Rule, array<array-key, mixed>, ?KeysRule}
     */
    private static function read(string $class): array
    {
        return self::$classes[$class] ??= self::reflect($class);
    }

    /**
     * The keys of the data the public properties of a class, and the parameters of its constructor, stand at, by
     * name: #[From] on it, the case of #[Keys] on the class, or the name itself.
     *
     * @param class-string $class
     *
     * @return array<string, int|string>
     */
    public static function keys(string $class): array
    {
        if (isset(self::$keys[$class])) {
            return self::$keys[$class];
        }

        $reflection = new ReflectionClass($class);
        $case = null;

        foreach ($reflection->getAttributes(Keys::class) as $attribute) {
            $case = $attribute->newInstance()->case;
        }

        $keys = [];

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic()) {
                continue;
            }

            $name = $property->getName();
            $key = $case?->of($name) ?? $name;

            foreach ($property->getAttributes(From::class) as $attribute) {
                $key = $attribute->newInstance()->key;
            }

            $keys[$name] = $key;
        }

        // a parameter of the constructor that is no property: its key too, for Assert::hydrate()
        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $name = $parameter->getName();

            if (!isset($keys[$name])) {
                $key = $case?->of($name) ?? $name;

                foreach ($parameter->getAttributes(From::class) as $attribute) {
                    $key = $attribute->newInstance()->key;
                }

                $keys[$name] = $key;
            }
        }

        return self::$keys[$class] = $keys;
    }

    /**
     * The key of a property of the class whose attributes are read now; a name of no property as it is.
     */
    public static function keyOf(int|string $name): int|string
    {
        $keys = self::$reading[\count(self::$reading) - 1] ?? [];

        return \is_string($name) ? $keys[$name] ?? $name : $name;
    }

    /**
     * @param class-string $class
     *
     * @return array{?Rule, array<array-key, mixed>, ?KeysRule}
     */
    private static function reflect(string $class): array
    {
        // eugeneerg/collections, when it is installed: the type of the elements is in a constant, not in a property
        if (class_exists(CollectionShape::class) && CollectionShape::isCollection($class)) {
            return [self::collection($class), [], null];
        }

        $reflection = new ReflectionClass($class);
        $parameters = [];

        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $parameters[$parameter->getName()] = $parameter;
        }

        $rules = [];
        $defaults = [];
        $keys = self::keys($class);
        // a Field of an attribute names a property: it reads the key of it
        self::$reading[] = $keys;

        try {
            foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
                if ($property->isStatic()) {
                    continue;
                }

                $name = $property->getName();
                $key = $keys[$name] ?? $name;
                $parameter = $property->isPromoted() ? $parameters[$name] ?? null : null;

                if ($parameter?->isDefaultValueAvailable() === true) {
                    try {
                        $defaults[$key] = $parameter->getDefaultValue();
                    } catch (ReflectionException) {
                        // it is available
                    }
                } elseif ($property->hasDefaultValue()) {
                    $defaults[$key] = $property->getDefaultValue();
                }

                $rules[] = self::property($property, $key);
            }
        } finally {
            array_pop(self::$reading);
        }

        $closed = null;

        foreach ($reflection->getAttributes(Keys::class) as $attribute) {
            // a key that is missing is told by the rule of its property
            $closed = $attribute->newInstance()->extra ? null : Assert::keys(Assert::value(), optional: array_values($keys));
        }

        return [$rules === [] ? null : Assert::all(...$rules), $defaults, $closed];
    }

    private static function property(ReflectionProperty $property, int|string $key): Rule
    {
        $subject = Assert::ref($key);
        $type = $property->getType();
        $rules = [];
        // a date in a format of its own: the attribute checks the string, the type only that it is one
        $dated = $property->getAttributes(DateFormat::class) !== [] || $property->getAttributes(Date::class) !== [] || $property->getAttributes(DateTime::class) !== [];
        $typeRule = $type === null ? null : self::type($type, $subject, $property->getDeclaringClass()->getName(), $dated);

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

        $chain = Assert::key($key);
        $chain = $type !== null && $type->allowsNull() && (string) $type !== 'mixed' ? $chain->nullable() : $chain;

        foreach ($rules as $rule) {
            $chain = $chain->rule($rule);
        }

        return new Sequence($exists, $chain);
    }

    /**
     * @param class-string $self  the class the property is declared in, for "self"
     * @param bool         $dated an attribute checks the date in a string
     */
    private static function type(ReflectionType $type, Ref $subject, string $self, bool $dated): ?Rule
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

        return self::class($subject, $name === 'self' || $name === 'static' ? $self : $name, $dated);
    }

    private static function class(Ref $subject, string $class, bool $dated = false): ?Rule
    {
        return match (true) {
            !class_exists($class) && !interface_exists($class) => null,
            enum_exists($class) => self::enum($subject, $class),
            is_a($class, DateTimeInterface::class, true) => self::date($subject, $class, $dated),
            // a class of PHP (SplFileInfo) or one nothing is built of (an interface) comes as the object itself
            !self::buildable($class) => Assert::instanceOf($subject, $class),
            default => new Nested($subject, $class),
        };
    }

    /**
     * A date comes as an object or a string of JSON Schema's date-time or date, unless an attribute tells its format.
     *
     * @param class-string $class
     */
    private static function date(Ref $subject, string $class, bool $dated = false): Rule
    {
        return Assert::when(
            Assert::isObject($subject),
            Assert::instanceOf($subject, $class),
            $dated ? Assert::isString($subject) : new Sequence(Assert::isString($subject), Assert::any(Assert::dateTime($subject), Assert::date($subject))),
        );
    }

    /**
     * Whether hydrate() builds an object of the class from an array: a class of yours that is not abstract.
     *
     * @param class-string $class
     */
    private static function buildable(string $class): bool
    {
        $reflection = new ReflectionClass($class);

        return !$reflection->isInternal() && $reflection->isInstantiable();
    }

    /**
     * The elements of a collection of eugeneerg/collections, in an array it is built from; the object itself
     * checked its elements when it was built. Null when no element is checked.
     *
     * @param class-string $class
     */
    private static function collection(string $class): ?Rule
    {
        $shape = CollectionShape::of($class);
        $subject = Assert::value();
        $rules = [];

        if ($shape->keyType !== null) {
            $key = self::element($shape->keyType, true);

            if ($key !== null) {
                $rules[] = Assert::eachKey($subject, $key);
            }
        }

        $value = self::element($shape->valueType, false);

        if ($value !== null) {
            $rules[] = Assert::each($subject, $value);
        }

        return $rules === [] ? null : Assert::when(Assert::isArray($subject), Assert::all(...$rules));
    }

    /**
     * The rule of an element (or a key) of a collection by its type; null when nothing is checked.
     * The collection checks types strictly: 1 is not a float there.
     */
    private static function element(Type $type, bool $key): ?Rule
    {
        $subject = Assert::value();

        if ($type instanceof UnionType) {
            return self::union($type->types, $key);
        }

        return match (true) {
            $type === BuiltinType::Mixed => null,
            $type instanceof BuiltinType => Assert::type($subject, $type->value),
            // a key is never an object: a class there is what a key is turned into
            $type instanceof InstanceOfType => $key && !enum_exists($type->class) ? null : self::class($subject, $type->class),
            default => Assert::callback($subject, $type->accepts(...), 'be ' . $type->describe()),
        };
    }

    /**
     * @param array<Type> $types
     */
    private static function union(array $types, bool $key): ?Rule
    {
        $builtins = [];
        $rules = [];

        foreach ($types as $type) {
            if ($type instanceof BuiltinType && $type !== BuiltinType::Mixed) {
                $builtins[] = $type->value;

                continue;
            }

            $rule = self::element($type, $key);

            if ($rule === null) {
                // a member checked by nothing lets anything pass
                return null;
            }

            $rules[] = $rule;
        }

        $subject = Assert::value();

        if ($rules === []) {
            return Assert::type($subject, implode('|', $builtins));
        }

        // null before the rest: then a class tells what of it is wrong, not that null was expected
        $nullable = \in_array('null', $builtins, true);
        $builtins = array_diff($builtins, ['null']);
        $rest = [...($builtins === [] ? [] : [Assert::type($subject, implode('|', $builtins))]), ...$rules];
        $rule = \count($rest) === 1 ? $rest[0] : Assert::any(...$rest);

        return $nullable ? Chain::of($subject)->nullable()->rule($rule) : $rule;
    }

    /**
     * A case of the enum; for a backed enum, also the value of a case.
     *
     * @param class-string<UnitEnum> $enum
     */
    private static function enum(Ref $subject, string $enum): Rule
    {
        // an object is the case itself, anything else its value, or the name of a case of an enum with no values
        return Assert::when(
            Assert::isObject($subject),
            Assert::instanceOf($subject, $enum),
            Assert::in($subject, array_map(
                static fn(UnitEnum $case): int|string => $case instanceof BackedEnum ? $case->value : $case->name,
                $enum::cases(),
            )),
        );
    }
}

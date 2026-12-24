<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use BackedEnum;
use DateTimeInterface;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Collections\CollectionShape;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\Type;
use EugeneErg\Collections\Type\UnionType;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use UnitEnum;

/**
 * The rule a type of PHP is: what data {@see Hydration} can make a value of the type from.
 *
 * @internal
 */
final class TypeRules
{
    /** the types of PHP as Assert::type() names them */
    private const array TYPES = [
        'string' => 'string',
        'int' => 'int',
        // a number in JSON: 1 is a float too
        'float' => 'int|float',
        'bool' => 'bool',
        'null' => 'null',
        'array' => 'array',
        'iterable' => 'iterable',
        'object' => 'object',
        'callable' => 'callable',
    ];

    /**
     * Null when the type lets anything pass.
     *
     * @param class-string $self  the class the type is declared in, for "self"
     * @param bool         $dated an attribute checks the date in a string
     */
    public static function ofType(ReflectionType $type, Ref $subject, string $self, bool $dated): ?Rule
    {
        if ($type instanceof ReflectionUnionType) {
            return self::ofUnion($type, $subject, $self, $dated);
        }

        if ($type instanceof ReflectionIntersectionType) {
            // nothing is built of data for it: it comes as the object itself
            return Assert::all(...array_map(static fn(ReflectionType $member): Rule => Assert::type($subject, (string) $member), $type->getTypes()));
        }

        $name = $type instanceof ReflectionNamedType ? $type->getName() : 'mixed';

        return match (true) {
            isset(self::TYPES[$name]) => Assert::type($subject, self::TYPES[$name]),
            $name === 'true', $name === 'false' => Assert::equal($subject, $name === 'true'),
            $name === 'self' => self::ofClass($subject, $self, $dated),
            default => self::ofClass($subject, $name, $dated),
        };
    }

    /**
     * @param class-string $self
     */
    private static function ofUnion(ReflectionUnionType $type, Ref $subject, string $self, bool $dated): ?Rule
    {
        $builtins = [];
        $rules = [];
        // null is let through by the chain of the property
        $members = array_filter($type->getTypes(), static fn(ReflectionType $member): bool => (string) $member !== 'null');
        $names = array_map(strval(...), $members);

        foreach ($members as $member) {
            $name = (string) $member;

            if (isset(self::TYPES[$name])) {
                $builtins[] = self::TYPES[$name];

                continue;
            }

            if (is_a($name, DateTimeInterface::class, true) && \in_array('string', $names, true)) {
                // any string passes, so one that is no date is no mistake
                $builtins[] = $name;

                continue;
            }

            $rule = self::ofType($member, $subject, $self, $dated);

            if ($rule === null) {
                return null;
            }

            $rules[] = $rule;
        }

        if ($builtins !== []) {
            array_unshift($rules, Assert::type($subject, implode('|', array_unique(explode('|', implode('|', $builtins))))));
        }

        return \count($rules) === 1 ? $rules[0] : Assert::any(...$rules);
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
        $reading = Reading::of($class);

        return match (true) {
            $reading !== null => self::read($subject, $class, $reading),
            enum_exists($class) => self::enum($subject, $class),
            is_a($class, DateTimeInterface::class, true) => self::date($subject, $class),
            default => new Nested($subject, $class),
        };
    }

    public static function ofClass(Ref $subject, string $class, bool $dated = false): ?Rule
    {
        $reading = Reading::of($class);

        return match (true) {
            !class_exists($class) && !interface_exists($class) => null,
            $reading !== null => self::read($subject, $class, $reading),
            enum_exists($class) => self::enum($subject, $class),
            is_a($class, DateTimeInterface::class, true) => self::date($subject, $class, $dated),
            // a class of PHP (SplFileInfo) or one nothing is built of (an interface) comes as the object itself
            !self::isBuilt($class) => Assert::instanceOf($subject, $class),
            default => new Nested($subject, $class),
        };
    }

    /**
     * A class with a method of #[FromData]: an array is for its constructor, if it is open, any other value for the method.
     *
     * @param class-string $class
     */
    private static function read(Ref $subject, string $class, Reading $reading): Rule
    {
        return self::isBuilt($class)
            ? Assert::when(Assert::type($subject, 'array|object'), new Nested($subject, $class), $reading->rule($subject))
            : Assert::when(Assert::isObject($subject), Assert::instanceOf($subject, $class), $reading->rule($subject));
    }

    /**
     * Whether a value of the type may be a date that is made already.
     */
    public static function isOfDate(?ReflectionType $type): bool
    {
        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];

        return array_filter($types, static fn(?ReflectionType $member): bool => $member instanceof ReflectionNamedType && is_a($member->getName(), DateTimeInterface::class, true)) !== [];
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
    public static function isBuilt(string $class): bool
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
    public static function ofCollection(string $class): ?Rule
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
            return self::ofMembers($type->types, $key);
        }

        return match (true) {
            $type === BuiltinType::Mixed => null,
            $type instanceof BuiltinType => Assert::type($subject, $type->value),
            // a key is never an object: a class there is what a key is turned into
            $type instanceof InstanceOfType => $key && !enum_exists($type->class) ? null : self::ofClass($subject, $type->class),
            default => Assert::callback($subject, $type->accepts(...), 'be ' . $type->describe()),
        };
    }

    /**
     * @param array<Type> $types
     */
    private static function ofMembers(array $types, bool $key): ?Rule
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

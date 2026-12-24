<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Collections\CollectionShape;
use DateTimeInterface;
use EugeneErg\Collections\Type\Type;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionException;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionType;

/**
 * Reads the rules of a class: of an object of it, by the types and the attributes of its public properties, and of an
 * array Assert::hydrate() makes one from, by what the constructor takes; and the defaults of an array.
 *
 * @internal
 */
final class ClassRules
{
    /** the attributes that tell the format of a date */
    private const array DATES = [DateFormat::class, Date::class, DateTime::class];

    /** @var array<class-string, array{?Rule, ?Rule}> */
    private static array $classes = [];

    /** @var array<class-string, array<array-key, mixed>> */
    private static array $defaults = [];

    /** @var array<class-string, array<string, int|string>> the keys of the properties of each class */
    private static array $keys = [];

    /** @var list<array<string, int|string>> the keys of the classes whose attributes are read, the last one now */
    private static array $reading = [];

    /**
     * The rules of an object of the class, read once; null for a class without public properties.
     *
     * @param class-string $class
     */
    public static function of(string $class): ?Rule
    {
        return self::read($class)[0];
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
        return self::$defaults[$class] ??= self::defaultsOf($class);
    }

    /**
     * The rules of an array an object of the class is made from; null when there are none. The same as those of
     * an object, unless the constructor takes what no public property shows, #[Keys(extra: false)] forbids others, or a property
     * stands in the data at another key: an object has it by its name.
     *
     * @param class-string $class
     */
    public static function ofArray(string $class): ?Rule
    {
        return self::read($class)[1];
    }

    /**
     * @param class-string $class
     *
     * @return array{?Rule, ?Rule}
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
     * @return array{?Rule, ?Rule}
     */
    private static function reflect(string $class): array
    {
        // eugeneerg/collections, when it is installed: the type of the elements is in a constant, not in a property
        if (class_exists(CollectionShape::class) && CollectionShape::isCollection($class)) {
            $rule = TypeRules::ofCollection($class);

            return [$rule, $rule];
        }

        $reflection = new ReflectionClass($class);
        $keys = self::keys($class);
        [$object, $array] = self::fields($reflection, $keys);

        if (array_filter($keys, static fn(int|string $key, string $name): bool => $key !== $name, ARRAY_FILTER_USE_BOTH) !== []) {
            // the keys are of the data: an object has its properties by their names
            [$object] = self::fields($reflection, []);
        }

        foreach ($reflection->getAttributes(Keys::class) as $attribute) {
            if (!$attribute->newInstance()->extra) {
                // a key that is missing is told by the rule of its field
                $array[] = Assert::keys(Assert::value(), optional: array_values($keys));
            }
        }

        $rule = self::every($object);

        return [$rule, $array === $object ? $rule : self::every($array)];
    }

    /**
     * @param list<Rule> $rules
     */
    private static function every(array $rules): ?Rule
    {
        return $rules === [] ? null : Assert::all(...$rules);
    }

    /**
     * The rules of the fields of an object and of an array.
     *
     * @param ReflectionClass<object>   $class
     * @param array<string, int|string> $keys  what is read for a property, by its name; the name itself when it is not there
     *
     * @return array{list<Rule>, list<Rule>}
     */
    private static function fields(ReflectionClass $class, array $keys): array
    {
        // a Field of an attribute names a property: it reads the key of it
        self::$reading[] = $keys;

        try {
            return self::rules($class, $keys);
        } finally {
            array_pop(self::$reading);
        }
    }

    /**
     * @param ReflectionClass<object>   $class
     * @param array<string, int|string> $keys
     *
     * @return array{list<Rule>, list<Rule>}
     */
    private static function rules(ReflectionClass $class, array $keys): array
    {
        $parameters = [];

        foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
            $parameters[$parameter->getName()] = $parameter;
        }

        $properties = [];
        $object = [];
        $array = [];

        foreach ($class->getProperties() as $property) {
            $name = $property->getName();
            $properties[$name] = $property;

            if (!$property->isPublic() || $property->isStatic()) {
                continue;
            }

            $key = $keys[$name] ?? $name;
            $parameter = $parameters[$name] ?? null;
            unset($parameters[$name]);
            $rule = self::field($class, $key, $property->getType(), $property);
            $object[] = $rule;
            $array[] = match (true) {
                // the constructor fills it: an array may tell it, as one of extract() does, and need not
                $parameter === null => $class->getConstructor() !== null && $class->isInstantiable() ? self::field($class, $key, $property->getType(), $property, false) : $rule,
                $parameter->isPromoted() => $rule,
                (string) $parameter->getType() === (string) $property->getType() && $parameter->getAttributes() === [] => $rule,
                default => self::field($class, $key, $parameter->getType(), self::declared($parameter, $property)),
            };
        }

        // what the constructor takes and no public property shows
        foreach ($parameters as $name => $parameter) {
            $key = $keys[$name] ?? $name;
            $array[] = self::field($class, $key, $parameter->getType(), self::declared($parameter, $properties[$name] ?? null));
        }

        return [$object, $array];
    }

    /**
     * @param class-string $class
     * @param ?object      $unseen what stands for a default that makes an object, "new Clock()"; null to make it
     *
     * @return array<array-key, mixed>
     */
    public static function defaultsOf(string $class, ?object $unseen = null): array
    {
        // a collection is made of its elements alone
        if (class_exists(CollectionShape::class) && CollectionShape::isCollection($class)) {
            return [];
        }

        $reflection = new ReflectionClass($class);
        $keys = self::keys($class);
        $defaults = [];
        $parameters = [];

        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $name = $parameter->getName();
            $parameters[$name] = $parameter;

            if (!$parameter->isDefaultValueAvailable()) {
                continue;
            }

            try {
                $defaults[$keys[$name] ?? $name] = $unseen !== null && self::makes($parameter) ? $unseen : $parameter->getDefaultValue();
            } catch (ReflectionException) {
                continue; // it is available
            }
        }

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $name = $property->getName();

            if (!isset($parameters[$name]) && !$property->isStatic() && $property->hasDefaultValue()) {
                $defaults[$keys[$name] ?? $name] = $property->getDefaultValue();
            }
        }

        return $defaults;
    }

    /**
     * Whether the default of the parameter makes an object: PHP writes the class of a "new" in full.
     */
    private static function makes(ReflectionParameter $parameter): bool
    {
        $code = preg_replace("/'(?:[^'\\\\]|\\\\.)*'/s", "''", (string) $parameter);

        return str_contains((string) $code, 'new \\');
    }

    /**
     * What has the attributes about a value of the constructor: its parameter, or the property of the same name when
     * the parameter has none.
     */
    public static function declared(ReflectionParameter $parameter, ?ReflectionProperty $property): ReflectionParameter|ReflectionProperty
    {
        // of a promoted one they are the property's: an attribute may be for properties only
        return $property === null || (!$parameter->isPromoted() && $parameter->getAttributes() !== []) ? $parameter : $property;
    }

    /**
     * The rules a parameter of a method, or a property, has about its value: of its type, then of its attributes.
     *
     * @param class-string $self the class read, for "self" of a parameter with no class
     *
     * @return list<Rule>
     */
    public static function about(ReflectionParameter|ReflectionProperty $declared, Ref $subject, ?ReflectionType $type, string $self): array
    {
        $rules = [];
        // a date in a format of its own: the attribute checks the string, the type only that it is one
        $dated = array_filter(self::DATES, static fn(string $attribute): bool => $declared->getAttributes($attribute) !== []) !== [];
        $typeRule = $type === null ? null : TypeRules::ofType($type, $subject, ($declared->getDeclaringClass() ?? new ReflectionClass($self))->getName(), $dated);
        $reading = Reading::on($declared);

        if ($reading !== null) {
            $object = $typeRule ?? Assert::instanceOf($subject, $reading->class);
            $rules[] = Assert::when(Assert::isObject($subject), $object, $reading->rule($subject));
        } elseif ($typeRule !== null) {
            $rules[] = $typeRule;
        }

        // what asks elsewhere goes last, wherever its attribute stands: asked of a value that holds otherwise
        $asking = [];

        foreach ($declared->getAttributes(Constraint::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
            if ($attribute->getName() === FromData::class) {
                continue;
            }

            $rule = $attribute->newInstance()->rule($subject);

            if (\in_array($attribute->getName(), self::DATES, true) && TypeRules::isOfDate($type)) {
                // the format is of a string: a date that is made already has none. As the rule of the type says it, for the bridges
                $rule = Assert::when(Assert::isObject($subject), Assert::instanceOf($subject, DateTimeInterface::class), $rule);
            } elseif ($reading !== null) {
                // about the value in the data: what is read already is no such value
                $rule = Assert::when(Assert::isObject($subject), Assert::isObject($subject), $rule);
            }

            if (Questions::in($rule)->asked()) {
                $asking[] = $rule;
            } else {
                $rules[] = $rule;
            }
        }

        if ($asking !== []) {
            // of several each is asked: all of them are the last
            $rules[] = Assert::all(...$asking);
        }

        return $rules;
    }

    /**
     * @param ReflectionClass<object> $class
     */
    private static function field(ReflectionClass $class, int|string $key, ?ReflectionType $type, ReflectionParameter|ReflectionProperty $declared, bool $required = true): Rule
    {
        $rules = self::about($declared, Assert::ref($key), $type, $class->getName());

        // a missing key is told so, not that null has a wrong type; then null may pass the rest
        $exists = Assert::exists(Assert::ref($key));

        if ($rules === [] && $required) {
            return $exists;
        }

        $chain = Assert::key($key);
        $chain = $required ? $chain : $chain->optional();
        $chain = $type !== null && $type->allowsNull() && (string) $type !== 'mixed' ? $chain->nullable() : $chain;

        foreach ($rules as $rule) {
            $chain = $chain->rule($rule);
        }

        return $required ? new Sequence($exists, $chain) : $chain;
    }
}

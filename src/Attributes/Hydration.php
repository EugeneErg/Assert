<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use BackedEnum;
use Closure;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Rule;
use EugeneErg\Collections\CollectionShape;
use EugeneErg\Collections\Exception\CollectionException;
use EugeneErg\Collections\Hydrator;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\Type;
use EugeneErg\Collections\Type\UnionType;
use Exception;
use LogicException;
use ReflectionClass;
use ReflectionParameter;
use UnitEnum;

/**
 * Builds an object of a class from data its attributes have passed: the constructor takes the keys by name,
 * and nothing is set after it. Within the data, an array becomes the class of its property,
 * a value of a backed enum its case, a date string a date, an array of a collection the collection,
 * and the elements of #[Each(Line::class)] lines.
 *
 * @internal
 */
final class Hydration
{
    /**
     * @param Once     $once     what the methods of #[FromData] have answered to the check of the data
     * @param Findings $findings which class of a union each value is of, by its place: told once, with all that is inside
     */
    private function __construct(private readonly Once $once = new Once(), private readonly Findings $findings = new Findings()) {}

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    public static function build(string $class, mixed $data, Once $once): object
    {
        // the data passed the rules of the class: it is an object of it, or one is built
        return (new self($once))->value($class, $data, []); // @phpstan-ignore return.type
    }

    /**
     * What data have to pass to become an object of the class.
     *
     * @param class-string $class
     */
    public static function rule(string $class): Rule
    {
        return Reading::of($class) === null ? Assert::attributes($class) : TypeRules::ofElement($class);
    }

    /**
     * A value of the data for a parameter of a method.
     */
    public static function argument(mixed $value, ReflectionParameter $parameter): mixed
    {
        return (new self())->typed($value, Target::of($parameter->getName(), $parameter->getType(), $parameter, self::class), []);
    }

    /**
     * @param class-string     $class
     * @param list<int|string> $place  of the value in the data
     * @param ?string          $format the format of a date, from #[DateFormat]
     */
    private function value(string $class, mixed $data, array $place, ?string $format = null): mixed
    {
        // an array is for the constructor, unless nobody but the method may call it; an object is one already
        $reading = $data === null || \is_object($data) ? null : Reading::of($class);

        if ($reading !== null && (!\is_array($data) || !TypeRules::isBuilt($class))) {
            return $reading->make($data, $this->once);
        }

        return match (true) {
            enum_exists($class) => self::case($class, $data),
            // a class of PHP: a date from its string; the rest as it is
            is_a($class, DateTimeInterface::class, true) && \is_string($data) => self::date($class, $data, $format),
            !\is_array($data) || (new ReflectionClass($class))->isInternal() => $data,
            class_exists(CollectionShape::class) && CollectionShape::isCollection($class) => $this->collection($class, $data, $place),
            default => $this->object($class, $data, $place),
        };
    }

    /**
     * @param class-string            $class
     * @param array<array-key, mixed> $data
     * @param list<int|string>        $place
     */
    private function object(string $class, array $data, array $place): object
    {
        $blueprint = Blueprint::of($class);

        foreach (array_intersect_key($blueprint->others, $data) as $property) {
            // the value would be lost, and nobody told
            throw new LogicException(\sprintf('%s::$%s is in the data, and there is no constructor to take it.', $class, $property->getName()));
        }

        $arguments = [];

        foreach ($blueprint->parameters as $name => $target) {
            if (\array_key_exists($target->key, $data)) {
                $arguments[$name] = $this->typed($data[$target->key], $target, [...$place, $target->key]);
            }
        }

        // named arguments: the keys of the constructor
        $object = new $class(...$arguments);

        foreach ($blueprint->unset as $property) {
            if (!$property->isInitialized($object)) { // @phpstan-ignore missingType.checkedException (it is a property of the class)
                throw Blueprint::untaken($property);
            }
        }

        return $object;
    }

    /**
     * A value for a type: an array becomes a class of the type, unless the type takes an array: then the elements
     * of #[Each(X::class)] become X.
     *
     * @param list<int|string> $place
     */
    private function typed(mixed $value, Target $target, array $place): mixed
    {
        if ($target->reading !== null) {
            return $value === null || \is_object($value) ? $value : $target->reading->make($value, $this->once);
        }

        if (\is_array($value) && $target->array) {
            return $this->elements($value, $target->elements, $place);
        }

        // most values are what they are
        return $target->classes === [] ? $value : $this->among($target->classes, $value, $place, !$target->union, $target->format);
    }

    /**
     * A value for one of the classes of a type: of several, the first whose rule it passes and that makes something
     * of it.
     *
     * @param list<class-string> $classes
     * @param list<int|string>   $place
     * @param bool               $only    the class is all of the type, and the value is known to pass its rule
     * @param ?string            $format  of a date: the attribute has checked the string by it
     */
    private function among(array $classes, mixed $value, array $place, bool $only, ?string $format = null): mixed
    {
        foreach ($classes as $class) {
            if ($only || $this->isOf($class, $value, $place, $format !== null)) {
                $built = $this->value($class, $value, $place, $format);

                if ($built !== $value) {
                    return $built;
                }
            }
        }

        return $value;
    }

    /**
     * @param class-string     $class
     * @param list<int|string> $place
     */
    private function isOf(string $class, mixed $value, array $place, bool $dated): bool
    {
        $rule = TypeRules::ofClass(Assert::value(), $class, $dated);

        // not validate(): it is no check of its own, for an observer to be told of
        return $rule !== null && Run::at($rule, Context::at($value, $place, new Session($this->findings, $this->once))) === [];
    }

    /**
     * An element of a collection by the type it declares.
     *
     * @param list<int|string> $place
     */
    private function element(mixed $element, Type $type, array $place): mixed
    {
        $classes = [];

        foreach ($type instanceof UnionType ? $type->types : [$type] as $member) {
            if ($member instanceof InstanceOfType) {
                $classes[] = $member->class;
            }
        }

        return $this->among($classes, $element, $place, !$type instanceof UnionType);
    }

    /**
     * The elements by the rules of Each: a class builds them, an Each inside goes deeper.
     *
     * @param array<array-key, mixed>       $value
     * @param list<class-string|Constraint> $rules
     * @param list<int|string>              $place
     *
     * @return array<array-key, mixed>
     */
    private function elements(array $value, array $rules, array $place): array
    {
        foreach ($rules as $rule) {
            if (\is_string($rule)) {
                return self::map($value, fn(mixed $element, int|string $key): mixed => $this->value($rule, $element, [...$place, $key]));
            }

            if ($rule instanceof FromData) {
                $reading = Reading::by($rule);

                return array_map(fn(mixed $element): mixed => \is_object($element) ? $element : $reading->make($element, $this->once), $value);
            }

            if ($rule instanceof Each) {
                return self::map($value, fn(mixed $element, int|string $key): mixed => \is_array($element) ? $this->elements($element, $rule->rules, [...$place, $key]) : $element);
            }
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed>           $value
     * @param Closure(mixed, int|string): mixed $make
     *
     * @return array<array-key, mixed>
     */
    private static function map(array $value, Closure $make): array
    {
        foreach ($value as $key => $element) {
            $value[$key] = $make($element, $key);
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
     * @param list<int|string>        $place
     *
     * @throws LogicException when the data did not pass the rules of the collection
     */
    private function collection(string $class, array $data, array $place): object
    {
        try {
            return Hydrator::hydrate(
                $class, // @phpstan-ignore argument.type (a collection, as CollectionShape told)
                $data,
                // the path of an element is "[lines][0]"
                fn(mixed $element, Type $type, string $path): mixed => $this->element($element, $type, [...$place, substr($path, 1, -1)]),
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

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Makes;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use LogicException;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use Throwable;

/**
 * A method of {@see FromData}: what it takes, and what it makes.
 *
 * @internal
 */
final class Reading
{
    /** @var array<string, null|self> */
    private static array $classes = [];

    /** whether its rules are read now: a parameter may be of a class that is read by this very method */
    private bool $open = false;

    /** of the method and of what it refuses by: a property has a reading of its own of the same method */
    private readonly string $name;

    /**
     * @param class-string                  $class   of what it makes, as far as the method says
     * @param list<class-string<Throwable>> $refuses
     */
    private function __construct(
        public readonly string $class,
        private readonly ReflectionMethod $method,
        public readonly ReflectionParameter $parameter,
        private readonly array $refuses,
    ) {
        $this->name = implode(' ', [$class, $method->class, $method->getName(), ...$refuses]);
    }

    /**
     * The method of the class that has the attribute.
     *
     * @throws LogicException when several have it, or it cannot be called with one value
     */
    public static function of(string $class): ?self
    {
        if (!\array_key_exists($class, self::$classes)) {
            $found = [];

            if (class_exists($class)) {
                foreach ((new ReflectionClass($class))->getMethods() as $method) {
                    foreach ($method->getAttributes(FromData::class) as $attribute) {
                        // the method of a parent makes the parent, unless it says "static"
                        if ($method->class === $class || (string) $method->getReturnType() === 'static') {
                            $found[] = self::through($method, $class, $attribute->newInstance()->refuses);
                        }
                    }
                }
            }

            self::$classes[$class] = \count($found) < 2
                ? $found[0] ?? null
                : throw new LogicException(\sprintf('%s has several methods with #[FromData]: one value has one way to be read.', $class));
        }

        return self::$classes[$class];
    }

    /**
     * The method a property names.
     *
     * @throws LogicException when there is none, or it cannot be called with one value
     */
    public static function on(ReflectionParameter|ReflectionProperty $declared): ?self
    {
        foreach ($declared->getAttributes(FromData::class) as $attribute) {
            return self::by($attribute->newInstance());
        }

        return null;
    }

    /**
     * @throws LogicException when there is no such method, or it cannot be called with one value
     */
    public static function by(FromData $attribute): self
    {
        if ($attribute->class === null || $attribute->method === null) {
            throw new LogicException('#[FromData] of a property names the class and the method: #[FromData(Uuid::class, \'fromString\')].');
        }

        try {
            $method = new ReflectionMethod($attribute->class, $attribute->method);
        } catch (ReflectionException $exception) {
            throw new LogicException(\sprintf('#[FromData] names %s::%s(), and there is none.', $attribute->class, $attribute->method), previous: $exception);
        }

        $type = $method->getReturnType();
        $makes = $type instanceof ReflectionNamedType ? $type->getName() : '';

        return self::through($method, class_exists($makes) || interface_exists($makes) ? $makes : $attribute->class, $attribute->refuses);
    }

    /**
     * What the value has to be: what the parameter takes, and what the method does not refuse.
     */
    public function rule(Ref $subject): Rule
    {
        if ($this->open) {
            throw new LogicException(\sprintf('%s::%s() takes what it makes: it cannot be read from data.', $this->method->class, $this->method->getName()));
        }

        $this->open = true;

        try {
            $rules = ClassRules::about($this->parameter, $subject, $this->parameter->getType(), $this->class);
        } finally {
            $this->open = false;
        }

        // null is no value to read: where it may stand, it stays null
        $rules = $rules === [] ? [Assert::not(Assert::isNull($subject))] : $rules;

        if ($this->refuses !== []) {
            $rules[] = new Makes($subject, $this->refusal(...));
        }

        return \count($rules) === 1 ? $rules[0] : new Sequence(...$rules);
    }

    /**
     * Whether the parameter takes the array of an object with no method of #[ToData].
     */
    public function takesArrays(): bool
    {
        return Target::of('', $this->parameter->getType(), $this->parameter, $this->class)->array;
    }

    /**
     * @throws Throwable what the method throws
     */
    public function make(mixed $value, Once $once): mixed
    {
        return $once->make($this->name, $value, fn(): mixed => $this->call($value));
    }

    /**
     * Why the method refuses the value: the violations of what it checks itself, none when it does not say; null
     * when it takes the value.
     *
     * @return null|list<Violation>
     *
     * @throws Throwable what the method throws and does not refuse by
     */
    private function refusal(mixed $value, ?Once $once): ?array
    {
        $answer = function () use ($value): array {
            try {
                return [$this->call($value), null];
            } catch (ValidationException $exception) {
                return [null, $exception->violations];
            } catch (Throwable $exception) {
                foreach ($this->refuses as $class) {
                    if ($exception instanceof $class) {
                        return [null, []];
                    }
                }

                throw $exception;
            }
        };

        return $once === null ? $answer()[1] : $once->refusal($this->name, $value, $answer);
    }

    /**
     * @throws Throwable what the method throws
     */
    private function call(mixed $value): mixed
    {
        return $this->method->invoke(null, Hydration::argument($value, $this->parameter));
    }

    /**
     * @param class-string                  $class
     * @param list<class-string<Throwable>> $refuses
     *
     * @throws LogicException when the method cannot be called with one value
     */
    private static function through(ReflectionMethod $method, string $class, array $refuses): self
    {
        $parameter = $method->getParameters()[0] ?? null;

        if (!$method->isStatic() || !$method->isPublic() || $method->isAbstract() || $parameter === null || $method->getNumberOfRequiredParameters() > 1) {
            throw new LogicException(\sprintf('%s::%s() of #[FromData] has to be public, static and callable with one value.', $method->class, $method->getName()));
        }

        return new self($class, $method, $parameter, $refuses);
    }
}

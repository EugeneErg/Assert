<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Counter;
use EugeneErg\Assert\ValidationException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use ReflectionClass;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionUnionType;
use Throwable;
use UnitEnum;
use DateTimeInterface;

/**
 * Whatever the data, Assert::hydrate() gives an object or a ValidationException, never an error of PHP; and the
 * compiled rule says of them what the rule says.
 *
 * @internal
 */
#[CoversNothing]
#[RunTestsInSeparateProcesses] // the rules of a class are read once: the tests that cover the reading must be the first to
final class RandomDataTest extends TestCase
{
    private const int RUNS = 150;

    private const array ANYTHING = [null, true, false, 0, 1, -5, 1.5, '', 'a', '5', 'A-1', 'new', 'Retail', '2026-12-22', '2026-12-22T10:00:00Z', '31.12.2026', [], [1], ['a' => 1], [[]], [null]];

    /**
     * @param class-string $class
     *
     * @throws Throwable
     */
    #[DataProvider('provideOnlyValidationFailsCases')]
    public function testOnlyValidationFails(string $class): void
    {
        $random = new Randomizer(new Mt19937(crc32($class)));
        $rule = Assert::attributes($class);
        $compiled = Compiler::closure($rule);
        $runs = getenv('ASSERT_RANDOM_RUNS');

        for ($run = $runs === false ? self::RUNS : (int) $runs; $run > 0; --$run) {
            $data = self::dataOf($class, $random, 0);
            // the rule as it is, to compare the code with: a class checked often would be compiled itself
            (new ReflectionProperty(Hot::class, 'rules'))->setValue(null, null);
            $valid = $rule->validate($data);

            self::assertSame($valid, $compiled($data), 'compiled: ' . var_export($data, true));

            try {
                $object = Assert::hydrate($class, $data);
                self::assertTrue($valid);
                self::assertInstanceOf($class, $object);
                // what is built of data that pass passes by itself; the constructor of Counter makes a value of its own
                self::assertSame([], $class === Counter::class ? [] : $rule->violations($object), var_export($data, true));
                self::assertSame($rule->validate($object), $compiled($object));
            } catch (ValidationException) {
                self::assertFalse($valid);
            } catch (Throwable $error) {
                self::fail($error::class . ': ' . $error->getMessage() . "\n" . var_export($data, true));
            }
        }
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function provideOnlyValidationFailsCases(): iterable
    {
        foreach (['Attributes', 'Hydration', 'Reading', 'Taken'] as $directory) {
            $files = glob(__DIR__ . "/Fixtures/{$directory}/*.php");

            foreach ($files === false ? [] : $files as $file) {
                $class = __NAMESPACE__ . "\\Fixtures\\{$directory}\\" . basename($file, '.php');

                // these tell the programmer: a mistake in the attributes, no way to fill it, a reference to what holds it
                if (class_exists($class) && self::isBuilt($class) && !\in_array($directory . '/' . basename($file, '.php'), ['Hydration/BrokenSnakes', 'Hydration/Bare', 'Hydration/Loose', 'Hydration/Forgetful', 'Taken/Absent', 'Taken/Rest', 'Attributes/Payment'], true)) {
                    yield "{$directory}, " . basename($file, '.php') => [$class];
                }
            }
        }
    }

    /**
     * @param class-string $class
     */
    private static function isBuilt(string $class): bool
    {
        return !enum_exists($class) && (new ReflectionClass($class))->isInstantiable();
    }

    /**
     * @param class-string $class
     *
     * @return array<array-key, mixed>
     */
    private static function dataOf(string $class, Randomizer $random, int $depth): array
    {
        $reflection = new ReflectionClass($class);
        $keys = ClassRules::keys($class);
        $data = [];

        $members = [];

        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $members[$parameter->getName()] = $parameter;
        }

        foreach ($reflection->getProperties() as $property) {
            if ($property->isPromoted() || ($property->isPublic() && !isset($members[$property->getName()]))) {
                $members[$property->getName()] = $property;
            }
        }

        foreach ($members as $name => $member) {
            if ($random->getInt(0, 19) > 0) {
                $data[$keys[$name] ?? $name] = self::valueOf($member, $random, $depth);
            }
        }

        return $random->getInt(0, 19) === 0 ? $data + ['unknown' => 1] : $data;
    }

    private static function valueOf(ReflectionParameter|ReflectionProperty $member, Randomizer $random, int $depth): mixed
    {
        $type = $member->getType();
        $types = array_map(strval(...), $type instanceof ReflectionUnionType ? $type->getTypes() : [$type ?? 'mixed']);
        $each = null;

        foreach ($member instanceof ReflectionProperty ? $member->getAttributes(Each::class) : [] as $attribute) {
            $each = $attribute->newInstance();
        }

        return self::ofType(ltrim(self::one($types, $random) ?? 'mixed', '?'), $each, $random, $depth);
    }

    private static function ofType(string $type, ?Each $each, Randomizer $random, int $depth): mixed
    {
        // now and then, of no type it should be
        if ($depth > 3 || $random->getInt(0, 39) === 0) {
            return self::one(self::ANYTHING, $random);
        }

        return match (true) {
            $type === 'string' => self::one(['a', 'A-1', 'x@y.z', '31.12.2026'], $random),
            $type === 'int' => $random->getInt(-1, 12),
            $type === 'float' => 1.5,
            $type === 'bool', $type === 'true' => true,
            $type === 'false' => false,
            $type === 'array', $type === 'iterable' => self::elementsOf($each, $random, $depth),
            is_a($type, UnitEnum::class, true) => self::one($type::cases(), $random),
            is_a($type, DateTimeInterface::class, true) => self::one(['2026-12-22', '2026-12-22T10:00:00Z', '31.12.2026', '2026-02-31'], $random),
            class_exists($type) && self::isBuilt($type) => self::dataOf($type, $random, $depth + 1),
            default => self::one(self::ANYTHING, $random),
        };
    }

    /**
     * @return list<mixed>
     */
    private static function elementsOf(?Each $each, Randomizer $random, int $depth): array
    {
        $rule = $each?->rules[0];
        $elements = [];

        for ($count = $random->getInt(0, 2); $count > 0; --$count) {
            $elements[] = match (true) {
                $rule instanceof Each => self::elementsOf($rule, $random, $depth),
                \is_string($rule) => self::ofType($rule, null, $random, $depth),
                default => self::one(self::ANYTHING, $random),
            };
        }

        return $elements;
    }

    /**
     * @template T
     *
     * @param array<T> $of
     *
     * @return null|T
     */
    private static function one(array $of, Randomizer $random): mixed
    {
        return $of === [] ? null : $random->shuffleArray($of)[0];
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use ArrayObject;
use Countable;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Parameters;
use EugeneErg\Assert\Parameter;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Snakes;
use EugeneErg\Assert\Tests\Fixtures\Services\Any;
use EugeneErg\Assert\Tests\Fixtures\Services\Books;
use EugeneErg\Assert\Tests\Fixtures\Services\Clock;
use EugeneErg\Assert\Tests\Fixtures\Services\Config;
use EugeneErg\Assert\Tests\Fixtures\Services\Made;
use EugeneErg\Assert\Tests\Fixtures\Services\Repo;
use EugeneErg\Assert\Tests\Fixtures\Services\Service;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use Traversable;
use EugeneErg\Assert\Attributes\ClassRules;

/**
 * What hydrate() takes for a class, told before it is given.
 *
 * @internal
 */
#[CoversClass(Parameters::class)]
#[CoversClass(Parameter::class)]
#[CoversMethod(Assert::class, 'parameters')]
#[UsesNamespace('EugeneErg\Assert')]
final class ParametersTest extends TestCase
{
    public function testAService(): void
    {
        Made::$count = 0;

        self::assertEquals([
            new Parameter('repo', 'repo', [Repo::class], [], union: false, nullable: false, required: true, constructor: true),
            new Parameter('books', 'books', [Books::class], [], union: false, nullable: false, required: true, constructor: true),
            new Parameter('either', 'data', [Config::class, Repo::class], [], union: true, nullable: true, required: true, constructor: true),
            new Parameter('clock', 'clock', [Clock::class], [], union: false, nullable: false, required: false, constructor: true),
            new Parameter('options', 'options', [], [], union: false, nullable: false, required: false, constructor: true),
            new Parameter('list', 'list', [ArrayObject::class], [], union: false, nullable: true, required: false, constructor: true),
            new Parameter('both', 'both', [Clock::class], [[Countable::class, Traversable::class]], union: true, nullable: true, required: false, constructor: true),
            new Parameter('any', 'any', [], [], union: false, nullable: true, required: false, constructor: true),
            new Parameter('watch', 'watch', [Clock::class], [], union: false, nullable: true, required: false, constructor: false),
            new Parameter('name', 'name-of', [], [], union: false, nullable: false, required: false, constructor: false),
            new Parameter('shelf', 'shelf', [Books::class], [], union: false, nullable: false, required: true, constructor: false),
        ], Assert::parameters(Service::class));
        self::assertSame(0, Made::$count, 'a default that makes an object is told, not made');
        self::assertSame([[Countable::class, Traversable::class]], Assert::parameters(Service::class)[6]->intersections ?? null);
    }

    public function testAnIntersectionAlone(): void
    {
        $class = new class (new ArrayObject()) {
            /**
             * @param Countable&Traversable<int, int> $both
             */
            public function __construct(public readonly Countable&Traversable $both, public readonly mixed $untyped = null) {}
        };

        self::assertEquals(
            new Parameter('both', 'both', [], [[Countable::class, Traversable::class]], union: false, nullable: false, required: true, constructor: true),
            Assert::parameters($class::class)[0] ?? null,
        );
    }

    public function testNoType(): void
    {
        $class = new class {
            /** @var mixed */
            public $free;
        };

        self::assertEquals([new Parameter('free', 'free', [], [], union: false, nullable: true, required: false, constructor: false)], Assert::parameters($class::class));
    }

    /**
     * The keys are those hydrate() reads.
     */
    public function testKeysOfTheClass(): void
    {
        self::assertSame(
            array_values(ClassRules::keys(Snakes::class)),
            array_map(static fn(Parameter $parameter): int|string => $parameter->key, Assert::parameters(Snakes::class)),
        );
    }

    public function testAnInterfaceTakesNothing(): void
    {
        self::assertSame([], Assert::parameters(Books::class));
    }

    public function testAnyNumberOfArguments(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(Any::class . '::__construct() takes ...$handlers');

        Assert::parameters(Any::class);
    }
}

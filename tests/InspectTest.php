<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use ArrayObject;
use Closure;
use Countable;
use DateTimeImmutable;
use DateTimeInterface;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Inspection;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Promises\Hidden;
use EugeneErg\Assert\Promises\Inspector;
use EugeneErg\Assert\Promises\Step;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Status;
use EugeneErg\Assert\Tests\Fixtures\CountedRule;
use EugeneErg\Assert\Tests\Fixtures\Services\Books;
use EugeneErg\Assert\Tests\Fixtures\Services\By;
use EugeneErg\Assert\Tests\Fixtures\Services\CachedRepo;
use EugeneErg\Assert\Tests\Fixtures\Services\Clock;
use EugeneErg\Assert\Tests\Fixtures\Services\Config;
use EugeneErg\Assert\Tests\Fixtures\Services\Made;
use EugeneErg\Assert\Tests\Fixtures\Services\Repo;
use EugeneErg\Assert\Tests\Fixtures\Services\Service;
use EugeneErg\Assert\Unchecked;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use InvalidArgumentException;
use Iterator;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * Data checked before the objects in them are made.
 *
 * @internal
 */
#[CoversClass(Promise::class)]
#[CoversClass(Inspection::class)]
#[CoversClass(Unchecked::class)]
#[CoversClass(Inspector::class)]
#[CoversClass(Hidden::class)]
#[CoversClass(Step::class)]
#[CoversClass(ClassRules::class)]
#[CoversMethod(Assert::class, 'inspect')]
#[CoversMethod(Assert::class, 'hydrate')]
#[UsesNamespace('EugeneErg\Assert')]
final class InspectTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        Made::$count = 0;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $violations
     * @param list<string>         $unchecked
     */
    #[DataProvider('provideAServiceCases')]
    public function testAService(array $data, array $violations, array $unchecked = []): void
    {
        $data += ['repo' => new Promise(Repo::class), 'books' => new Promise(Books::class), 'data' => null];

        self::assertInspected($violations, $unchecked, Assert::inspect(Service::class, $data));
        self::assertSame(0, Made::$count, 'nothing is made');
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: list<string>, 2?: list<string>}>
     */
    public static function provideAServiceCases(): iterable
    {
        yield 'the class itself, an interface, null and the defaults' => [[], []];

        yield 'a child' => [['repo' => new Promise(CachedRepo::class)], []];

        yield 'what implements the interface' => [['books' => new Promise(Repo::class)], []];

        yield 'another class' => [['repo' => new Promise(Clock::class)], ['repo must be of type array|' . Repo::class . ', ' . Clock::class . ' given']];

        yield 'a parent' => [['repo' => new Promise(Books::class)], ['repo must be of type array|' . Repo::class . ', ' . Books::class . ' given']];

        yield 'what does not implement the interface' => [['books' => new Promise(Clock::class)], ['books must be of type ' . Books::class . ', ' . Clock::class . ' given']];

        yield 'one of a union' => [['data' => new Promise(Repo::class)], []];

        yield 'the other of a union, with rules of its own' => [['data' => new Promise(Config::class)], [], ['data: attributes']];

        yield 'none of a union' => [
            ['data' => new Promise(Clock::class)],
            ['data must be of type string, ' . Clock::class . ' given or data must be of type array|' . Config::class . ', ' . Clock::class . ' given or data must be of type array|' . Repo::class . ', ' . Clock::class . ' given'],
        ];

        yield 'no key and no default' => [['repo' => null], ['repo must be of type array|' . Repo::class . ', null given']];

        yield 'an array for a service, right' => [['repo' => ['config' => ['limit' => 5]]], []];

        yield 'an array for a service, wrong' => [['repo' => ['config' => ['limit' => 500]]], ['repo.config.limit must be greater than or equal to 1 and less than or equal to 100']];

        yield 'a promise deeper' => [['repo' => ['config' => new Promise(Config::class)]], [], ['repo.config: attributes']];

        yield 'a promise deeper, wrong' => [['repo' => ['config' => new Promise(Repo::class)]], ['repo.config must be of type array|' . Config::class . ', ' . Repo::class . ' given']];

        yield 'an object made already' => [['clock' => null], ['clock must be of type array|' . Clock::class . ', null given']];

        yield 'an attribute that looks inside' => [['list' => new Promise(ArrayObject::class)], [], ['list: greaterThanOrEqual']];

        yield 'a promise for an array' => [['options' => new Promise(ArrayObject::class)], ['options must be of type array, ArrayObject given']];

        yield 'a promise for a string' => [['name-of' => new Promise(Clock::class)], ['name-of must be of type string, ' . Clock::class . ' given']];

        yield 'an intersection' => [['both' => new Promise(ArrayObject::class)], []];

        yield 'half of an intersection' => [
            ['both' => new Promise(Countable::class)],
            ['both must be of type Traversable, Countable given or both must be of type array|' . Clock::class . ', Countable given'],
        ];

        yield 'anything' => [['any' => new Promise(Clock::class)], []];
    }

    public function testAMissingKey(): void
    {
        self::assertInspected(['repo must exist', 'books must exist', 'data must exist'], [], self::sorted(Assert::inspect(Service::class, [])));
    }

    public function testNoArray(): void
    {
        self::assertInspected([], [], Assert::inspect(Repo::class, new Promise(CachedRepo::class)));
        self::assertInspected(['value must be of type array|' . Repo::class . ', int given'], [], Assert::inspect(Repo::class, 1));
        self::assertInspected(['limit must be greater than or equal to 1 and less than or equal to 100'], [], Assert::inspect(Config::class, new Config(0)));
        self::assertInspected([], [], Assert::inspect(Clock::class, new Clock()));
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $violations
     * @param list<string>         $unchecked
     */
    #[DataProvider('provideRulesCases')]
    public function testRules(object $class, array $data, array $violations, array $unchecked): void
    {
        self::assertInspected($violations, $unchecked, Assert::inspect($class::class, $data));
    }

    /**
     * @return iterable<string, array{object, array<string, mixed>, list<string>, list<string>}>
     */
    public static function provideRulesCases(): iterable
    {
        $promise = new Promise(Config::class);

        $types = new class {
            public bool|int|null $scalar = null;

            public ?object $object = null;

            public ?Status $status = null;

            public ?DateTimeInterface $date = null;

            /** @var null|iterable<mixed> */
            public ?iterable $iterable = null;

            #[A\Type('callable')]
            public mixed $callable = 'strlen';

            public string|true|null $true = null;
        };

        yield 'an object' => [$types, ['object' => $promise], [], []];

        yield 'an enum' => [$types, ['status' => new Promise(Status::class)], [], []];

        yield 'no enum' => [$types, ['status' => $promise], ['status must be of type ' . Status::class . ', ' . Config::class . ' given'], []];

        yield 'a date' => [$types, ['date' => new Promise(DateTimeImmutable::class)], [], []];

        yield 'an iterable' => [$types, ['iterable' => new Promise(Iterator::class)], [], []];

        yield 'no iterable' => [$types, ['iterable' => $promise], ['iterable must be of type iterable, ' . Config::class . ' given'], []];

        yield 'a callable' => [$types, ['callable' => new Promise(Clock::class)], [], []];

        yield 'a closure' => [$types, ['callable' => new Promise(Closure::class)], [], []];

        yield 'no callable' => [$types, ['callable' => $promise], ['callable must be of type callable, ' . Config::class . ' given'], []];

        yield 'no scalar' => [$types, ['scalar' => $promise], ['scalar must be of type int|bool, ' . Config::class . ' given'], []];

        yield 'no true' => [$types, ['true' => $promise], ['true must be of type string, ' . Config::class . ' given or true must be identical to true'], []];
    }

    /**
     * @param list<string> $violations
     * @param list<string> $unchecked
     */
    #[DataProvider('provideARuleAboutAPromiseCases')]
    public function testARuleAboutAPromise(object $class, array $violations, array $unchecked): void
    {
        self::assertInspected($violations, $unchecked, Assert::inspect($class::class, ['value' => new Promise(Config::class), 'list' => [1]]));
    }

    /**
     * @return iterable<string, array{object, list<string>, list<string>}>
     */
    public static function provideARuleAboutAPromiseCases(): iterable
    {
        $given = ', ' . Config::class . ' given';

        yield 'callback' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('callback')]
            public mixed $value = null;
        }, [], ['value: callback']];

        yield 'own rule' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('own rule')]
            public mixed $value = null;
        }, [], ['value: ' . CountedRule::class]];

        yield 'own predicate' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('own predicate')]
            public mixed $value = null;
        }, [], ['value: own']];

        yield 'own type' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('own type')]
            public mixed $value = null;
        }, [], ['value: type']];

        yield 'own expression' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('own expression')]
            public mixed $value = null;
        }, [], ['value: equal']];

        yield 'known' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('known')]
            public mixed $value = null;
        }, [], ['value: known']];

        yield 'known with' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('known with')]
            public mixed $value = null;
        }, [], ['value: known']];

        yield 'not known' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('not known')]
            public mixed $value = null;
        }, [], ['value: known']];

        yield 'isA' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('isA')]
            public mixed $value = null;
        }, [], ['value: isA']];

        yield 'not a clock' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('not a clock')]
            public mixed $value = null;
        }, [], []];

        yield 'inside' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('inside')]
            public mixed $value = null;
        }, [], ['value.limit: greaterThan']];

        yield 'inside exists' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('inside exists')]
            public mixed $value = null;
        }, [], ['value.limit: exists']];

        yield 'inside optional' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('inside optional')]
            public mixed $value = null;
        }, [], ['value.limit: exists']];

        yield 'inside class' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('inside class')]
            public mixed $value = null;
        }, [], ['value.config: attributes']];

        yield 'above' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('above')]
            public mixed $value = null;
        }, [], ['list[0]: equal']];

        yield 'length' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('length')]
            public mixed $value = null;
        }, [], ['value: lessThan']];

        yield 'each' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('each')]
            public mixed $value = null;
        }, [], ['value: each']];

        yield 'bytes' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('bytes')]
            public mixed $value = null;
        }, [], ['value: lessThan']];

        yield 'count' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('count')]
            public mixed $value = null;
        }, [], ['value: lessThan']];

        yield 'size' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('size')]
            public mixed $value = null;
        }, [], ['value: lessThan']];

        yield 'width' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('width')]
            public mixed $value = null;
        }, [], ['value: lessThan']];

        yield 'mixed' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('mixed')]
            public mixed $value = null;
        }, [], []];

        yield 'not in order, holds' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('not in order, holds')]
            public mixed $value = null;
        }, [], []];

        yield 'a literal' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('a literal')]
            public mixed $value = null;
        }, [], []];

        yield 'another key' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('another key')]
            public mixed $value = null;
        }, ['nothing must be of type int, null given'], []];

        yield 'null' => [new class {
            /** @var list<int> */
            public array $list = [];

            public string $name = 'a long name';

            #[By('null')]
            public mixed $value = null;
        }, ['value must be identical to null'], []];

        yield 'an object' => [new class {
            /** @var list<int> */
            public array $list = [];

            public string $name = 'a long name';

            #[By('an object')]
            public mixed $value = null;
        }, [], ['value: equal']];

        yield 'length of another' => [new class {
            /** @var list<int> */
            public array $list = [];

            public string $name = 'a long name';

            #[By('length of another')]
            public mixed $value = null;
        }, ['length of name must be less than 5'], []];

        yield 'bytes of another' => [new class {
            /** @var list<int> */
            public array $list = [];

            public string $name = 'a long name';

            #[By('bytes of another')]
            public mixed $value = null;
        }, ['byte length of name must be less than 5'], []];

        yield 'count of another' => [new class {
            /** @var list<int> */
            public array $list = [];

            public string $name = 'a long name';

            #[By('count of another')]
            public mixed $value = null;
        }, ['count of list must be less than 1'], []];

        yield 'some' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('some')]
            public mixed $value = null;
        }, [], ['value: some']];

        yield 'eachKey' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('eachKey')]
            public mixed $value = null;
        }, [], ['value: eachKey']];

        yield 'keys' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('keys')]
            public mixed $value = null;
        }, [], ['value: keys']];

        yield 'or that holds' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('or that holds')]
            public mixed $value = null;
        }, [], []];

        yield 'or that may hold' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('or that may hold')]
            public mixed $value = null;
        }, [], ['value: callback']];

        yield 'or that fails' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('or that fails')]
            public mixed $value = null;
        }, ['value must be of type string' . $given . ' or value must be of type int' . $given], ['value: callback']];

        yield 'both' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('both')]
            public mixed $value = null;
        }, [], ['value: callback', 'value: keys']];

        yield 'one of both wrong' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('one of both wrong')]
            public mixed $value = null;
        }, ['value must be of type string' . $given], ['value: callback']];

        yield 'neither' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('neither')]
            public mixed $value = null;
        }, [], ['value: callback']];

        yield 'not all' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('not all')]
            public mixed $value = null;
        }, [], ['value: callback']];

        yield 'not in order' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('not in order')]
            public mixed $value = null;
        }, [], ['value: callback']];

        yield 'in order' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('in order')]
            public mixed $value = null;
        }, [], ['value: callback', 'value: keys']];

        yield 'in order, wrong at the end' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('in order, wrong at the end')]
            public mixed $value = null;
        }, ['value must be of type string' . $given], []];

        yield 'a condition' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('a condition')]
            public mixed $value = null;
        }, [], ['value: callback']];

        yield 'a condition known' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('a condition known')]
            public mixed $value = null;
        }, [], ['value: callback']];

        yield 'a condition that fails' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('a condition that fails')]
            public mixed $value = null;
        }, [], []];

        yield 'not a condition' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('not a condition')]
            public mixed $value = null;
        }, ['value must be of type string' . $given], []];

        yield 'a condition wrong in part' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('a condition wrong in part')]
            public mixed $value = null;
        }, ['value must be of type string' . $given], []];

        yield 'compiled' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('compiled')]
            public mixed $value = null;
        }, ['value must be of type string' . $given], []];

        yield 'in' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('in')]
            public mixed $value = null;
        }, ['value must be one of [1, "a"]'], []];

        yield 'in objects' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('in objects')]
            public mixed $value = null;
        }, [], ['value: in']];

        yield 'loosely' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('loosely')]
            public mixed $value = null;
        }, [], ['value: equal']];

        yield 'to another' => [new class {
            /** @var list<int> */
            public array $list = [];

            #[By('to another')]
            public mixed $value = null;
        }, [], ['value: equal']];

    }

    /**
     * A default that makes an object is not made, and nothing is known of it but that it fits.
     */
    public function testADefaultThatMakesAnObject(): void
    {
        $class = new class {
            public function __construct(#[By('in')] public mixed $value = new Clock(), #[By('isA')] public readonly object $other = new Clock(), #[A\Type('object')] public readonly mixed $third = [new Clock()]) {}
        };
        Made::$count = 0;

        self::assertInspected([], ['value: in', 'other: isA'], Assert::inspect($class::class, []));
        self::assertSame(0, Made::$count);
    }

    /**
     * @throws ValidationException
     */
    public function testDefaultsOfAnObject(): void
    {
        $repo = new Repo(new Config());
        $service = Assert::hydrate(Service::class, ['repo' => $repo, 'books' => $repo, 'data' => null]);

        self::assertEquals([$repo, $repo, null, new Clock(), ['new \Clock', 1], null, null], $service->all());
        self::assertSame(ClassRules::defaults(Service::class)['clock'] ?? null, ClassRules::defaults(Service::class)['clock'] ?? 1, 'made once to be checked');
    }

    public function testTheViolation(): void
    {
        $promise = new Promise(Clock::class);

        self::assertEquals(
            [new Violation(
                Violation::INVALID,
                ['config'],
                'config must be of type array|' . Config::class . ', ' . Clock::class . ' given',
                ['value' => $promise, 'rule' => 'attributes'],
                template: '{subject} must be of type {expected}, {given} given',
                arguments: ['subject' => 'config', 'expected' => 'array|' . Config::class, 'given' => Clock::class],
            )],
            Assert::inspect(Repo::class, ['config' => $promise])->violations,
        );
    }

    /**
     * Without a promise around, each rule is as it is.
     */
    public function testARuleAboutData(): void
    {
        $class = new class {
            #[By('own rule')]
            public int $a = 0;

            #[By('own expression')]
            public int $b = 0;

            #[By('callback')]
            public int $c = 0;

            #[By('each')]
            public mixed $d = ['x'];

            #[By('known')]
            public mixed $e = 1;

            #[By('not known')]
            public mixed $f = 1;

            #[By('known')]
            public mixed $g = 1.5;

            #[By('not known')]
            public mixed $h = 1.5;

            #[By('a condition known')]
            public string $i = 'text';
        };

        self::assertInspected(
            ['value must be counted', 'hash must be identical to "x"', 'c must be right', 'd[0] must be of type int, string given', 'g must be of type int|string, float given', 'h must be of type int|string, float given'],
            ['e: known', 'f: known'],
            Assert::inspect($class::class, []),
        );
    }

    public function testAPromiseOfNoClass(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A promise of "Nobody": there is no such class.');

        new Promise('Nobody'); // @phpstan-ignore argument.type (the mistake)
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws ValidationException
     */
    #[DataProvider('provideNothingIsMadeOfAPromiseCases')]
    public function testNothingIsMadeOfAPromise(array $data): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A promise is no object ' . Service::class . ' can be made with: put the object itself in the data, or check them with Assert::inspect().');

        Assert::hydrate(Service::class, $data);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideNothingIsMadeOfAPromiseCases(): iterable
    {
        yield 'for a service' => [['repo' => new Promise(Repo::class)]];

        yield 'deeper' => [['repo' => ['config' => new Promise(Config::class)]]];

        yield 'where anything passes' => [['options' => ['a' => 1, 'b' => [new Promise(Repo::class)]]]];
    }

    /**
     * @throws ValidationException
     */
    public function testAnObjectIsMadeAfterAPromiseWas(): void
    {
        new Promise(Repo::class);
        $repo = Assert::hydrate(Repo::class, ['config' => ['limit' => 5]]);

        self::assertSame(5, $repo->limit());
    }

    /**
     * Any other check takes a promise for what it is.
     */
    public function testAnotherCheck(): void
    {
        self::assertSame(
            ['config must be of type array|' . Config::class . ', ' . Promise::class . ' given'],
            self::messages(Assert::attributes(Repo::class)->violations(['config' => new Promise(Config::class)])),
        );
    }

    private static function sorted(Inspection $inspection): Inspection
    {
        $order = ['repo', 'books', 'data'];
        $violations = $inspection->violations;
        usort($violations, static fn(Violation $a, Violation $b): int => array_search($a->path[0] ?? null, $order, true) <=> array_search($b->path[0] ?? null, $order, true));

        return new Inspection($violations, $inspection->unchecked);
    }

    /**
     * @param list<string> $violations
     * @param list<string> $unchecked
     */
    private static function assertInspected(array $violations, array $unchecked, Inspection $inspection): void
    {
        self::assertSame($violations, self::messages($inspection->violations));
        self::assertSame($unchecked, array_map(static fn(Unchecked $rule): string => $rule->label() . ': ' . $rule->code, $inspection->unchecked));
    }

    /**
     * @param list<Violation> $violations
     *
     * @return list<string>
     */
    private static function messages(array $violations): array
    {
        return array_map(static fn(Violation $violation): string => $violation->message, $violations);
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Attributes\Extraction;
use ArrayObject;
use Closure;
use DateTimeImmutable;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Blueprint;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\DateFormat;
use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Attributes\Length;
use EugeneErg\Assert\Attributes\Reading;
use EugeneErg\Assert\Attributes\Target;
use EugeneErg\Assert\Attributes\ToData;
use EugeneErg\Assert\Attributes\TypeRules;
use EugeneErg\Assert\Attributes\Writing;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Tests\Fixtures\Reading\Book;
use EugeneErg\Assert\Tests\Fixtures\Reading\Child;
use EugeneErg\Assert\Tests\Fixtures\Reading\Circle;
use EugeneErg\Assert\Tests\Fixtures\Reading\Code;
use EugeneErg\Assert\Tests\Fixtures\Reading\Factory;
use EugeneErg\Assert\Tests\Fixtures\Reading\Level;
use EugeneErg\Assert\Tests\Fixtures\Reading\Money;
use EugeneErg\Assert\Tests\Fixtures\Reading\Point;
use EugeneErg\Assert\Tests\Fixtures\Reading\Shape;
use EugeneErg\Assert\Tests\Fixtures\Reading\Square;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use ReflectionParameter;
use ReflectionProperty;
use RuntimeException;

/**
 * @internal
 */
#[CoversClass(FromData::class)]
#[CoversClass(ToData::class)]
#[CoversClass(Reading::class)]
#[CoversClass(Writing::class)]
#[CoversClass(Hydration::class)]
#[CoversClass(Extraction::class)]
#[CoversClass(TypeRules::class)]
#[CoversClass(ClassRules::class)]
#[CoversClass(Target::class)]
#[CoversClass(Blueprint::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class FromDataTest extends TestCase
{
    private const array DATA = [
        'price' => '12.50 EUR',
        'shop' => '1.5,2',
        'code' => 'A-1',
        'prices' => ['1.00 EUR', '2.05 USD'],
        'codes' => ['b', 'c'],
        'shape' => ['radius' => 5],
        'level' => 'high',
        'extra' => '3.00 USD',
    ];

    /**
     * @throws RuntimeException
     * @throws ValidationException
     */
    public function testTheObjectsAreMadeByTheMethods(): void
    {
        $book = Assert::hydrate(Book::class, self::DATA);

        self::assertEquals(new Book(
            Money::parse('12.50 EUR'),
            new Point(1.5, 2.0),
            Code::fromString('A-1'),
            [Money::parse('1.00 EUR'), Money::parse('2.05 USD')],
            [Code::fromString('b'), Code::fromString('c')],
            new Circle(5),
            Level::High,
            Money::parse('3.00 USD'),
        ), $book);

        // and what is made passes its own rules, and comes back as it was
        self::assertSame($book, Assert::hydrate(Book::class, $book));
        self::assertSame(array_replace(self::DATA, ['shop' => ['x' => 1.5, 'y' => 2.0]]), Assert::extract($book));
        self::assertEquals($book, Assert::hydrate(Book::class, Assert::extract($book)));
    }

    /**
     * @throws ValidationException
     */
    public function testNullIsNotRead(): void
    {
        $book = Assert::hydrate(Book::class, ['price' => '1.00 EUR', 'shop' => null, 'code' => null, 'extra' => 5]);

        self::assertNull($book->shop);
        self::assertNull($book->code);
        self::assertSame(5, $book->extra);
    }

    /**
     * Whichever way they are checked, all is told at once.
     */
    public function testWhatIsWrong(): void
    {
        $data = ['price' => '1.00 XXX', 'shop' => 5, 'code' => 'TOO-LONG', 'prices' => ['x', 5, null], 'codes' => [5], 'shape' => 'a', 'level' => 2];
        $expected = [
            'price must be valid',
            'shop must be of type string, int given',
            'length of code must be less than or equal to 5',
            'prices[0] must match "/^\d+\.\d\d [A-Z]{3}$/D"',
            'prices[1] must be of type string, int given',
            'prices[2] must be of type string, null given',
            'codes[0] must be of type string, int given',
            'shape must be of type array, string given',
            'level must be of type string, int given',
        ];
        $rule = Assert::attributes(Book::class);

        self::assertSame($expected, self::messages($rule->violations($data)));
        self::assertSame($expected, self::messages(Assert::compile($rule)->violations($data)));
        self::assertSame($expected, self::messages(Assert::inspect(Book::class, $data)->violations));
        self::assertSame(['code must be valid'], self::messages($rule->violations(['price' => '1.00 EUR', 'code' => 'WRONG'])));
        self::assertSame(['price must be of type string, array given'], self::messages($rule->violations(['price' => ['cents' => 5, 'currency' => 'EUR']])));
        self::assertSame(['shop.y must exist'], self::messages($rule->violations(['price' => '1.00 EUR', 'shop' => ['x' => 1]])));
    }

    /**
     * An exception nobody named is a mistake of the code.
     */
    public function testAnExceptionThatIsNoRefusal(): void
    {
        $this->expectExceptionObject(new RuntimeException('worse'));

        Assert::attributes(Book::class)->violations(['price' => '1.00 EUR', 'code' => 'WORSE']);
    }

    /**
     * @throws ValidationException
     */
    public function testTheClassItself(): void
    {
        self::assertSame(300, Assert::hydrate(Money::class, '3.00 EUR')->cents);
        self::assertEquals(new Square(2), Assert::hydrate(Shape::class, ['side' => 2]));
        self::assertEquals(new Circle(2), Assert::hydrate(Circle::class, ['radius' => 2]));
        self::assertSame('a', Assert::hydrate(Child::class, 'a')->text);
        self::assertInstanceOf(Child::class, Assert::hydrate(Child::class, 'a'));
        self::assertSame(['value must be of type string, int given'], self::messages(Assert::inspect(Money::class, 5)->violations));
    }

    /**
     * An object that is not made yet, and one of another class.
     */
    public function testAnObject(): void
    {
        self::assertSame([], Assert::inspect(Book::class, ['price' => new Promise(Money::class), 'code' => new Promise(Code::class)])->violations);
        self::assertSame(
            ['price must be of type ' . Money::class . ', ' . Point::class . ' given', 'code must be of type ' . Code::class . ', ' . Point::class . ' given', 'codes[0] must be of type ' . Code::class . ', ' . Point::class . ' given'],
            self::messages(Assert::attributes(Book::class)->violations(['price' => new Point(1, 2), 'code' => new Point(1, 2), 'codes' => [new Point(1, 2)]])),
        );
    }

    /**
     * @throws RuntimeException
     * @throws ValidationException
     */
    public function testAReadyObjectInAList(): void
    {
        $code = Code::fromString('a');

        self::assertSame([$code], Assert::hydrate(Book::class, ['price' => '1.00 EUR', 'codes' => [$code]])->codes);
    }

    /**
     * What the method takes is made of the data too, by the type and the attributes of its parameter.
     *
     * @throws ValidationException
     */
    public function testAParameterThatIsAnObject(): void
    {
        $class = new class (0) {
            public function __construct(public int $year) {}

            #[FromData]
            public static function on(#[DateFormat('d.m.Y')] DateTimeImmutable $date): self
            {
                return new self((int) $date->format('Y'));
            }
        };

        self::assertSame(2026, Assert::hydrate($class::class, '24.12.2026')->year);
        self::assertSame(['value must be a date in the format d.m.Y'], self::messages(Assert::inspect($class::class, '2026-12-24')->violations));
    }

    /**
     * Anything but null, when the parameter takes anything.
     *
     * @throws ValidationException
     */
    public function testAParameterWithNoType(): void
    {
        $class = new class (Code::any(1)) {
            public function __construct(#[FromData(Code::class, 'any')] #[ToData('toString')] public Code $code) {}
        };

        self::assertSame('true', Assert::hydrate($class::class, ['code' => true])->code->toString());
        self::assertSame(['code must not be of type null, null given'], self::messages(Assert::attributes($class::class)->violations(['code' => null])));
    }

    /**
     * A property with no type of its own has the class the method makes, or the one named when it does not say.
     */
    public function testAPropertyWithNoType(): void
    {
        $class = new class (1, 2) {
            // @phpstan-ignore missingType.parameter, missingType.parameter
            public function __construct(#[FromData(Code::class, 'untyped')] public $a, #[FromData(Level::class, 'named')] public $b) {}
        };

        self::assertSame(
            ['a must be of type ' . Code::class . ', ' . Point::class . ' given', 'b must be of type ' . Level::class . ', ' . Point::class . ' given'],
            self::messages(Assert::attributes($class::class)->violations(['a' => new Point(1, 2), 'b' => new Point(1, 2)])),
        );
    }

    /**
     * The type of the property is what an object there has to be, not the class of the method.
     */
    public function testAnObjectOfTheTypeOfTheProperty(): void
    {
        $class = new class (new Point(1, 2), new ArrayObject()) {
            // @phpstan-ignore missingType.parameter
            public function __construct(#[FromData(Code::class, 'fromString')] public Code|Point $either, #[FromData(Factory::class, 'countable')] public $counted) {}
        };

        self::assertSame([], Assert::attributes($class::class)->violations(['either' => new Point(1, 2), 'counted' => new ArrayObject()]));
        self::assertSame(['counted must be of type Countable, ' . Point::class . ' given'], self::messages(Assert::attributes($class::class)->violations(['either' => 'a', 'counted' => new Point(1, 2)])));
    }

    /**
     * A child made by its own constructor is not read by the method of its parent.
     */
    public function testTheMethodOfAParentIsNotOfTheChild(): void
    {
        self::assertSame(['value must be of type array|' . Circle::class . ', int given'], self::messages(Assert::inspect(Circle::class, 5)->violations));
    }

    /**
     * @throws ValidationException
     */
    public function testTheAttributesOfAParameterOrOfItsProperty(): void
    {
        $class = new class ('2026', '2026', '2026-01-01') {
            public string $shown;

            #[DateFormat('d/m/Y')]
            private DateTimeImmutable|string $date;

            #[Length(max: 3)]
            private string $kept;

            public function __construct(#[Length(max: 2)] string $shown, string $kept, DateTimeImmutable|string $date)
            {
                $this->shown = $shown;
                $this->kept = $kept;
                $this->date = $date;
            }

            public function told(): string
            {
                return $this->kept . ' ' . ($this->date instanceof DateTimeImmutable ? $this->date->format('Y-m-d') : 'a string');
            }
        };

        self::assertSame(
            ['length of shown must be less than or equal to 2', 'length of kept must be less than or equal to 3', 'date must be a date in the format d/m/Y'],
            self::messages(Assert::attributes($class::class)->violations(['shown' => 'abcd', 'kept' => 'abcd', 'date' => '2026-12-24'])),
        );
        self::assertSame('abc 2026-12-24', Assert::hydrate($class::class, ['shown' => 'ab', 'kept' => 'abc', 'date' => '24/12/2026'])->told());
        // an object keeps the rules of its properties
        self::assertSame([], Assert::attributes($class::class)->violations($class));
    }

    /**
     * After a mistake the next check tells the same.
     */
    public function testAMistakeInTheParameterOfTheMethod(): void
    {
        $class = new class {
            #[FromData]
            public static function of(#[FromData] string $text): self
            {
                return new self();
            }
        };

        for ($time = 0; $time < 2; ++$time) {
            try {
                Assert::inspect($class::class, 'a');
                self::fail('The attribute names nothing.');
            } catch (LogicException $exception) {
                self::assertStringStartsWith('#[FromData] of a property names the class', $exception->getMessage());
            }
        }
    }

    /**
     * The attributes of a parameter of the constructor that is no property are rules too.
     */
    public function testAPlainParameterOfAConstructor(): void
    {
        $class = new class ('a') {
            public string $name;

            public function __construct(#[Length(min: 2)] string $text)
            {
                $this->name = $text;
            }
        };

        self::assertSame(['length of text must be greater than or equal to 2'], self::messages(Assert::attributes($class::class)->violations(['text' => 'a'])));
    }

    /**
     * Those who make the data of text ask what type it has to be.
     *
     * @throws ReflectionException
     */
    public function testWhatAMethodTakes(): void
    {
        self::assertSame('text', FromData::takes(Money::class)?->getName());
        self::assertSame('code', FromData::takes(new FromData(Code::class, 'fromString'))->getName());
        self::assertSame('code', FromData::takes(new ReflectionProperty(Book::class, 'code'))?->getName());
        self::assertSame('code', FromData::takes(new ReflectionParameter([Book::class, '__construct'], 'code'))?->getName());
        // the class of the property is asked by itself
        self::assertNull(FromData::takes(new ReflectionProperty(Book::class, 'price')));
        self::assertNull(FromData::takes(Book::class));
    }

    /**
     * @param Closure(): mixed $mistake
     */
    #[DataProvider('provideAMistakeInAnAttributeCases')]
    public function testAMistakeInAnAttribute(Closure $mistake, string $message): void
    {
        $this->expectExceptionObject(new LogicException($message));

        $mistake();
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function provideAMistakeInAnAttributeCases(): iterable
    {
        $code = Code::class;
        $names = "#[FromData] of a property names the class and the method: #[FromData(Uuid::class, 'fromString')].";
        $rule = static fn(FromData $attribute): Closure => static fn(): Rule => $attribute->rule(Assert::value());

        yield 'no class' => [$rule(new FromData()), $names];

        yield 'no method' => [$rule(new FromData($code)), $names];

        yield 'no such method' => [$rule(new FromData($code, 'none')), "#[FromData] names {$code}::none(), and there is none."];

        yield 'nothing to take' => [$rule(new FromData($code, 'make')), "{$code}::make() of #[FromData] has to be public, static and callable with one value."];

        yield 'two to take' => [$rule(new FromData($code, 'two')), "{$code}::two() of #[FromData] has to be public, static and callable with one value."];

        yield 'not static' => [$rule(new FromData($code, 'toString')), "{$code}::toString() of #[FromData] has to be public, static and callable with one value."];

        yield 'a length' => [static fn(): Rule => (new FromData($code, 'fromString'))->rule(Assert::length(Assert::value())), 'FromData reads a value, not its length or count.'];

        $private = new class {
            // @phpstan-ignore method.unused
            #[FromData]
            private static function parse(string $text): self // @phpstan-ignore method.unusedParameter
            {
                return new self();
            }
        };

        yield 'not public' => [static fn(): object => Assert::hydrate($private::class, 'a'), $private::class . '::parse() of #[FromData] has to be public, static and callable with one value.'];

        $several = new class {
            #[FromData]
            public static function one(string $text): self
            {
                return new self();
            }

            #[FromData]
            public static function two(string $text): self
            {
                return new self();
            }
        };

        yield 'two methods' => [static fn(): object => Assert::hydrate($several::class, 'a'), $several::class . ' has several methods with #[FromData]: one value has one way to be read.'];

        $circle = new class {
            #[FromData]
            public static function of(self $same): self
            {
                return $same;
            }
        };

        yield 'takes what it makes' => [static fn(): object => Assert::hydrate($circle::class, 'a'), $circle::class . '::of() takes what it makes: it cannot be read from data.'];
    }

    /**
     * @param Closure(): object $made
     */
    #[DataProvider('provideAMistakeInWritingCases')]
    public function testAMistakeInWriting(Closure $made, string $message): void
    {
        $object = $made();
        $holder = new class ([$object]) {
            /** @param list<object> $objects */
            public function __construct(public array $objects) {}
        };

        $this->expectExceptionObject(new LogicException(str_replace('{class}', $object::class, $message)));

        Assert::extract($holder);
    }

    /**
     * @return iterable<string, array{Closure(): object, string}>
     */
    public static function provideAMistakeInWritingCases(): iterable
    {
        $message = '{class}::%s() of #[ToData] has to be the only one, public, not static and callable with nothing.';

        yield 'two methods' => [static fn(): object => new class {
            #[ToData]
            public function one(): int
            {
                return 1;
            }

            #[ToData]
            public function two(): int
            {
                return 2;
            }
        }, \sprintf($message, 'one')];

        yield 'static' => [static fn(): object => new class {
            #[ToData]
            public static function one(): int
            {
                return 1;
            }
        }, \sprintf($message, 'one')];

        yield 'private' => [static fn(): object => new class {
            // @phpstan-ignore method.unused
            #[ToData]
            private function one(): int
            {
                return 1;
            }
        }, \sprintf($message, 'one')];

        yield 'takes something' => [static fn(): object => new class {
            #[ToData]
            public function one(int $a): int
            {
                return $a;
            }
        }, \sprintf($message, 'one')];

        $lost = '{class} is read by a method of #[FromData], and an array is not what it takes: tell by #[ToData] which method writes it.';

        yield 'no way back' => [static fn(): object => Assert::hydrate(Child::class, 'a'), $lost];

        yield 'no way back from a property' => [static fn(): object => new class (Code::fromString('a')) {
            public function __construct(#[FromData(Code::class, 'fromString')] public Code $code) {}
        }, str_replace('{class}', Code::class, $lost)];

        yield 'no such method' => [static fn(): object => new class (Code::fromString('a')) {
            public function __construct(#[ToData('none')] public Code $code) {}
        }, '#[ToData] of a property names a method of the object: ' . Code::class . ' has no none().'];

        yield 'no name' => [static fn(): object => new class (Code::fromString('a')) {
            public function __construct(#[ToData] public Code $code) {}
        }, '#[ToData] of a property names a method of the object: ' . Code::class . ' has no such().'];
    }

    /**
     * Of a method that takes arrays, the array of the properties is the way back.
     */
    public function testAnArrayIsTheWayBackWhereTheMethodTakesOne(): void
    {
        $class = new class (1) {
            public function __construct(#[FromData(Circle::class, 'of')] public Circle|Square|int $shape) {}
        };
        $class = new $class(new Circle(5));

        self::assertSame(['shape' => ['radius' => 5]], Assert::extract($class));

        // the method of the property is asked, not that of the class
        $holder = new class (Child::parse('a')) {
            public function __construct(#[FromData(Factory::class, 'child')] public Child $child) {}
        };
        self::assertSame(['child' => ['text' => 'a']], Assert::extract($holder));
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

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Attributes\Extraction;
use EugeneErg\Assert\Tests\Fixtures\Taken\LastWagon;
use EugeneErg\Assert\Tests\Fixtures\Taken\Wagon;
use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Promises\Hidden;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Pruning;
use EugeneErg\Assert\Compilation\Runtime;
use EugeneErg\Assert\Compilation\Slot;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Attributes\Blueprint;
use EugeneErg\Assert\Attributes\Target;
use DateTime;
use DateTimeImmutable;
use DomainException;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Category;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Line;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Order;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Shipment;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Status;
use EugeneErg\Assert\Tests\Fixtures\Collections\Member;
use EugeneErg\Assert\Tests\Fixtures\Collections\Members;
use EugeneErg\Assert\Tests\Fixtures\Collections\Role;
use EugeneErg\Assert\Tests\Fixtures\Collections\Team;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Bare;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Counter;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Event;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Forgetful;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Shout;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Upload;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Unpromoted;
use EugeneErg\Assert\ValidationException;
use LogicException;
use SplFileInfo;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\UsesClass;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Elements;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Kind;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\TypeRules;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Attributes\Count;
use EugeneErg\Assert\Attributes\Date;
use EugeneErg\Assert\Attributes\DateFormat;
use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\Email;
use EugeneErg\Assert\Attributes\Field;
use EugeneErg\Assert\Attributes\From;
use EugeneErg\Assert\Attributes\GreaterThanOrEqual;
use EugeneErg\Assert\Attributes\Length;
use EugeneErg\Assert\Attributes\LessThanOrEqual;
use EugeneErg\Assert\Attributes\NotBlank;
use EugeneErg\Assert\Attributes\Positive;
use EugeneErg\Assert\Attributes\Regex;
use EugeneErg\Assert\Attributes\Type;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Checks;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Rules\Logic;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use EugeneErg\Assert\Types;
use EugeneErg\Assert\Violation;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Calls;
use EugeneErg\Assert\Files;
use EugeneErg\Assert\Attributes\Reading;
use EugeneErg\Assert\Attributes\Writing;

/**
 * Data that passes the attributes of a class becomes an object of it.
 *
 * @internal
 */
#[CoversClass(Hydration::class)]
#[CoversClass(Extraction::class)]
#[CoversMethod(Assert::class, 'hydrate')]
#[UsesClass(Files::class)]
#[UsesClass(Assert::class)]
#[UsesClass(Builtins::class)]
#[CoversClass(ClassRules::class)]
#[CoversClass(TypeRules::class)]
#[UsesClass(Constraint::class)]
#[UsesClass(Count::class)]
#[UsesClass(Date::class)]
#[UsesClass(DateFormat::class)]
#[UsesClass(\EugeneErg\Assert\Attributes\DateTime::class)]
#[UsesClass(Each::class)]
#[UsesClass(Email::class)]
#[UsesClass(Field::class)]
#[UsesClass(From::class)]
#[UsesClass(GreaterThanOrEqual::class)]
#[UsesClass(Length::class)]
#[UsesClass(LessThanOrEqual::class)]
#[UsesClass(NotBlank::class)]
#[UsesClass(Positive::class)]
#[UsesClass(Regex::class)]
#[UsesClass(Type::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Checks::class)]
#[UsesClass(Context::class)]
#[UsesClass(\EugeneErg\Assert\Expressions\Count::class)]
#[UsesClass(\EugeneErg\Assert\Expressions\Length::class)]
#[UsesClass(Literal::class)]
#[UsesClass(Operand::class)]
#[UsesClass(Operands::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Format::class)]
#[UsesClass(Guards::class)]
#[UsesClass(Message::class)]
#[UsesClass(Rule::class)]
#[UsesClass(AllOf::class)]
#[UsesClass(AnyOf::class)]
#[UsesClass(\EugeneErg\Assert\Rules\Each::class)]
#[UsesClass(EachKey::class)]
#[UsesClass(Logic::class)]
#[UsesClass(Nested::class)]
#[UsesClass(Not::class)]
#[UsesClass(Predicate::class)]
#[UsesClass(Sequence::class)]
#[UsesClass(When::class)]
#[UsesClass(Types::class)]
#[UsesClass(ValidationException::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Hot::class)]
#[CoversClass(Blueprint::class)]
#[CoversClass(Target::class)]
#[UsesClass(Reading::class)]
#[UsesClass(Writing::class)]
#[UsesClass(Calls::class)]
#[UsesClass(Compiler::class)]
#[UsesClass(Pruning::class)]
#[UsesClass(Runtime::class)]
#[UsesClass(Slot::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Promise::class)]
#[UsesClass(Walk::class)]
#[UsesClass(Once::class)]
#[UsesClass(Findings::class)]
#[UsesClass(Session::class)]
#[UsesClass(Hidden::class)]
#[UsesClass(Inward::class)]
final class HydrateTest extends TestCase
{
    private const array EVENT = [
        'day' => '31.12.2026',
        'at' => '2026-12-12T10:00:00Z',
        'item' => null,
        'state' => 'free text',
        'code' => 'abc',
    ];

    public function testAClassIsReadOnce(): void
    {
        self::assertSame(Blueprint::of(Event::class), Blueprint::of(Event::class));
    }

    /**
     * What the constructor has decided the data do not change: a request that says admin makes nobody one.
     *
     * @throws ValidationException
     */
    public function testWhatTheConstructorDoesNotTakeIsItsOwnToFill(): void
    {
        foreach ([[], ['admin' => true, 'next' => 7, 'note' => 'data']] as $more) {
            $counter = Assert::hydrate(Counter::class, ['count' => 1, ...$more]);

            self::assertSame([false, 2, 'none'], [$counter->admin, $counter->next, $counter->note]);
        }

        $counter = new Counter(1);
        self::assertEquals($counter, Assert::hydrate(Counter::class, Assert::extract($counter)));
        self::assertSame(
            ['admin must be of type bool, string given', 'next must be greater than 0'],
            array_map(static fn(Violation $violation): string => $violation->message, Assert::attributes(Counter::class)->violations(['count' => 1, 'admin' => 'yes', 'next' => 0])),
        );
    }

    /**
     * @throws ValidationException
     */
    public function testAConstructorThatLeavesAPropertyWithNoValue(): void
    {
        $this->expectExceptionObject(new LogicException(Forgetful::class . '::$forgotten gets no value: an object is made of what its constructor takes. Take it there, or give it a default.'));

        Assert::hydrate(Forgetful::class, []);
    }

    /**
     * @throws ValidationException
     */
    public function testAnOrder(): void
    {
        $order = Assert::hydrate(Order::class, [
            'id' => 'a',
            'minQty' => 1,
            'maxQty' => 5,
            'lines' => [['sku' => 'A', 'qty' => 2], new Line('B', 3)],
            'status' => 'paid',
            'at' => '2026-12-12T10:00:00Z',
        ]);

        // a string or a date: the class of the type
        self::assertEquals(new Order('a', 1, 5, [new Line('A', 2), new Line('B', 3)], Status::Paid, at: new DateTimeImmutable('2026-12-12T10:00:00Z')), $order);
    }

    /**
     * @throws ValidationException
     */
    public function testAFileComesAsItself(): void
    {
        $file = new SplFileInfo(__FILE__);

        self::assertSame($file, Assert::hydrate(Upload::class, ['file' => $file])->file);
    }

    public function testNotAFileIsAViolationNotATypeError(): void
    {
        try {
            Assert::hydrate(Upload::class, ['file' => 'a.txt']);
            self::fail('a string is not a file');
        } catch (ValidationException $exception) {
            self::assertSame('file must be of type SplFileInfo, string given', $exception->getMessage());
        }
    }

    /**
     * @throws ValidationException
     */
    public function testAClassInItself(): void
    {
        $category = Assert::hydrate(Category::class, ['name' => 'a', 'children' => [['name' => 'b', 'children' => [['name' => 'c']]]], 'parent' => ['name' => 'p']]);

        self::assertEquals(new Category('a', [new Category('b', [new Category('c')])], new Category('p')), $category);
    }

    /**
     * @throws ValidationException
     */
    public function testEverythingAConstructorTakes(): void
    {
        $event = Assert::hydrate(Event::class, [
            ...self::EVENT,
            'item' => ['line' => ['sku' => 'A', 'qty' => 1]],
            'grid' => [[['sku' => 'A', 'qty' => 1]], [new Line('B', 2)]],
            'numbers' => [1, 2],
            'plain' => [['sku' => 'A']],
            'mutable' => '2026-01-02',
            'note' => 'n',
            'label' => ['sku' => 'L', 'qty' => 1],
            'either' => ['sku' => 'E', 'qty' => 1],
        ]);

        self::assertEquals(new DateTimeImmutable('2026-12-31 00:00:00'), $event->day);
        self::assertEquals(new DateTimeImmutable('2026-12-12T10:00:00Z'), $event->at);
        self::assertEquals(new Shipment(new Line('A', 1)), $event->item);
        self::assertSame('free text', $event->state);
        self::assertEquals([[new Line('A', 1)], [new Line('B', 2)]], $event->grid);
        self::assertSame([1, 2], $event->numbers);
        self::assertSame([['sku' => 'A']], $event->plain);
        self::assertEquals(new DateTime('2026-01-02'), $event->mutable);
        self::assertSame('', $event->note);
        self::assertSame('ABC', $event->code);
        self::assertEquals(new Line('L', 1), $event->label);
        self::assertSame(['sku' => 'E', 'qty' => 1], $event->either);
    }

    /**
     * @throws ValidationException
     */
    public function testOfTwoClassesTheOneTheDataPasses(): void
    {
        $event = Assert::hydrate(Event::class, [...self::EVENT, 'item' => ['sku' => 'A', 'qty' => 1], 'state' => 'new', 'label' => '']);

        self::assertEquals(new Line('A', 1), $event->item);
        self::assertSame(Status::New, $event->state);
        self::assertSame([], $event->grid);
        self::assertNull($event->mutable);
        self::assertSame('', $event->note);
        self::assertSame('', $event->label);
    }

    /**
     * @throws ValidationException
     */
    public function testNoConstructor(): void
    {
        $bare = Assert::hydrate(Bare::class, ['shared' => 5]);

        self::assertSame(0, $bare->count);
        self::assertSame(0, Bare::$shared);

        $this->expectExceptionObject(new LogicException(Bare::class . '::$any is in the data, and there is no constructor to take it.'));
        Assert::hydrate(Bare::class, ['any' => null]);
    }

    /**
     * @throws ValidationException
     */
    public function testNoConstructorByTheKeyOfTheProperty(): void
    {
        $user = new class {
            #[From('user_name')]
            public string $name = '';
        };

        self::assertSame('', Assert::hydrate($user::class, ['name' => 'Bob'])->name);

        $this->expectException(LogicException::class);
        Assert::hydrate($user::class, ['user_name' => 'Ann']);
    }

    /**
     * @throws ValidationException
     */
    public function testAConstructorThatChangesWhatItTakes(): void
    {
        self::assertSame('ABC', Assert::hydrate(Shout::class, ['name' => 'abc'])->name);
    }

    /**
     * @throws ValidationException
     */
    public function testCollections(): void
    {
        $team = Assert::hydrate(Team::class, [
            'title' => 'red',
            'members' => [['name' => 'Ann']],
            'roles' => ['lead' => ['name' => 'Bob']],
            'ids' => [1, 2],
            'seats' => [null, ['name' => 'Eve']],
            'scores' => ['dev' => ['name' => 'Dan'], 'lead' => 1.5],
            'groups' => [[['name' => 'G']]],
            'picks' => ['dev', ['name' => 'X'], 3],
            'dates' => ['2026-12-12'],
        ]);

        self::assertEquals([new Member('Ann')], $team->members->toArray());
        self::assertEquals(['lead' => new Member('Bob')], $team->roles->toArray());
        self::assertSame([1, 2], $team->ids->toArray());
        self::assertEquals([null, new Member('Eve')], $team->seats->toArray());
        self::assertEquals([[Role::Dev, new Member('Dan')], [Role::Lead, 1.5]], $team->scores?->pairs()->toArray());
        self::assertEquals([Members::of(new Member('G'))], $team->groups?->toArray());
        self::assertEquals([Role::Dev, new Member('X'), 3], $team->picks?->toArray());
        self::assertEquals([new DateTimeImmutable('2026-12-12')], $team->dates?->toArray());
    }

    /**
     * @throws ValidationException
     */
    public function testAnObjectAsItIs(): void
    {
        $line = new Line('A', 1);

        self::assertSame($line, Assert::hydrate(Line::class, $line));
    }

    /**
     * @throws ValidationException
     */
    public function testElementsOfAnyClass(): void
    {
        $data = [
            'statuses' => ['new', 'paid'],
            'kinds' => ['Retail'],
            'dates' => ['2026-12-22'],
            'lines' => [['sku' => 'A', 'qty' => 1]],
        ];

        self::assertEquals(
            new Elements([Status::New, Status::Paid], [Kind::Retail], [new DateTimeImmutable('2026-12-22')], [new Line('A', 1)]),
            Assert::hydrate(Elements::class, $data),
        );
        self::assertEquals(
            new Elements([Status::New], dates: [new DateTimeImmutable('2026-12-22')]),
            Assert::hydrate(Elements::class, ['statuses' => [Status::New], 'dates' => [new DateTimeImmutable('2026-12-22')]]),
        );
    }

    public function testElementsThatAreNotOfTheClass(): void
    {
        try {
            Assert::hydrate(Elements::class, ['statuses' => ['old'], 'kinds' => ['Any'], 'dates' => ['today', 5], 'lines' => [['sku' => 'A']]]);
            self::fail('No exception');
        } catch (ValidationException $exception) {
            self::assertSame(
                ['statuses[0]' => 'in', 'kinds[0]' => 'in', 'dates[0]' => 'any', 'dates[1]' => 'type', 'lines[0].qty' => 'exists'],
                array_combine(
                    array_map(static fn(Violation $violation): string => explode(' ', $violation->message)[0], $exception->violations),
                    array_map(static fn(Violation $violation): string => $violation->code, $exception->violations),
                ),
            );
        }
    }

    public function testDataThatFails(): void
    {
        try {
            Assert::hydrate(Line::class, ['sku' => 'a']);
            self::fail('No exception');
        } catch (ValidationException $exception) {
            self::assertSame("sku must match \"/^[A-Z0-9-]+$/\"\nqty must exist", $exception->getMessage());
        }

        $this->expectExceptionObject(new DomainException('2'));

        Assert::hydrate(Line::class, ['sku' => 'a'], static fn(array $violations): DomainException => new DomainException((string) \count($violations)));
    }

    /**
     * @throws ValidationException
     */
    public function testAParameterOfTheNameOfAPropertyTellsItsKey(): void
    {
        $made = Assert::hydrate(Unpromoted::class, ['p' => 5]);

        self::assertSame(5, $made->page);
        self::assertSame(['p' => 5], Assert::extract($made));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('p must be greater than 0');

        Assert::hydrate(Unpromoted::class, ['p' => -5]);
    }

    public function testACollectionOfDataThatDidNotPass(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/^The data did not pass the rules of .+Members: /');

        Hydration::build(Team::class, ['title' => 'red', 'members' => [42], 'roles' => [], 'ids' => [], 'seats' => []], new Once());
    }

    public function testADateThatDidNotPass(): void
    {
        $this->expectExceptionObject(new LogicException('"tomorrow at noon?" is not a date the rules let pass.'));

        Hydration::build(Event::class, [...self::EVENT, 'at' => 'tomorrow at noon?'], new Once());
    }

    public function testADateOfAFormatThatDidNotPass(): void
    {
        $this->expectExceptionObject(new LogicException('"2026-12-31" is not a date the rules let pass.'));

        Hydration::build(Event::class, [...self::EVENT, 'day' => '2026-12-31'], new Once());
    }

    /**
     * A child takes what its parent does: "self" is the parent.
     *
     * @throws ValidationException
     */
    public function testTheSelfOfATrait(): void
    {
        $wagon = Assert::hydrate(LastWagon::class, ['name' => 'last', 'next' => ['name' => 'first']]);

        self::assertInstanceOf(LastWagon::class, $wagon);
        self::assertSame(Wagon::class, $wagon->next === null ? null : $wagon->next::class);
        self::assertSame([], Assert::attributes(LastWagon::class)->violations(['name' => 'last', 'next' => new Wagon('first')]));
    }
}

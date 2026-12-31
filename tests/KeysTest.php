<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Attributes\Extraction;
use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Session;
use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Pruning;
use EugeneErg\Assert\Compilation\Runtime;
use EugeneErg\Assert\Compilation\Slot;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Attributes\Blueprint;
use EugeneErg\Assert\Attributes\Target;
use DateTimeImmutable;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\TypeRules;
use EugeneErg\Assert\Attributes\Field;
use EugeneErg\Assert\Attributes\From;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Attributes\KeyCase;
use EugeneErg\Assert\Attributes\Keys;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Category;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Kind;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Line;
use EugeneErg\Assert\Tests\Fixtures\Attributes\Order;
use EugeneErg\Assert\Tests\Fixtures\Collections\ByMember;
use EugeneErg\Assert\Tests\Fixtures\Collections\Member;
use EugeneErg\Assert\Tests\Fixtures\Collections\Team;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Closed;
use EugeneErg\Assert\Tests\Fixtures\Hydration\ClosedLine;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Customer;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Event;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Pascal;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Renamed;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Server;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Ticket;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Voucher;
use EugeneErg\Assert\Tests\Fixtures\Hydration\Snakes;
use EugeneErg\Assert\Tests\Fixtures\Hydration\BrokenSnakes;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Attributes\Count;
use EugeneErg\Assert\Attributes\Date;
use EugeneErg\Assert\Attributes\DateFormat;
use EugeneErg\Assert\Attributes\DateTime;
use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\Email;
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
use EugeneErg\Assert\Files;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Calls;
use EugeneErg\Assert\Attributes\GreaterThan;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Inspection;
use EugeneErg\Assert\Lookup\Waiting;
use EugeneErg\Assert\Promises\Hidden;
use EugeneErg\Assert\Promises\Inspector;
use EugeneErg\Assert\Promises\Step;
use EugeneErg\Assert\Attributes\Reading;
use EugeneErg\Assert\Attributes\Writing;

/**
 * Keys of the data that are not the names of the properties, and objects back to their data.
 *
 * @internal
 */
#[CoversClass(From::class)]
#[CoversClass(Keys::class)]
#[CoversClass(KeyCase::class)]
#[CoversClass(Field::class)]
#[CoversClass(ClassRules::class)]
#[CoversClass(TypeRules::class)]
#[CoversClass(Hydration::class)]
#[CoversClass(Extraction::class)]
#[CoversMethod(Assert::class, 'extract')]
#[UsesClass(Step::class)]
#[UsesClass(Inspector::class)]
#[UsesClass(Hidden::class)]
#[UsesClass(Waiting::class)]
#[UsesClass(Inspection::class)]
#[UsesClass(Compiled::class)]
#[UsesClass(GreaterThan::class)]
#[UsesClass(Assert::class)]
#[UsesClass(Builtins::class)]
#[UsesClass(Constraint::class)]
#[UsesClass(Count::class)]
#[UsesClass(Date::class)]
#[UsesClass(DateFormat::class)]
#[UsesClass(DateTime::class)]
#[UsesClass(Each::class)]
#[UsesClass(Email::class)]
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
#[UsesClass(\EugeneErg\Assert\Rules\Keys::class)]
#[UsesClass(Logic::class)]
#[CoversClass(Nested::class)]
#[UsesClass(Not::class)]
#[UsesClass(Predicate::class)]
#[UsesClass(Sequence::class)]
#[UsesClass(When::class)]
#[UsesClass(Types::class)]
#[UsesClass(Violation::class)]
#[UsesClass(ValidationException::class)]
#[UsesClass(Files::class)]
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
#[UsesClass(Inward::class)]
final class KeysTest extends TestCase
{
    private const array CUSTOMER = [
        'first_name' => 'Ann',
        'mail' => 'ann@example.com',
        'min_order_qty' => 1,
        'max_order_qty' => 5,
        'kind' => 'Retail',
        'born_on' => '2000-01-31',
        'seen_at' => '2026-12-12T10:00:00+00:00',
        'ref' => 'abc',
    ];

    #[DataProvider('provideCasesCases')]
    public function testCases(KeyCase $case, string $name, string $key): void
    {
        self::assertSame($key, $case->of($name));
    }

    /**
     * @return iterable<string, array{KeyCase, string, string}>
     */
    public static function provideCasesCases(): iterable
    {
        yield 'snake' => [KeyCase::Snake, 'userId', 'user_id'];

        yield 'snake, a run of capitals' => [KeyCase::Snake, 'HTTPServerName', 'http_server_name'];

        yield 'snake, capitals at the end' => [KeyCase::Snake, 'userID', 'user_id'];

        yield 'snake, digits' => [KeyCase::Snake, 'line2Total', 'line2_total'];

        yield 'snake, one word' => [KeyCase::Snake, 'name', 'name'];

        yield 'kebab' => [KeyCase::Kebab, 'firstName', 'first-name'];

        yield 'pascal' => [KeyCase::Pascal, 'firstName', 'FirstName'];
    }

    public function testTheKeysOfAClass(): void
    {
        self::assertSame([
            'referenceCode' => 'ref',
            'firstName' => 'first_name',
            'emailAddress' => 'mail',
            'minOrderQty' => 'min_order_qty',
            'maxOrderQty' => 'max_order_qty',
            'kind' => 'kind',
            'bornOn' => 'born_on',
            'seenAt' => 'seen_at',
        ], ClassRules::keys(Customer::class));
        self::assertSame(['HTTPServerName' => 'http-server-name', 'userID' => 'user-id'], ClassRules::keys(Server::class));
        self::assertSame(['userName' => 'UserName'], ClassRules::keys(Pascal::class));
        self::assertSame(['number' => 'n'], ClassRules::keys(Ticket::class));
        self::assertSame(['sku' => 'sku', 'qty' => 'qty', 'limit' => 'limit'], ClassRules::keys(Line::class));
    }

    public function testChecksByTheKeys(): void
    {
        self::assertSame([], self::messages(Assert::attributes(Customer::class)->violations(self::CUSTOMER)));
        self::assertSame([
            'ref must be of type string, null given',
            'length of first_name must be greater than or equal to 1',
            'mail must be an email address',
            'max_order_qty must be greater than or equal to min_order_qty',
            'kind must be one of ["Retail", "Wholesale"]',
        ], self::messages(Assert::attributes(Customer::class)->violations([
            ...self::CUSTOMER,
            'first_name' => '',
            'mail' => 'no',
            'max_order_qty' => 0,
            'kind' => 'retail',
            'ref' => null,
            'firstName' => 'ignored',
        ])));
        self::assertSame(['UserName must exist'], self::messages(Assert::attributes(Pascal::class)->violations(['user_name' => 'Ann'])));
    }

    /**
     * @throws ValidationException
     */
    public function testBuiltFromTheKeys(): void
    {
        $customer = Assert::hydrate(Customer::class, self::CUSTOMER);

        self::assertSame('Ann', $customer->firstName);
        self::assertSame('ann@example.com', $customer->emailAddress);
        self::assertSame(5, $customer->maxOrderQty);
        self::assertSame(Kind::Retail, $customer->kind);
        self::assertEquals(new DateTimeImmutable('2000-01-31 00:00:00'), $customer->bornOn);
        self::assertSame('ABC', $customer->referenceCode);
        self::assertSame(7, Assert::hydrate(Ticket::class, ['n' => 7, 'number' => 9])->number());
        self::assertSame(0, Assert::hydrate(Ticket::class, ['number' => 9])->number());
        self::assertSame(3, Assert::hydrate(Voucher::class, ['order_number' => 3, 'orderNumber' => 4])->orderNumber());
    }

    /**
     * @throws ValidationException
     */
    public function testNoOtherKeys(): void
    {
        $closed = Assert::hydrate(Closed::class, ['order_id' => 'a', 'secret' => 5]);

        self::assertSame(5, $closed->secret());
        self::assertSame([], Assert::attributes(Closed::class)->violations(Assert::extract($closed)));
        self::assertSame(['note' => 'note', 'theSku' => 'theSku'], ClassRules::keys(ClosedLine::class));

        // for the bridges: the keys are a list, in the rule about an array only
        $rule = (new Nested(Assert::value(), ClosedLine::class))->rule();
        self::assertInstanceOf(AllOf::class, $rule);
        self::assertEquals(new \EugeneErg\Assert\Rules\Keys(Assert::value(), [], ['note', 'theSku']), $rule->rules[2] ?? null);
        self::assertNotSame($rule, ClassRules::of(ClosedLine::class));

        $this->expectExceptionMessage('prioritty must not exist');

        Assert::hydrate(Closed::class, ['order_id' => 'a', 'prioritty' => 'high']);
    }

    /**
     * @throws ValidationException
     */
    public function testBackToTheData(): void
    {
        $customer = Assert::hydrate(Customer::class, self::CUSTOMER);

        self::assertSame([...self::CUSTOMER, 'ref' => 'ABC'], self::sorted(Assert::extract($customer), self::CUSTOMER));
        self::assertSame(['http-server-name' => 'a', 'user-id' => 1], Assert::extract(new Server('a', 1)));
    }

    /**
     * @throws ValidationException
     */
    public function testRoundTrips(): void
    {
        $order = ['id' => 'a', 'minQty' => 1, 'maxQty' => 5, 'lines' => [['sku' => 'A', 'qty' => 2, 'limit' => 10]], 'status' => 'paid', 'at' => '2026-12-12T10:00:00+00:00', 'email' => null];
        $category = ['name' => 'a', 'children' => [['name' => 'b', 'children' => [], 'parent' => null]], 'parent' => null];

        self::assertSame($order, self::sorted(Assert::extract(Assert::hydrate(Order::class, $order)), $order));
        self::assertSame($category, Assert::extract(Assert::hydrate(Category::class, $category)));
    }

    /**
     * @throws ValidationException
     */
    public function testDatesInTheirFormats(): void
    {
        $event = Assert::hydrate(Event::class, ['day' => '31.12.2026', 'at' => '2026-12-12T10:00:00Z', 'item' => null, 'state' => 'new', 'code' => 'x', 'mutable' => '2026-01-02']);
        $data = Assert::extract($event);

        self::assertSame('31.12.2026', $data['day'] ?? null);
        self::assertSame('2026-12-12T10:00:00+00:00', $data['at'] ?? null);
        self::assertSame('2026-01-02', $data['mutable'] ?? null);
        self::assertSame('new', $data['state'] ?? null);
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
            'seats' => [null],
            'scores' => ['dev' => 1.5],
            'dates' => ['2026-12-12'],
        ]);
        $data = Assert::extract($team);

        self::assertSame([['name' => 'Ann']], $data['members'] ?? null);
        self::assertSame(['lead' => ['name' => 'Bob']], $data['roles'] ?? null);
        self::assertSame(['dev' => 1.5], $data['scores'] ?? null);
        self::assertSame(['2026-12-12T00:00:00+00:00'], $data['dates'] ?? null);
        self::assertSame([1, 2], $data['ids'] ?? null);
        self::assertSame([['name' => 'Ann']], Assert::extract($team->members));
        self::assertSame(['2026-12-12T00:00:00+00:00'], $team->dates === null ? null : Assert::extract($team->dates));
    }

    /**
     * The keys are of the data: an object has its properties by their names, and is told of by them.
     *
     * @throws ValidationException
     */
    public function testAnObjectIsReadByTheNamesOfItsProperties(): void
    {
        $good = new Renamed(5, 1, 2);
        $bad = new Renamed(50, 3, 2);
        $messages = ['limit must be less than or equal to 9', 'maxQty must be greater than minQty'];
        $rule = Assert::attributes(Renamed::class);

        foreach ([$rule, Assert::compile($rule)] as $checked) {
            self::assertSame([], $checked->violations($good));
            self::assertSame($messages, self::messages($checked->violations($bad)));
            self::assertSame(['LIMIT must be less than or equal to 9', 'max_qty must be greater than min_qty'], self::messages($checked->violations(['LIMIT' => 50, 'min_qty' => 3, 'max_qty' => 2])));
        }

        self::assertSame($good, Assert::hydrate(Renamed::class, $good));
        self::assertSame([], Assert::inspect(Renamed::class, $good)->violations);
        self::assertSame($messages, self::messages(Assert::inspect(Renamed::class, $bad)->violations));
    }

    /**
     * By its property or by a parameter that is none.
     */
    public function testAnObjectInTheData(): void
    {
        $holder = new class (new Renamed(5, 1, 2), new Renamed(5, 1, 2)) {
            public function __construct(#[From('first')] public Renamed $one, private Renamed $two) {}

            public function two(): Renamed
            {
                return $this->two;
            }
        };
        $rule = Assert::attributes($holder::class);

        self::assertSame([], $rule->violations($holder));
        self::assertSame([], $rule->violations(['first' => $holder->one, 'two' => $holder->two()]));
        self::assertSame(['first.limit must be less than or equal to 9'], self::messages($rule->violations(['first' => new Renamed(10, 1, 2), 'two' => $holder->two()])));
    }

    /**
     * The format of an attribute is of a string: a date that is made has none.
     */
    public function testADateThatIsMade(): void
    {
        $date = new DateTimeImmutable('2026-12-23');
        $dated = new class ($date, $date, $date, '2026-12-23') {
            public function __construct(
                #[Date]
                public DateTimeImmutable $day,
                #[DateTime]
                public ?DateTimeImmutable $time,
                #[DateFormat('d.m.Y')]
                public DateTimeImmutable|string $either,
                #[Date]
                public string $text,
            ) {}
        };
        $rule = Assert::attributes($dated::class);

        self::assertSame([], $rule->violations($dated));
        self::assertSame([], $rule->violations(['day' => $date, 'time' => null, 'either' => '23.12.2026', 'text' => '2026-12-23']));
        self::assertSame(
            ['day must be a date (YYYY-MM-DD)', 'time must be a date and time (RFC 3339)', 'either must be a date in the format d.m.Y', 'text must be of type string, DateTimeImmutable given'],
            self::messages($rule->violations(['day' => 'x', 'time' => 'x', 'either' => 'x', 'text' => $date])),
        );
    }

    /**
     * Only the format of a date is of a string alone, and only where the type has a date.
     */
    public function testADateThatIsMadeWhereAStringShouldBe(): void
    {
        $date = new DateTimeImmutable('2026-12-23');
        $class = new class ($date, $date) {
            public function __construct(#[Date] public mixed $any, #[Type('int')] public DateTimeImmutable $counted) {}
        };

        self::assertSame(
            ['any must be of type string, DateTimeImmutable given', 'counted must be of type int, DateTimeImmutable given'],
            self::messages(Assert::attributes($class::class)->violations($class)),
        );
    }

    public function testAFieldNamesAKeyWhileItsClassIsRead(): void
    {
        self::assertSame(['max_qty must be greater than or equal to min_qty'], self::messages(Assert::attributes(Snakes::class)->violations(['min_qty' => 2, 'max_qty' => 1])));
        self::assertSame(['minQty'], (new Field('minQty'))->ref()->path);
    }

    public function testAFieldNamesAKeyWhileItsClassIsReadEvenWhenReadingFails(): void
    {
        try {
            Assert::attributes(BrokenSnakes::class)->violations([]);
            self::fail('No exception');
        } catch (LogicException) {
            self::assertSame(['minQty'], (new Field('minQty'))->ref()->path);
        }
    }

    public function testAKeyThatNoArrayHolds(): void
    {
        $this->expectExceptionObject(new LogicException('A key of ' . ByMember::class . ' is no key of an array: ' . Member::class . '.'));

        Assert::extract(ByMember::fromPairs([[new Member('a'), 1]]));
    }

    public function testAnObjectOfPhp(): void
    {
        $object = new stdClass();
        $object->a = 1;

        self::assertSame(['a' => 1], Assert::extract($object));
        // a static property is not data; an object of PHP stays as it is
        self::assertSame(['inner' => $object], Assert::extract(new class ($object) {
            public static int $shared = 1;

            public function __construct(public object $inner) {}
        }));
    }

    /**
     * @param array<array-key, mixed> $data
     * @param array<array-key, mixed> $order
     *
     * @return array<array-key, mixed>
     */
    private static function sorted(array $data, array $order): array
    {
        return array_replace(array_intersect_key($order, $data), $data);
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

<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Promises\Hidden;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Session;
use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Attributes\Blueprint;
use EugeneErg\Assert\Attributes\Target;
use DateTimeImmutable;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Attributes\TypeRules;
use EugeneErg\Assert\Tests\Fixtures\Taken\Absent;
use EugeneErg\Assert\Tests\Fixtures\Taken\Base;
use EugeneErg\Assert\Tests\Fixtures\Taken\Linked;
use EugeneErg\Assert\Tests\Fixtures\Taken\LinkedBase;
use EugeneErg\Assert\Tests\Fixtures\Taken\LinkedChild;
use EugeneErg\Assert\Tests\Fixtures\Taken\LinkedHeir;
use EugeneErg\Assert\Tests\Fixtures\Taken\LinkedTwin;
use EugeneErg\Assert\Tests\Fixtures\Taken\Shared;
use EugeneErg\Assert\Tests\Fixtures\Taken\Card;
use EugeneErg\Assert\Tests\Fixtures\Taken\Cash;
use EugeneErg\Assert\Tests\Fixtures\Taken\Converted;
use EugeneErg\Assert\Tests\Fixtures\Taken\Payment;
use EugeneErg\Assert\Tests\Fixtures\Taken\Purse;
use EugeneErg\Assert\Tests\Fixtures\Taken\Rest;
use EugeneErg\Assert\Tests\Fixtures\Taken\Sealed;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Checks;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Compilation\Runtime;
use EugeneErg\Assert\Compilation\Slot;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Length;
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
use EugeneErg\Assert\Rules\Logic;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use EugeneErg\Assert\Types;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Attributes\DateFormat;
use EugeneErg\Assert\Attributes\KeyCase;
use EugeneErg\Assert\Attributes\Keys;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Pruning;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Calls;
use EugeneErg\Assert\Attributes\Reading;

/**
 * What a constructor takes is checked before it is called: by its types, public property or not.
 *
 * @internal
 */
#[CoversClass(ClassRules::class)]
#[CoversClass(Hydration::class)]
#[CoversClass(TypeRules::class)]
#[CoversClass(Compiler::class)]
#[UsesClass(Pruning::class)]
#[UsesClass(Assert::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Checks::class)]
#[UsesClass(Compiled::class)]
#[UsesClass(Builtins::class)]
#[UsesClass(Runtime::class)]
#[UsesClass(Slot::class)]
#[UsesClass(Context::class)]
#[UsesClass(Length::class)]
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
#[UsesClass(Logic::class)]
#[UsesClass(Nested::class)]
#[UsesClass(Each::class)]
#[UsesClass(Not::class)]
#[UsesClass(Predicate::class)]
#[UsesClass(Sequence::class)]
#[UsesClass(When::class)]
#[UsesClass(Types::class)]
#[UsesClass(ValidationException::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Constraint::class)]
#[UsesClass(DateFormat::class)]
#[UsesClass(KeyCase::class)]
#[UsesClass(Keys::class)]
#[UsesClass(\EugeneErg\Assert\Attributes\Length::class)]
#[UsesClass(Hot::class)]
#[CoversClass(Blueprint::class)]
#[CoversClass(Target::class)]
#[UsesClass(Reading::class)]
#[UsesClass(Calls::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Promise::class)]
#[UsesClass(Walk::class)]
#[UsesClass(Once::class)]
#[UsesClass(Findings::class)]
#[UsesClass(Session::class)]
#[UsesClass(Hidden::class)]
#[UsesClass(Inward::class)]
final class TakenTest extends TestCase
{
    use CompiledAssertions;

    /**
     * @param class-string            $class
     * @param array<array-key, mixed> $data
     * @param list<string>            $messages
     *
     * @throws ValidationException
     */
    #[DataProvider('provideDataThatDoNotFitCases')]
    public function testDataThatDoNotFit(string $class, array $data, array $messages): void
    {
        $rule = Assert::attributes($class);

        self::assertSame($messages, array_map(static fn(Violation $violation): string => $violation->message, $rule->violations($data)));
        self::assertCompiledAgrees($rule, $data, $messages);

        $this->expectException(ValidationException::class);

        Assert::hydrate($class, $data);
    }

    /**
     * @return iterable<string, array{class-string, array<array-key, mixed>, list<string>}>
     */
    public static function provideDataThatDoNotFitCases(): iterable
    {
        $by = ['by' => ['sum' => 1]];

        yield 'none of the classes' => [Payment::class, ['by' => ['iban' => 'x']], ['by.number must exist or by.sum must exist']];

        yield 'no array of the classes' => [Payment::class, ['by' => 5], ['by must be of type array|' . Card::class . ', int given or by must be of type array|' . Cash::class . ', int given']];

        yield 'neither a class nor an int' => [Payment::class, $by + ['fee' => ['sum' => 1]], ['fee must be of type int, array given or fee.number must exist']];

        yield 'neither a string nor false' => [Payment::class, $by + ['note' => true], ['note must be of type string, bool given or note must be identical to false']];

        yield 'not true' => [Payment::class, $by + ['agreed' => false], ['agreed must be identical to true']];

        yield 'private and plain parameters missing' => [Sealed::class, [], ['the_token must exist', 'the_count must exist']];

        yield 'private and plain parameters wrong' => [
            Sealed::class,
            ['the_token' => 'long', 'the_count' => '1', 'level' => null, 'parent' => ['the_token' => 'a']],
            [
                'length of the_token must be less than or equal to 3',
                'the_count must be of type int, string given',
                'parent.the_count must exist',
                'level must be of type int, null given',
            ],
        ];

        yield 'not of the type of the parameter' => [Converted::class, ['price' => ['sum' => 1], 'name' => 'A'], ['price must be of type int, array given']];

        yield 'the default of a property is not the parameter\'s' => [Converted::class, ['price' => 1], ['name must exist']];

        yield 'null for the property, not for the parameter' => [Converted::class, ['price' => 1, 'name' => null], ['name must be of type string, null given']];

        yield 'what the constructor makes, told wrong' => [Converted::class, ['price' => 1, 'name' => 'A', 'slug' => 5], ['slug must be of type string, int given']];
    }

    /**
     * @throws ValidationException
     */
    public function testDataThatFit(): void
    {
        self::assertEquals(new Payment(new Card('1')), Assert::hydrate(Payment::class, ['by' => ['number' => '1']]));
        self::assertEquals(
            new Payment(new Cash(1), new DateTimeImmutable('2026-12-22'), 'n', true, 5, new DateTimeImmutable('2026-12-31 00:00:00')),
            Assert::hydrate(Payment::class, ['by' => ['sum' => 1], 'at' => '2026-12-22', 'note' => 'n', 'fee' => 5, 'day' => '31.12.2026']),
        );
        self::assertSame('later', Assert::hydrate(Payment::class, ['by' => ['sum' => 1], 'at' => 'later'])->at);
        self::assertSame(
            ['a', 1, null, 2],
            Assert::hydrate(Sealed::class, ['the_token' => 'b', 'the_count' => 3, 'parent' => ['the_token' => 'a', 'the_count' => 1, 'level' => 2]])->all()[2]?->all(),
        );

        $converted = Assert::hydrate(Converted::class, ['price' => 5, 'name' => 'ABC']);
        self::assertEquals(new Cash(5), $converted->price);
        self::assertSame('abc', $converted->slug);
    }

    public function testAnObjectIsCheckedByItsProperties(): void
    {
        foreach ([new Converted(1, 'A'), new Sealed('long', 1)] as $object) {
            self::assertSame([], Assert::attributes($object::class)->violations($object));
            self::assertCompiledAgrees(Assert::attributes($object::class), $object, []);
        }
    }

    public function testTheSameRulesOnce(): void
    {
        self::assertNotNull(ClassRules::of(Shared::class));
        self::assertSame(ClassRules::of(Shared::class), ClassRules::ofArray(Shared::class));
    }

    /**
     * @throws ValidationException
     */
    public function testSelfIsTheClassThatSaysIt(): void
    {
        $child = Assert::hydrate(LinkedChild::class, ['more' => 1, 'next' => ['name' => 'a'], 'sibling' => ['more' => 2]]);

        self::assertSame(Linked::class, $child->next === null ? null : $child->next::class);
        self::assertInstanceOf(LinkedChild::class, $child->sibling);
        self::assertEquals(new Linked('b'), Assert::hydrate(LinkedTwin::class, ['name' => 'a', 'next' => ['name' => 'b']])->next);
        self::assertSame(
            ['next must be of type ' . LinkedBase::class . ', array given'],
            array_map(static fn(Violation $violation): string => $violation->message, Assert::attributes(LinkedHeir::class)->violations(['name' => 'a', 'next' => ['name' => 'b']])),
        );
    }

    /**
     * @throws ValidationException
     */
    public function testElementsOfSeveralClasses(): void
    {
        self::assertEquals(new Purse([new Cash(1), new Card('2')]), Assert::hydrate(Purse::class, [['sum' => 1], ['number' => '2']]));
    }

    /**
     * @throws ValidationException
     */
    public function testAClassThereIsNot(): void
    {
        self::assertSame('a', Assert::hydrate(Absent::class, ['of' => 'a'])->of);
        self::assertEquals(new Cash(1), Assert::hydrate(Absent::class, ['of' => ['sum' => 1]])->of);
    }

    public function testAClassNothingIsBuiltOf(): void
    {
        self::assertSame(['slug must exist'], array_map(static fn(Violation $violation): string => $violation->message, Assert::attributes(Base::class)->violations([])));
    }

    /**
     * @throws ValidationException
     */
    public function testTheRestOfTheArguments(): void
    {
        $this->expectExceptionObject(new LogicException(Rest::class . '::__construct() takes ...$names: no key of the data stands for the rest of the arguments.'));

        Assert::hydrate(Rest::class, ['names' => 'a']);
    }
}

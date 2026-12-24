<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Rules;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Context;
use Override;

/**
 * How much is told of the alternatives.
 *
 * @internal
 */
#[CoversClass(AnyOf::class)]
#[CoversClass(Violation::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class AnyOfTest extends TestCase
{
    /**
     * @param list<string> $told
     */
    #[DataProvider('provideWhatIsCommonCases')]
    public function testWhatIsCommon(Rule $rule, array $told): void
    {
        self::assertSame($told, self::messages($rule->violations([])));
    }

    /**
     * @return iterable<string, array{Rule, list<string>}>
     */
    public static function provideWhatIsCommonCases(): iterable
    {
        $wrong = self::wrong(...);

        yield 'nothing' => [Assert::any($wrong('a'), $wrong('b')), ['value must a or value must b']];

        yield 'one alternative' => [Assert::any(Assert::all($wrong('a'), $wrong('b'))), ['value must a and value must b']];

        yield 'some' => [
            Assert::any(Assert::all($wrong('a'), $wrong('c'), $wrong('d'), $wrong('e')), Assert::all($wrong('c'), $wrong('b'), $wrong('d'))),
            ['value must c', 'value must d', 'value must a and value must e or value must b'],
        ];

        yield 'all of one' => [Assert::any(Assert::all($wrong('a'), $wrong('c'), $wrong('d')), Assert::all($wrong('d'), $wrong('c'))), ['value must c', 'value must d']];

        yield 'not in the third' => [Assert::any($wrong('a'), $wrong('a'), $wrong('b')), ['value must a or value must a or value must b']];
    }

    public function testTheNearestOfTooMany(): void
    {
        $told = static fn(int $length, string ...$other): array => self::messages(Assert::any(self::wrong(str_repeat('a', $length)), Assert::all(...array_map(self::wrong(...), $other)))->violations());

        // "value must " and " or value must b" are 27
        self::assertCount(1, $told(10_000 - 27, 'b'));
        self::assertSame(10_000, \strlen($told(10_000 - 27, 'b')[0] ?? ''));
        self::assertSame(['value must b'], $told(10_000 - 26, 'b'));
        self::assertSame(['value must b', 'value must c'], $told(10_000, 'b', 'c'));

        // the first is the shortest of the two
        self::assertSame(['value must ' . str_repeat('a', 6000)], $told(6000, str_repeat('b', 6001)));
    }

    /**
     * Two questions in the same words are not one; the same question is.
     */
    public function testQuestions(): void
    {
        $question = new Violation('known', [], 'must be known');
        $same = new Violation('known', [], 'must be known');
        $any = static fn(Violation $one, Violation $other): Rule => Assert::any(self::fails($one, 'a'), self::fails($other, 'b'));

        self::assertSame(['must be known', 'a or b'], self::messages($any($question, $question)->check(Context::root(null))));
        self::assertSame(['must be known and a or must be known and b'], self::messages($any($question, $same)->check(Context::root(null))));

        // the same questions with the same "or"
        $or = static fn(Violation ...$of): Violation => Violation::anyOf(array_map(static fn(Violation $violation): array => [$violation, new Violation('x', [], 'c')], array_values($of)));
        self::assertSame(['must be known and c or must be known and c', 'a or b'], self::messages($any($or($question, $same), $or($question, $same))->check(Context::root(null))));
        self::assertCount(1, $any($or($question, $same), $or($question, $question))->check(Context::root(null)));

        // the nearest may be taken back
        $long = new Violation('x', [], str_repeat('a', 20_000));
        self::assertSame('any', $any($question, $long)->check(Context::root(null))[0]->code ?? null);
    }

    public function testWhatIsOpen(): void
    {
        $known = new Violation('known', [], 'must be known');
        $other = new Violation('type', [], 'must be an int');

        self::assertTrue($known->isOpen());
        self::assertFalse($other->isOpen());
        self::assertTrue((new Violation('type', [], 'must be checked', [Violation::OPEN => true]))->isOpen());
        self::assertFalse(Violation::anyOf([[$other], [$other, $other]])->isOpen());
        self::assertTrue(Violation::anyOf([[$other], [$other, $known]])->isOpen());
        self::assertTrue(Violation::anyOf([[Violation::anyOf([[$known]])], [$other]])->isOpen());
    }

    private static function wrong(string $expectation): Rule
    {
        return Assert::callback(Assert::value(), static fn(): bool => false, $expectation);
    }

    /**
     * Fails with the violation and one more.
     */
    private static function fails(Violation $violation, string $more): Rule
    {
        return new readonly class ($violation, new Violation('x', [], $more)) extends Rule {
            public function __construct(private Violation $violation, private Violation $more) {}

            #[Override]
            public function check(Context $context, bool $negated = false): array
            {
                return [$this->violation, $this->more];
            }
        };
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

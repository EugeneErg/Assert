<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Rules;

use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\When;
use EugeneErg\Assert\Violation;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Lookup\Questions;

/**
 * @internal
 */
#[CoversClass(When::class)]
#[UsesClass(Context::class)]
#[UsesClass(Rule::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Message::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Session::class)]
final class WhenTest extends TestCase
{
    /**
     * @param list<string> $expected codes of the violations, with "!" for negated ones
     */
    #[DataProvider('provideCheckCases')]
    public function testCheck(bool $condition, bool $then, ?bool $else, bool $negated, array $expected): void
    {
        $rule = new When(
            self::fact('if', $condition),
            self::fact('then', $then),
            $else === null ? null : self::fact('else', $else),
        );

        self::assertSame($expected, array_map(
            static fn(Violation $violation): string => ($violation->negated ? '!' : '') . $violation->code,
            $rule->check(Context::root(null), $negated),
        ));
    }

    /**
     * @return iterable<string, array{bool, bool, ?bool, bool, list<string>}>
     */
    public static function provideCheckCases(): iterable
    {
        yield 'condition holds, then holds' => [true, true, false, false, []];

        yield 'condition holds, then fails' => [true, false, true, false, ['then']];

        yield 'condition fails, else holds' => [false, false, true, false, []];

        yield 'condition fails, else fails' => [false, true, false, false, ['else']];

        yield 'condition fails, no else' => [false, false, null, false, []];

        yield 'negated: condition holds, then holds' => [true, true, null, true, ['!then']];

        yield 'negated: condition holds, then fails' => [true, false, null, true, []];

        yield 'negated: condition fails, else holds' => [false, true, true, true, ['!else']];

        yield 'negated: condition fails, else fails' => [false, true, false, true, []];

        yield 'negated: condition fails, no else' => [false, true, null, true, ['if']];
    }

    public function testProperties(): void
    {
        $if = self::fact('if', true);
        $then = self::fact('then', true);
        $rule = new When($if, $then);

        self::assertSame($if, $rule->condition);
        self::assertSame($then, $rule->then);
        self::assertNull($rule->else);
        self::assertSame([], $rule->check(Context::root(null)));
    }

    /**
     * A rule that holds or fails regardless of the data.
     */
    private static function fact(string $name, bool $holds): Rule
    {
        return new readonly class ($name, $holds) extends Rule {
            public function __construct(private string $name, private bool $holds) {}

            #[Override]
            public function check(Context $context, bool $negated = false): array
            {
                return $this->holds !== $negated ? [] : [new Violation($this->name, [], $this->name, negated: $negated)];
            }
        };
    }
}

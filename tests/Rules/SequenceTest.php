<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Rules;

use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Logic;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Violation;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use EugeneErg\Assert\Tests\ViolationAssertions;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Lookup\Questions;

/**
 * @internal
 */
#[CoversClass(Sequence::class)]
#[UsesClass(Context::class)]
#[UsesClass(Logic::class)]
#[UsesClass(Rule::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Message::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Session::class)]
final class SequenceTest extends TestCase
{
    use ViolationAssertions;

    public function testRulesAreAList(): void
    {
        $a = self::fact('a', true);
        $b = self::fact('b', true);
        $c = self::fact('c', true);

        self::assertSame([$a, $b, $c], (new Sequence($a, ...['x' => $b, 'y' => $c]))->rules);
    }

    public function testStopsAtTheFirstFailure(): void
    {
        $rule = new Sequence(self::fact('a', true), self::fact('b', false), self::fact('c', false));

        self::assertViolations([new Violation('b', [], 'b')], $rule->check(Context::root(null)));
        self::assertSame([], (new Sequence(self::fact('a', true), self::fact('b', true)))->check(Context::root(null)));
    }

    public function testReportsEveryViolationOfTheFailedRule(): void
    {
        $two = new readonly class extends Rule {
            #[Override]
            public function check(Context $context, bool $negated = false): array
            {
                return [new Violation('a', [], 'a'), new Violation('b', [], 'b')];
            }
        };

        self::assertViolations([new Violation('a', [], 'a'), new Violation('b', [], 'b')], (new Sequence($two))->check(Context::root(null)));
    }

    public function testNegated(): void
    {
        self::assertSame([], (new Sequence(self::fact('a', true), self::fact('b', false)))->check(Context::root(null), true));
        self::assertViolations(
            [Violation::anyOf([[new Violation('a', [], 'a', negated: true)], [new Violation('b', [], 'b', negated: true)]])],
            (new Sequence(self::fact('a', true), self::fact('b', true)))->check(Context::root(null), true),
        );
    }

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

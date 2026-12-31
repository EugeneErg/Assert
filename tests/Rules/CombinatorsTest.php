<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Rules;

use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Pruning;
use EugeneErg\Assert\Compilation\Runtime;
use EugeneErg\Assert\Compilation\Slot;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\Logic;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Types;
use EugeneErg\Assert\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Generator;
use Override;
use stdClass;
use EugeneErg\Assert\Tests\ViolationAssertions;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Compilation\Calls;

/**
 * @internal
 */
#[CoversClass(AllOf::class)]
#[CoversClass(AnyOf::class)]
#[CoversClass(Each::class)]
#[CoversClass(Logic::class)]
#[CoversClass(Not::class)]
#[UsesClass(Calls::class)]
#[UsesClass(Context::class)]
#[UsesClass(Guards::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Rule::class)]
#[UsesClass(Types::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Message::class)]
#[UsesClass(Hot::class)]
#[UsesClass(Compiler::class)]
#[UsesClass(Pruning::class)]
#[UsesClass(Runtime::class)]
#[UsesClass(Slot::class)]
#[UsesClass(Builtins::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Session::class)]
final class CombinatorsTest extends TestCase
{
    use ViolationAssertions;

    public function testNotFlipsNegation(): void
    {
        self::assertSame([], (new Not(self::fact('a', false)))->check(Context::root(null)));
        self::assertViolations([self::violation('a', true)], (new Not(self::fact('a', true)))->check(Context::root(null)));
        self::assertSame([], (new Not(self::fact('a', true)))->check(Context::root(null), true));
    }

    public function testAllOf(): void
    {
        $rules = [self::fact('a', false), self::fact('b', true), self::fact('c', false)];
        $rule = new AllOf(...$rules);

        self::assertSame($rules, $rule->rules);
        self::assertViolations([self::violation('a', false), self::violation('c', false)], $rule->check(Context::root(null)));
        self::assertSame([], $rule->check(Context::root(null), true));
        self::assertViolations(
            [Violation::anyOf([[self::violation('a', true)]])],
            (new AllOf(self::fact('a', true)))->check(Context::root(null), true),
        );
    }

    public function testRulesAreAList(): void
    {
        $a = self::fact('a', true);
        $b = self::fact('b', true);
        $c = self::fact('c', true);

        self::assertSame([$a, $b, $c], (new AllOf($a, ...['x' => $b, 'y' => $c]))->rules);
        self::assertSame([$a, $b, $c], (new AnyOf($a, ...['x' => $b, 'y' => $c]))->rules);
    }

    public function testAnyOf(): void
    {
        $rule = new AnyOf(self::fact('a', false), self::fact('b', false));

        self::assertViolations(
            [Violation::anyOf([[self::violation('a', false)], [self::violation('b', false)]])],
            $rule->check(Context::root(null)),
        );
        self::assertSame([], (new AnyOf(self::fact('a', false), self::fact('b', true)))->check(Context::root(null)));
        self::assertViolations(
            [self::violation('b', true)],
            (new AnyOf(self::fact('a', false), self::fact('b', true)))->check(Context::root(null), true),
        );
    }

    public function testLogicAnyStopsAtFirstPass(): void
    {
        $counter = new class {
            public int $calls = 0;
        };
        $pass = new readonly class ($counter) extends Rule {
            public function __construct(private object $counter) {}

            #[Override]
            public function check(Context $context, bool $negated = false): array
            {
                \assert(property_exists($this->counter, 'calls') && \is_int($this->counter->calls));
                ++$this->counter->calls;

                return [];
            }
        };
        $root = Context::root(null);

        self::assertNull(Logic::any([[$pass, $root], [$pass, $root]], false));
        self::assertSame(1, $counter->calls);
        self::assertSame([], Logic::any([], false));
        self::assertSame([], Logic::all([], false));
    }

    public function testLogicPassesNegationAndContext(): void
    {
        $root = Context::root(null);
        $child = $root->element(0, null);
        $a = self::fact('a', true);

        self::assertViolations([self::violation('a', true)], Logic::all([[$a, $root]], true));
        self::assertEquals([[self::violation('a', true)]], Logic::any([[$a, $root]], true));
        self::assertSame([[$a, $root], [$a, $root]], Logic::in([$a, $a], $root));
        self::assertViolations(
            [new Violation('true', [0], 'NULL')],
            Logic::all([[self::mustBeTrue(), $child]], false),
        );
    }

    public function testEach(): void
    {
        $rule = new Each(new Ref(), self::mustBeTrue());

        self::assertFalse($rule->some);
        self::assertSame([], $rule->check(Context::root([true, true])));
        self::assertViolations(
            [new Violation('true', [1], 'false'), new Violation('true', [2], 'false')],
            $rule->check(Context::root([true, false, false])),
        );
        self::assertViolations(
            [new Violation(Violation::SOME, [], 'value must contain at least one element', ['value' => []], true)],
            $rule->check(Context::root([]), true),
        );
    }

    public function testSome(): void
    {
        $rule = new Each(new Ref(0, 'list'), self::mustBeTrue(), true);

        self::assertSame([], $rule->check(Context::root(['list' => [false, true]])));
        self::assertViolations(
            [Violation::anyOf([[new Violation('true', ['list', 0], 'false')]])],
            $rule->check(Context::root(['list' => [false]])),
        );
        self::assertViolations(
            [new Violation(Violation::SOME, ['list'], 'list must contain at least one element', ['value' => []])],
            $rule->check(Context::root(['list' => []])),
        );
        self::assertViolations(
            [new Violation('true', ['list', 0], 'true', negated: true)],
            $rule->check(Context::root(['list' => [true, false]]), true),
        );
    }

    public function testEachUsesPositionForKeysThatCannotBePaths(): void
    {
        $elements = (static function (): Generator {
            yield new stdClass() => false;

            yield 'k' => false;

            yield 1.5 => false;
        })();

        self::assertSame(
            [[0], ['k'], [2]],
            array_map(static fn(Violation $violation): array => $violation->path, (new Each(new Ref(), self::mustBeTrue()))->check(Context::root($elements))),
        );
    }

    public function testSomeUsesPositionForKeysThatCannotBePaths(): void
    {
        $elements = (static function (): Generator {
            yield new stdClass() => false;

            yield 'k' => false;

            yield 1.5 => false;
        })();
        $violations = (new Each(new Ref(), self::mustBeTrue(), true))->check(Context::root($elements));

        self::assertCount(1, $violations);
        self::assertArrayHasKey(0, $violations);
        self::assertSame(
            [[0], ['k'], [2]],
            array_map(static fn(array $alternative): array => array_merge(...array_map(static fn(Violation $violation): array => $violation->path, $alternative)), $violations[0]->alternatives),
        );
    }

    public function testNegatedAnyOfReportsEveryRule(): void
    {
        self::assertViolations(
            [self::violation('a', true), self::violation('b', true)],
            (new AnyOf(self::fact('a', true), self::fact('b', true)))->check(Context::root(null), true),
        );
    }

    public function testEachNeedsIterable(): void
    {
        self::assertViolations(
            [new Violation(Violation::INVALID, ['list'], 'list must be of type iterable, int given', ['value' => 1, 'rule' => 'each'])],
            (new Each(new Ref(0, 'list'), self::mustBeTrue()))->check(Context::root(['list' => 1])),
        );
        self::assertViolations(
            [new Violation(Violation::INVALID, [], 'value must be of type iterable, null given', ['value' => null, 'rule' => Violation::SOME])],
            (new Each(new Ref(), self::mustBeTrue(), true))->check(Context::root(null), true),
        );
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

    private static function violation(string $name, bool $negated): Violation
    {
        return new Violation($name, [], $name, negated: $negated);
    }

    /**
     * The element must be true; the message is the element itself.
     */
    private static function mustBeTrue(): Rule
    {
        return new readonly class extends Rule {
            #[Override]
            public function check(Context $context, bool $negated = false): array
            {
                return ($context->value === true) !== $negated
                    ? []
                    : [new Violation('true', $context->path, var_export($context->value, true), negated: $negated)];
            }
        };
    }
}

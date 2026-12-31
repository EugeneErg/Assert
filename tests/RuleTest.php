<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Session;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use DomainException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Override;
use PHPUnit\Framework\TestCase;
use EugeneErg\Assert\Lookup\Questions;

/**
 * @internal
 */
#[CoversClass(Rule::class)]
#[CoversClass(ValidationException::class)]
#[CoversClass(Violation::class)]
#[UsesClass(Context::class)]
#[UsesClass(Message::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Session::class)]
final class RuleTest extends TestCase
{
    use ViolationAssertions;

    /**
     * @throws ValidationException
     */
    public function testPassingRule(): void
    {
        $rule = self::rule([]);

        self::assertSame([], $rule->violations('data'));
        self::assertTrue($rule->validate('data'));
        $rule->assert('data');
    }

    public function testRuleGetsTheDataAsRoot(): void
    {
        $rule = new readonly class extends Rule {
            #[Override]
            public function check(Context $context, bool $negated = false): array
            {
                return [new Violation('seen', $context->path, \is_string($context->value) ? $context->value : '', negated: $negated)];
            }
        };

        self::assertViolations([new Violation('seen', [], 'data')], $rule->violations('data'));
    }

    public function testFailingRule(): void
    {
        $violations = [new Violation('a', [], 'first'), new Violation('b', ['x'], 'second')];
        $rule = self::rule($violations);

        self::assertFalse($rule->validate());

        try {
            $rule->assert();
            self::fail('No exception');
        } catch (ValidationException $exception) {
            self::assertSame('first' . PHP_EOL . 'second', $exception->getMessage());
            self::assertSame($violations, $exception->violations);
        }
    }

    /**
     * @throws ValidationException
     */
    public function testCustomMessage(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Bad input');

        self::rule([new Violation('a', [], 'first')])->assert(null, 'Bad input');
    }

    public function testAnExceptionOfItsOwn(): void
    {
        $violations = [new Violation('a', [], 'first')];
        $made = new DomainException('rejected');

        try {
            self::rule($violations)->assert(null, static function (array $given) use ($violations, $made): DomainException {
                self::assertSame($violations, $given);

                return $made;
            });
            self::fail('No exception');
        } catch (DomainException $exception) {
            self::assertSame($made, $exception);
        }

        // a rule that holds makes no exception
        self::rule([])->assert(null, static fn(array $given): DomainException => throw new LogicException('called'));
    }

    public function testTemplate(): void
    {
        $plain = new Violation('a', ['x'], 'x is bad');
        $templated = Violation::of('b', ['y'], new Message('{subject} must be {n}', ['subject' => 'y', 'n' => '1']), ['value' => 2], true);

        self::assertSame('x is bad', $plain->template);
        self::assertSame([], $plain->arguments);
        self::assertSame('b', $templated->code);
        self::assertSame(['y'], $templated->path);
        self::assertSame('y must be 1', $templated->message);
        self::assertSame('{subject} must be {n}', $templated->template);
        self::assertSame(['subject' => 'y', 'n' => '1'], $templated->arguments);
        self::assertSame(['value' => 2], $templated->parameters);
        self::assertTrue($templated->negated);
        self::assertSame([], $templated->alternatives);
        self::assertSame([], $templated->paths);
        self::assertSame([], $plain->paths);
        self::assertSame([], Violation::of('c', [], new Message('m'))->paths);
        self::assertSame(['limit' => ['b'], 'subject' => ['z']], Violation::of('c', ['a'], new Message('m'), paths: ['limit' => ['b'], 'subject' => ['z']])->paths);
        self::assertSame(['limit' => ['b']], Violation::of('c', [], new Message('m'), paths: ['limit' => ['b']])->paths);
        self::assertFalse(Violation::of('c', [], new Message('m'))->negated);
        self::assertSame([], Violation::of('c', [], new Message('m'))->parameters);
    }

    public function testAnyOf(): void
    {
        $a = new Violation('a', [], 'A');
        $b = new Violation('b', [], 'B');
        $c = new Violation('c', [], 'C');

        self::assertEquals(
            new Violation(Violation::ANY, [], 'A and B or C', alternatives: [[$a, $b], [$c]]),
            Violation::anyOf([[$a, $b], [$c]]),
        );
    }

    /**
     * @param list<Violation> $violations
     */
    private static function rule(array $violations): Rule
    {
        return new readonly class ($violations) extends Rule {
            /**
             * @param list<Violation> $violations
             */
            public function __construct(private array $violations) {}

            #[Override]
            public function check(Context $context, bool $negated = false): array
            {
                return $this->violations;
            }
        };
    }
}

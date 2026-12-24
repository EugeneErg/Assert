<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Check;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Observer;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Tests\Fixtures\Observed\Circle;
use EugeneErg\Assert\Tests\Fixtures\Observed\Drawing;
use EugeneErg\Assert\Tests\Fixtures\Observed\Notes;
use EugeneErg\Assert\Tests\Fixtures\Observed\Square;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Watch;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @internal
 */
#[CoversClass(Assert::class)]
#[CoversClass(Check::class)]
#[CoversClass(Compiled::class)]
#[CoversClass(Rule::class)]
#[CoversClass(Watch::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class ObserverTest extends TestCase
{
    #[Override]
    protected function tearDown(): void
    {
        Assert::observe(null);
    }

    /**
     * @throws ValidationException
     */
    public function testEveryCheckIsToldOf(): void
    {
        $rule = Assert::isInt(Assert::value());
        $notes = self::observed();

        self::assertSame([], $rule->violations(1));
        self::assertTrue($rule->validate(2));
        $rule->assert(3);
        self::assertFalse($rule->validate('x'));

        self::assertSame([[1, 0], [2, 0], [3, 0], ['x', 1]], $notes->told());
        self::assertSame([$rule, $rule, $rule, $rule], array_map(static fn(Check $check): Rule => $check->rule, $notes->checks));
        self::assertSame(['type'], array_column($notes->at(3)->violations, 'code'));
    }

    public function testAllTheViolationsAreGivenAndTold(): void
    {
        $rule = Assert::each(Assert::value(), Assert::isInt(Assert::value()));
        $notes = self::observed();
        $violations = $rule->violations(['x', 1, 'y']);

        self::assertSame([[0], [2]], array_column($violations, 'path'));
        self::assertSame($violations, $notes->at(0)->violations);
    }

    public function testItIsToldBeforeTheException(): void
    {
        $notes = self::observed();

        try {
            Assert::isInt(Assert::value())->assert('x');
            self::fail('a string is no int');
        } catch (ValidationException $exception) {
            self::assertSame($exception->violations, $notes->at(0)->violations);
        }
    }

    public function testTheTimeOfTheCheck(): void
    {
        $notes = self::observed();
        $start = microtime(true);
        Assert::callback(Assert::value(), static function (): bool {
            usleep(2000);

            return true;
        }, 'be slow')->validate(1);
        $all = (microtime(true) - $start) * 1000;

        self::assertGreaterThanOrEqual(2, $notes->at(0)->milliseconds);
        self::assertLessThanOrEqual($all, $notes->at(0)->milliseconds);
    }

    /**
     * @throws ValidationException
     */
    public function testBuildingAnObjectIsOneCheck(): void
    {
        $data = ['shape' => ['side' => 2]];
        $notes = self::observed();

        self::assertEquals(new Drawing(new Square(2)), Assert::hydrate(Drawing::class, $data));
        self::assertEquals(new Drawing(new Circle(3)), Assert::hydrate(Drawing::class, ['shape' => ['radius' => 3]]));
        self::assertSame([[$data, 0], [['shape' => ['radius' => 3]], 0]], $notes->told());
        self::assertEquals(new Nested(Assert::value(), Drawing::class), $notes->at(0)->rule);
    }

    public function testACheckWithinAnotherIsAPartOfIt(): void
    {
        $inner = Assert::isInt(Assert::value());
        $outer = Assert::callback(Assert::value(), static fn(mixed $value): bool => $inner->validate($value), 'be an int');
        $notes = self::observed();

        self::assertFalse($outer->validate('x'));
        self::assertTrue($inner->validate(1));
        self::assertSame([['x', 1], [1, 0]], $notes->told());
        self::assertSame($outer, $notes->at(0)->rule);
    }

    public function testACompiledRuleIsOneCheck(): void
    {
        $rule = Assert::compile(Assert::isInt(Assert::value()));
        $notes = self::observed();

        self::assertTrue($rule->validate(1));
        self::assertFalse($rule->validate('x'));
        self::assertTrue($rule->closure()(2));
        self::assertSame([[1, 0], ['x', 1]], $notes->told());
        self::assertSame($rule, $notes->at(1)->rule);
    }

    public function testWhatTheObserverChecksIsNotTold(): void
    {
        $observer = new class implements Observer {
            public int $told = 0;

            #[Override]
            public function checked(Check $check): void
            {
                ++$this->told;
                $check->rule->validate($check->data);
            }
        };
        Assert::observe($observer);
        Assert::isInt(Assert::value())->validate(1);
        Assert::isInt(Assert::value())->validate(1);

        self::assertSame(2, $observer->told);
    }

    public function testACheckThatThrowsIsNotTold(): void
    {
        $notes = self::observed();

        try {
            Assert::callback(Assert::value(), static fn(): bool => throw new RuntimeException('no database'), 'be known')->validate(1);
            self::fail('the exception of the callback');
        } catch (RuntimeException $exception) {
            self::assertSame('no database', $exception->getMessage());
        }

        Assert::isInt(Assert::value())->validate(2);
        self::assertSame([[2, 0]], $notes->told());
    }

    public function testTheOneBeforeIsGivenBack(): void
    {
        $first = new Notes();
        $second = new Notes();

        self::assertNull(Assert::observe($first));
        self::assertSame($first, Assert::observe($second));
        Assert::isInt(Assert::value())->validate(1);
        self::assertSame($second, Assert::observe(null));
        Assert::isInt(Assert::value())->validate(2);

        self::assertSame([[], [[1, 0]]], [$first->told(), $second->told()]);
    }

    private static function observed(): Notes
    {
        $notes = new Notes();
        Assert::observe($notes);

        return $notes;
    }
}

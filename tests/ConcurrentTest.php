<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Attributes\Reading;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Session;
use EugeneErg\Assert\Tests\Fixtures\Concurrent\Order;
use EugeneErg\Assert\Tests\Fixtures\Concurrent\Part;
use EugeneErg\Assert\Tests\Fixtures\Concurrent\Payment;
use EugeneErg\Assert\Tests\Fixtures\Observed\Notes;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use EugeneErg\Assert\Watch;
use Fiber;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * A rule that asks a database waits, and in a server of fibers or coroutines another check goes on meanwhile: neither
 * knows anything of the other.
 *
 * @internal
 */
#[CoversClass(Session::class)]
#[CoversClass(Context::class)]
#[CoversClass(Run::class)]
#[CoversClass(Walk::class)]
#[CoversClass(Once::class)]
#[CoversClass(Reading::class)]
#[CoversClass(Hydration::class)]
#[CoversClass(Watch::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class ConcurrentTest extends TestCase
{
    #[Override]
    protected function tearDown(): void
    {
        Assert::observe(null);
    }

    /**
     * @param Closure(int): mixed $data the data of a check that waits so many times
     * @param list<string>        $told
     */
    #[DataProvider('provideTwoChecksAtOnceCases')]
    public function testTwoChecksAtOnce(Rule $rule, Closure $data, array $told): void
    {
        $check = static fn(int $waits): Closure => static fn(): array => self::messages($rule->violations($data($waits)));

        self::assertSame([$told], self::atOnce($check(2)));

        for ($one = 0; $one < 4; ++$one) {
            for ($other = 0; $other < 4; ++$other) {
                self::assertSame([$told, $told], self::atOnce($check($one), $check($other)), "one waits {$one} times, the other {$other}");
            }
        }
    }

    /**
     * @return iterable<string, array{Rule, Closure(int): mixed, list<string>}>
     */
    public static function provideTwoChecksAtOnceCases(): iterable
    {
        $rule = Assert::attributes(Order::class);

        yield 'what passes' => [$rule, static fn(int $waits): array => ['waits' => $waits, 'id' => 1, 'count' => 1], []];

        yield 'what is not known' => [$rule, static fn(int $waits): array => ['waits' => $waits, 'id' => 4, 'count' => 1], ['id must be known']];

        $part = new Part();
        $part->size = 0;
        $object = static fn(int $waits): Order => new Order($waits, 1, 1, [$part]);

        yield 'one object in the data of both' => [$rule, $object, ['parts[0].size must be greater than 0']];

        yield 'compiled' => [Assert::compile($rule), $object, ['parts[0].size must be greater than 0']];
    }

    public function testTwoObjectsAreBuiltAtOnce(): void
    {
        $build = static fn(int $net): Closure => static fn(): Payment => Assert::hydrate(Payment::class, ['net' => $net, 'tax' => 5]);
        $refused = static function (): array {
            try {
                return [Assert::hydrate(Payment::class, ['net' => 1, 'tax' => -5])];
            } catch (ValidationException $exception) {
                return self::messages($exception->violations);
            }
        };

        $made = self::atOnce($build(1), $refused, $build(2));
        self::assertCount(3, $made);
        [$one, $messages, $other] = $made;

        self::assertInstanceOf(Payment::class, $one);
        self::assertInstanceOf(Payment::class, $other);
        self::assertSame([1, 5, 2, 5], [$one->net->cents, $one->tax->cents, $other->net->cents, $other->tax->cents]);
        self::assertNotSame($one->tax, $other->tax);
        self::assertSame(['tax must be valid'], $messages);
    }

    /**
     * Each is told of once, and what is checked within it is not, in a fiber too.
     */
    public function testEachIsToldOf(): void
    {
        $order = Assert::attributes(Order::class);
        $rule = Assert::callback(Assert::value(), static fn(mixed $data): bool => $order->validate($data));
        $check = static fn(int $waits): Closure => static fn(): bool => $rule->validate(['waits' => $waits, 'id' => 1, 'count' => 1]);
        $notes = new Notes();
        Assert::observe($notes);

        self::assertSame([true, true, true], self::atOnce($check(2), $check(1), $check(3)));
        self::assertSame([1, 2, 3], array_map(static fn(array $told): mixed => $told[0]['waits'] ?? null, $notes->told())); // @phpstan-ignore offsetAccess.nonOffsetAccessible
    }

    /**
     * Each in a fiber of its own, going on in turn.
     *
     * @param Closure(): mixed ...$checks
     *
     * @return list<mixed>
     */
    private static function atOnce(Closure ...$checks): array
    {
        $fibers = array_map(static fn(Closure $check): Fiber => new Fiber($check), array_values($checks));

        foreach ($fibers as $fiber) {
            $fiber->start();
        }

        do {
            $left = array_filter($fibers, static fn(Fiber $fiber): bool => !$fiber->isTerminated());

            foreach ($left as $fiber) {
                $fiber->resume();
            }
        } while ($left !== []);

        return array_map(static fn(Fiber $fiber): mixed => $fiber->getReturn(), $fibers);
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

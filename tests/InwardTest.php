<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rules\Makes;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Tests\Fixtures\Growth\Aside;
use EugeneErg\Assert\Tests\Fixtures\Growth\Nothing;
use EugeneErg\Assert\Tests\Fixtures\Growth\One;
use EugeneErg\Assert\Tests\Fixtures\Growth\Taking;
use EugeneErg\Assert\Tests\Fixtures\Growth\Whole;
use EugeneErg\Assert\Tests\Fixtures\Growth\Wrong;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Inward::class)]
#[UsesNamespace('EugeneErg\Assert')]
final class InwardTest extends TestCase
{
    /**
     * @param Closure(): Rule $rule
     */
    #[DataProvider('provideARuleCases')]
    public function testARule(Closure $rule, bool $holds): void
    {
        self::assertSame($holds, Inward::holds($rule()));
    }

    /**
     * @return iterable<string, array{Closure(): Rule, bool}>
     */
    public static function provideARuleCases(): iterable
    {
        $around = static fn(): Rule => Assert::isInt(Assert::parent(1, 'a'));
        $inside = static fn(): Rule => Assert::isInt(Assert::ref('a'));

        // each kind of a rule with one that looks around at every place it has
        yield 'a type' => [$inside, true];

        yield 'a type of what is around' => [$around, false];

        yield 'a literal' => [static fn(): Rule => Assert::lessThan(1, Assert::ref('a')), true];

        yield 'an operand around' => [static fn(): Rule => Assert::lessThan(Assert::ref('a'), Assert::parent(1, 'b')), false];

        yield 'a length around' => [static fn(): Rule => Assert::lessThan(Assert::length(Assert::parent(1, 'b')), 5), false];

        yield 'all' => [static fn(): Rule => Assert::all($inside(), $inside()), true];

        yield 'all, one around' => [static fn(): Rule => Assert::all($inside(), $around()), false];

        yield 'any' => [static fn(): Rule => Assert::any($inside(), $inside()), true];

        yield 'any, one around' => [static fn(): Rule => Assert::any($inside(), $around()), false];

        yield 'a chain' => [static fn(): Rule => Assert::key('a')->isString()->length()->lessThan(5), true];

        yield 'a chain around' => [static fn(): Rule => Assert::that(Assert::parent(1, 'a'))->isString(), false];

        yield 'not' => [static fn(): Rule => Assert::not($inside()), true];

        yield 'not, around' => [static fn(): Rule => Assert::not($around()), false];

        yield 'compiled' => [static fn(): Rule => Assert::compile($inside()), true];

        yield 'compiled, around' => [static fn(): Rule => Assert::compile($around()), false];

        yield 'when' => [static fn(): Rule => Assert::when($inside(), $inside()), true];

        yield 'when with else' => [static fn(): Rule => Assert::when($inside(), $inside(), $inside()), true];

        yield 'when, the condition around' => [static fn(): Rule => Assert::when($around(), $inside()), false];

        yield 'when, then around' => [static fn(): Rule => Assert::when($inside(), $around()), false];

        yield 'when, else around' => [static fn(): Rule => Assert::when($inside(), $inside(), $around()), false];

        // an element of a.b has b, a and the value above it
        yield 'each, up to the value' => [static fn(): Rule => Assert::each(Assert::ref('a', 'b'), Assert::isInt(Assert::parent(3, 'c'))), true];

        yield 'each, above the value' => [static fn(): Rule => Assert::each(Assert::ref('a', 'b'), Assert::isInt(Assert::parent(4, 'c'))), false];

        yield 'each of what is around' => [static fn(): Rule => Assert::each(Assert::parent(1, 'a'), Assert::isInt(Assert::value())), false];

        // a list beside the element: up to a, down to b, and to its element
        yield 'each in each, up to the value' => [static fn(): Rule => Assert::each(Assert::ref('a'), Assert::each(Assert::parent(1, 0, 'b'), Assert::isInt(Assert::parent(4)))), true];

        yield 'each in each, above the value' => [static fn(): Rule => Assert::each(Assert::ref('a'), Assert::each(Assert::parent(1, 0, 'b'), Assert::isInt(Assert::parent(5)))), false];

        yield 'each key' => [static fn(): Rule => Assert::eachKey(Assert::ref('a'), Assert::isString(Assert::value())), true];

        yield 'each key, around' => [static fn(): Rule => Assert::eachKey(Assert::parent(1, 'a'), Assert::isString(Assert::value())), false];

        yield 'each key by what is around' => [static fn(): Rule => Assert::eachKey(Assert::ref('a'), Assert::isInt(Assert::parent(3))), false];

        yield 'keys' => [static fn(): Rule => Assert::keys(Assert::ref('a'), ['b']), true];

        yield 'keys around' => [static fn(): Rule => Assert::keys(Assert::parent(1), ['b']), false];

        yield 'a question' => [static fn(): Rule => Assert::known(Assert::ref('a'), static fn(): array => [], with: ['b' => Assert::ref('b')]), true];

        yield 'a question around' => [static fn(): Rule => Assert::known(Assert::parent(1, 'a'), static fn(): array => []), false];

        yield 'a question with what is around' => [static fn(): Rule => Assert::known(Assert::ref('a'), static fn(): array => [], with: ['b' => Assert::parent(1, 'b')]), false];

        yield 'what a method makes' => [static fn(): Rule => new Makes(Assert::ref('a'), static fn(): ?array => null), true];

        yield 'what a method makes of what is around' => [static fn(): Rule => new Makes(Assert::parent(1), static fn(): ?array => null), false];

        yield 'a class' => [static fn(): Rule => Assert::attributes(One::class), true];

        yield 'a class with no rules' => [static fn(): Rule => Assert::attributes(Nothing::class), true];

        // it looks at the class that holds it, but nobody told how far
        yield 'a class of what is around' => [static fn(): Rule => new Nested(Assert::parent(1), One::class), false];

        yield 'a class with one that looks around' => [static fn(): Rule => Assert::attributes(Whole::class), false];

        yield 'a class that looks around as an object' => [static fn(): Rule => Assert::attributes(Aside::class), false];

        yield 'a class that looks around as an array' => [static fn(): Rule => Assert::attributes(Taking::class), false];

        yield 'a class with a mistake' => [static fn(): Rule => Assert::attributes(Wrong::class), false];

        yield 'a rule of the programmer' => [static fn(): Rule => new readonly class extends Rule {
            #[Override]
            public function check(Context $context, bool $negated = false): array
            {
                return [];
            }
        }, false];

        yield 'an expression of the programmer' => [static fn(): Rule => Assert::isInt(new readonly class implements Expression {
            #[Override]
            public function evaluate(Context $context): Operand
            {
                return new Operand($context->parent?->value, 'above');
            }
        }), false];
    }
}

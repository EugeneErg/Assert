<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests\Fixtures\Services;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Tests\Fixtures\CountedRule;
use InvalidArgumentException;
use Override;

/**
 * Rules an attribute of a programmer may give, by name.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class By extends Constraint
{
    public function __construct(private string $name) {}

    #[Override]
    public function rule(Expression $subject): Rule
    {
        $ref = $subject instanceof Ref ? $subject : throw new InvalidArgumentException('A property.');
        $isText = Assert::isString($ref);
        $callback = Assert::callback($ref, static fn(): bool => false, 'be right');

        return match ($this->name) {
            'callback' => $callback,
            'own rule' => new CountedRule(static fn(): bool => false),
            'own predicate' => new Predicate('own', ['value' => $ref], static fn(): bool => false, 'be own'),
            'own type' => new Predicate('type', ['value' => $ref], static fn(Operands $operands): bool => \is_string($operands->value('value')), 'be mine', options: ['type' => 'string']),
            'own expression' => Assert::equal(new Hash($ref), 'x'),
            'known' => Assert::known($ref, static fn(): array => throw new InvalidArgumentException('Asked.')),
            'known with' => Assert::known('a', static fn(): array => throw new InvalidArgumentException('Asked.'), with: ['of' => $ref]),
            'not known' => Assert::not(Assert::known($ref, static fn(): array => throw new InvalidArgumentException('Asked.'))),
            'isA' => Assert::isA($ref, Books::class),
            'not a clock' => Assert::not(Assert::instanceOf($ref, Clock::class)),
            'inside' => Assert::greaterThan(Assert::ref('value', 'limit'), 5),
            'inside exists' => Assert::exists(Assert::ref('value', 'limit')),
            'inside optional' => Assert::key('value', 'limit')->optional()->greaterThan(5),
            'inside class' => Assert::each(Assert::ref('list'), new Nested(new Ref(2, 'value', 'config'), Config::class)),
            'above' => Assert::each(Assert::ref('list'), Assert::equal(Assert::value(), Assert::parent(2, 'value'))),
            'length' => Assert::that($ref)->length()->lessThan(5),
            'null' => Assert::equal($ref, null),
            'an object' => Assert::equal($ref, new Clock()),
            'length of another' => Assert::that(Assert::ref('name'))->length()->lessThan(5),
            'bytes of another' => Assert::that(Assert::ref('name'))->byteLength()->lessThan(5),
            'count of another' => Assert::that(Assert::ref('list'))->count()->lessThan(1),
            'bytes' => Assert::that($ref)->byteLength()->lessThan(5),
            'count' => Assert::that($ref)->count()->lessThan(5),
            'size' => Assert::that($ref)->fileSize()->lessThan(5),
            'width' => Assert::that($ref)->imageWidth()->lessThan(5),
            'mixed' => Assert::type($ref, 'mixed'),
            'not in order, holds' => Assert::not(Assert::that($ref)->isObject()->isString()),
            'a literal' => Assert::that(1)->nullable()->isInt(),
            'another key' => Assert::key('nothing')->isInt(),
            'each' => Assert::each($ref, Assert::isInt(Assert::value())),
            'some' => Assert::some($ref, Assert::isInt(Assert::value())),
            'eachKey' => Assert::eachKey($ref, Assert::isInt(Assert::value())),
            'keys' => Assert::keys($ref, ['a']),
            'or that holds' => Assert::any($callback, Assert::isObject($ref)),
            'or that may hold' => Assert::any($isText, $callback),
            'or that fails' => Assert::any($isText, Assert::all($callback, Assert::isInt($ref))),
            'both' => Assert::all($callback, Assert::keys($ref, ['a']), $callback),
            'one of both wrong' => Assert::all($callback, $isText),
            'neither' => Assert::not(Assert::any($callback, $isText)),
            'not all' => Assert::not(Assert::all($callback, Assert::isObject($ref))),
            'not in order' => Assert::not(Assert::that($ref)->isObject()->rule($callback)),
            'in order' => Assert::that($ref)->rule($callback)->rule(Assert::keys($ref, ['a']))->isObject(),
            'in order, wrong at the end' => Assert::that($ref)->rule($callback)->isString(),
            'a condition' => Assert::when($callback, $isText, $isText),
            'a condition known' => Assert::when($isText, $isText, $callback),
            'a condition that fails' => Assert::when($isText, $isText),
            'not a condition' => Assert::not(Assert::when($isText, $isText)),
            'a condition wrong in part' => Assert::when(Assert::all($callback, $isText), $callback, $isText),
            'compiled' => Assert::compile($isText),
            'in' => Assert::in($ref, [1, 'a']),
            'in objects' => Assert::in($ref, [new Clock()]),
            'loosely' => Assert::equal($ref, 1, strict: false),
            'to another' => Assert::equal($ref, Assert::ref('list')),
            default => throw new InvalidArgumentException($this->name),
        };
    }
}

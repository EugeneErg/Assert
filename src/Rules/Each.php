<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Generator;
use Override;

/**
 * The rule must hold for every element of an iterable ($some = false)
 * or for at least one of them ($some = true).
 *
 * Inside the rule, {@see Assert::value()} is the element
 * and {@see Assert::parent()} is the iterable itself.
 */
final readonly class Each extends Rule
{
    public function __construct(public Ref $subject, public Rule $rule, public bool $some = false) {}

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $node = $context->resolve($this->subject);
        $expectation = Guards::type('iterable')($node->value);

        if ($expectation !== null) {
            return [new Violation(
                Violation::INVALID,
                $node->path,
                $node->label() . ' must ' . $expectation,
                ['value' => $node->value, 'rule' => $this->some ? Violation::SOME : 'each'],
            )];
        }

        $checks = $this->checks($node, $negated);

        if ($this->some === $negated) {
            return Logic::all($checks);
        }

        $alternatives = Logic::any($checks);

        return match ($alternatives) {
            null => [],
            [] => [new Violation(
                Violation::SOME,
                $node->path,
                $node->label() . ' must contain at least one element',
                ['value' => $node->value],
                $negated,
            )],
            default => [Violation::anyOf($alternatives)],
        };
    }

    /**
     * @return Generator<Closure(): list<Violation>>
     */
    private function checks(Context $node, bool $negated): Generator
    {
        /** @var iterable<mixed, mixed> $elements */
        $elements = $node->value;
        $index = 0;

        foreach ($elements as $key => $element) {
            $child = $node->element(\is_int($key) || \is_string($key) ? $key : $index, $element);
            ++$index;

            yield fn(): array => $this->rule->check($child, $negated);
        }
    }
}

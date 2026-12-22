<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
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
        if (!is_iterable($node->value)) {
            return [Violation::of(
                Violation::INVALID,
                $node->path,
                Guards::mismatch('iterable', $node->value)->about($node->label()),
                ['value' => $node->value, 'rule' => $this->some ? Violation::SOME : 'each'],
            )];
        }

        if ($this->some === $negated) {
            return $this->every($node, $negated);
        }

        $alternatives = Logic::any($this->checks($node), $negated);

        return match ($alternatives) {
            null => [],
            [] => [Violation::of(
                Violation::SOME,
                $node->path,
                (new Message('contain at least one element'))->about($node->label()),
                ['value' => $node->value],
                $negated,
            )],
            default => [Violation::anyOf($alternatives)],
        };
    }

    /**
     * The violations of the rule for every element: the loop of {@see Logic::all()} without a generator.
     *
     * @return list<Violation>
     */
    private function every(Context $node, bool $negated): array
    {
        /** @var iterable<mixed, mixed> $elements */
        $elements = $node->value;
        $violations = [];
        $index = 0;

        foreach ($elements as $key => $element) {
            // the rest of a long list, by compiled code
            $code = $negated ? null : Hot::code($this->rule);
            // inline, not self::key(): this loop runs for every element of every list
            $child = $node->element(\is_int($key) || \is_string($key) ? $key : $index, $element);
            ++$index;

            if ($code !== null && $code($element, $child)) {
                continue;
            }

            foreach ($this->rule->check($child, $negated) as $violation) {
                $violations[] = $violation;
            }
        }

        return $violations;
    }

    /**
     * @return Generator<array{Rule, Context}>
     */
    private function checks(Context $node): Generator
    {
        /** @var iterable<mixed, mixed> $elements */
        $elements = $node->value;
        $index = 0;

        foreach ($elements as $key => $element) {
            $child = $node->element(self::key($key, $index), $element);
            ++$index;

            yield [$this->rule, $child];
        }
    }

    /**
     * The key of an element in paths: its own, or its position when a generator yields another kind of key.
     */
    private static function key(mixed $key, int $index): int|string
    {
        return \is_int($key) || \is_string($key) ? $key : $index;
    }
}

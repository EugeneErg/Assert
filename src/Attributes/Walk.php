<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Violation;
use WeakMap;

/**
 * The objects met in one check of data, so that each is checked once by the rules of a class, however many ways lead
 * to it, and one that holds itself is not checked for ever.
 *
 * An object that passed passes. One that failed is told again where it is met again, by its own fields; an object
 * inside it that failed too is only named there: the ways to it may be more than anyone would read.
 *
 * @internal
 */
final class Walk
{
    private static ?self $current = null;

    /** @var array<string, WeakMap<object, array{failed: bool, told: ?string}|false>> by the rules and the object: false inside of it, then whether it failed and where its violations were told */
    private array $met = [];

    /** whether an object that failed is told again now */
    private bool $again = false;

    /** whether the violations found now are told to no one */
    private bool $quiet = false;

    private function __construct() {}

    /**
     * Runs a check of data from its root: what was met in another is not known in it.
     *
     * @template T
     *
     * @param Closure(): T $check
     *
     * @return T
     */
    public static function apart(Closure $check): mixed
    {
        $outer = self::$current;
        self::$current = new self();

        try {
            return $check();
        } finally {
            self::$current = $outer;
        }
    }

    /**
     * Runs a check whose violations are told to no one: only whether there are any counts, and another check, in the
     * same walk, tells them.
     *
     * @template T
     *
     * @param Closure(): T $check
     *
     * @return T
     */
    public static function quietly(Closure $check): mixed
    {
        $walk = self::$current;

        if ($walk === null) {
            return self::apart($check);
        }

        $quiet = $walk->quiet;
        $walk->quiet = true;

        try {
            return $check();
        } finally {
            $walk->quiet = $quiet;
        }
    }

    /**
     * The violations of the object of the node by the rules of the class.
     *
     * @param Closure(): list<Violation>     $check  the rules themselves
     * @param Closure(list<Violation>): bool $isOpen whether the violations wait for an answer: then nothing is known of the object yet
     *
     * @return list<Violation>
     */
    public static function through(string $class, object $object, Context $node, bool $negated, Closure $check, Closure $isOpen): array
    {
        return self::$current === null
            ? self::apart(static fn(): array => self::through($class, $object, $node, $negated, $check, $isOpen))
            : self::$current->meet(\sprintf('%s %s', $class, var_export($negated, true)), $object, $node, $negated, $check, $isOpen);
    }

    /**
     * @param Closure(): list<Violation>     $check
     * @param Closure(list<Violation>): bool $isOpen
     *
     * @return list<Violation>
     */
    private function meet(string $rules, object $object, Context $node, bool $negated, Closure $check, Closure $isOpen): array
    {
        /** @var WeakMap<object, array{failed: bool, told: ?string}|false> $all */
        $all = $this->met[$rules] ??= new WeakMap();
        $met = $all[$object] ?? null;

        if ($met === false) {
            // what is wrong with it is told where it was met; "must not" has to be decided here
            return $negated ? [self::violation($node, new Message('hold itself'), true)] : [];
        }

        if ($met !== null && !$met['failed']) {
            return [];
        }

        if ($met !== null && $this->quiet) {
            return [self::violation($node, new Message('be valid'), $negated)];
        }

        $told = $met['told'] ?? null;

        if ($told !== null && $this->again) {
            return [self::violation($node, new Message('be valid: it is the same object as {same}', ['same' => $told]), $negated)];
        }

        $again = $this->again;
        $this->again = $told !== null;
        $all[$object] = false;

        try {
            $violations = $check();
        } finally {
            $this->again = $again;
            unset($all[$object]);
        }

        if (!$isOpen($violations)) {
            $all[$object] = [
                'failed' => $violations !== [],
                'told' => $this->quiet ? null : $told ?? $node->label(),
            ];
        }

        return $violations;
    }

    private static function violation(Context $node, Message $expectation, bool $negated): Violation
    {
        return Violation::of('attributes', $node->path, $expectation->about($node->label(), $negated), ['value' => $node->value], $negated);
    }
}

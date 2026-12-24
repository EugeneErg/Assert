<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Promises\Hidden;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\AnyOf;
use EugeneErg\Assert\Rules\Each;
use EugeneErg\Assert\Rules\EachKey;
use EugeneErg\Assert\Rules\Keys;
use EugeneErg\Assert\Rules\Known;
use EugeneErg\Assert\Rules\Makes;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Rules\When;
use LogicException;

/**
 * Whether the rules of a class look only inside its value, however deep the classes in it go: then what they say of a
 * value does not depend on what is around it. A rule of the programmer may look anywhere.
 *
 * @internal
 */
final class Inward
{
    /** @var array<class-string, bool> */
    private static array $classes = [];

    /** @var array<class-string, class-string> the classes met */
    private array $met = [];

    /** @var list<class-string> */
    private array $left = [];

    private function __construct() {}

    /**
     * @param class-string $class
     */
    public static function is(string $class): bool
    {
        return self::$classes[$class] ??= self::holds(new Nested(Assert::value(), $class));
    }

    /**
     * Whether the rule looks only inside the value it is checked on.
     */
    public static function holds(Rule $rule): bool
    {
        $look = new self();
        $rules = [$rule];

        try {
            do {
                if (!$look->areInside($rules, 0)) {
                    return false;
                }

                $class = array_pop($look->left);
                $rules = $class === null ? null : array_filter([ClassRules::ofArray($class)]);
            } while ($rules !== null);
        } catch (LogicException) {
            // a mistake in a class is told when the data come to it
            return false;
        }

        return true;
    }

    /**
     * @param class-string $class
     */
    private function meet(string $class): bool
    {
        if (!isset($this->met[$class])) {
            $this->met[$class] = $class;
            $this->left[] = $class;
        }

        return true;
    }

    /**
     * @param int $depth how many nodes there are between the rule and the value of the class
     */
    private function isInside(Rule $rule, int $depth): bool
    {
        return match (true) {
            $rule instanceof AllOf, $rule instanceof AnyOf, $rule instanceof Sequence, $rule instanceof Chain => $this->areInside($rule->rules, $depth),
            $rule instanceof Not, $rule instanceof Compiled => $this->isInside($rule->rule, $depth),
            $rule instanceof When => $this->areInside(array_filter([$rule->condition, $rule->then, $rule->else]), $depth),
            // the element stands under the nodes of the path to its list
            $rule instanceof Each, $rule instanceof EachKey => self::isRead([$rule->subject], $depth) && $this->isInside($rule->rule, $depth - $rule->subject->level + \count($rule->subject->path) + 1),
            $rule instanceof Nested => self::isRead([$rule->subject], $depth) && $this->meet($rule->class),
            $rule instanceof Predicate => self::isRead($rule->operands, $depth),
            $rule instanceof Known => self::isRead([$rule->subject, ...$rule->with], $depth),
            $rule instanceof Keys, $rule instanceof Makes => self::isRead([$rule->subject], $depth),
            default => false,
        };
    }

    /**
     * @param array<Rule> $rules
     */
    private function areInside(array $rules, int $depth): bool
    {
        foreach ($rules as $rule) {
            if (!$this->isInside($rule, $depth)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<Expression> $expressions
     */
    private static function isRead(array $expressions, int $depth): bool
    {
        foreach ($expressions as $expression) {
            $ref = Hidden::ref($expression);

            // an expression of the programmer may read anything
            if (!$expression instanceof Literal && ($ref === null || $ref->level > $depth)) {
                return false;
            }
        }

        return true;
    }
}

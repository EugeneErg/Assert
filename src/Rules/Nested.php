<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\Cycle;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * The rules of the attributes of a class, about an array of its properties or an object of it.
 * A key the array lacks takes the default of its property.
 * The rules are read when first checked, so a class may hold itself: a tree of categories.
 */
final readonly class Nested extends Rule
{
    /**
     * @param class-string $class
     */
    public function __construct(public Ref $subject, public string $class) {}

    /**
     * The rules of the class about an array, read once; null when there are none. For the bridges.
     */
    public function rule(): ?Rule
    {
        return ClassRules::ofArray($this->class);
    }

    /**
     * The defaults of the properties of the class, by their keys in the data.
     *
     * @return array<array-key, mixed>
     */
    public function defaults(): array
    {
        return ClassRules::defaults($this->class);
    }

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        $node = $context->resolve($this->subject);
        $value = $node->value;

        if (!\is_array($value) && !$value instanceof $this->class) {
            return [Violation::of(
                Violation::INVALID,
                $node->path,
                Guards::mismatch('array|' . $this->class, $value)->about($node->label()),
                ['value' => $value, 'rule' => 'attributes'],
            )];
        }

        if (!\is_array($value)) {
            return Cycle::through(
                $this->class,
                $value,
                fn(): array => $this->violationsAt($node, ClassRules::of($this->class), $negated),
                // it holds itself: what is wrong with it is told where it was met first
                fn(): array => $this->again($node, $negated),
            );
        }

        // a missing key of an array has the default of its property, as the object would
        return $this->violationsAt($node->with($value + $this->defaults()), $this->rule(), $negated);
    }

    /**
     * An object met inside itself holds as far as it is checked there; "must not" has to be decided there too.
     *
     * @internal
     *
     * @return list<Violation>
     */
    public function again(Context $node, bool $negated): array
    {
        return $negated ? [Violation::of('attributes', $node->path, (new Message('hold itself'))->about($node->label(), true), ['value' => $node->value], true)] : [];
    }

    /**
     * A class checked again and again, as for each row of a list, is checked by compiled code; what does not pass it,
     * and what is negated, by the rule.
     *
     * @return list<Violation>
     */
    private function violationsAt(Context $node, ?Rule $rule, bool $negated): array
    {
        if ($rule === null) {
            return [];
        }

        Run::enter($this, $rule);

        $code = $negated ? null : Hot::code($rule);

        return $code !== null && $code($node->value, $node) ? [] : $rule->check($node, $negated);
    }
}

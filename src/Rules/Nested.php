<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use Closure;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Lookup\Run;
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
            return Walk::through(
                $this->class,
                $value,
                $node,
                $negated,
                fn(): array => $this->violationsAt($node, ClassRules::of($this->class), $negated),
                Run::isWaiting(...),
            );
        }

        // a missing key of an array has the default of its property, as the object would
        $check = fn(): array => $this->violationsAt($node->with($value + $this->defaults()), $this->rule(), $negated);

        return $this->once($node, $negated, Hot::isAsking(), $check);
    }

    /**
     * What the class says of the array in the node: once for a place of the data, however many classes with a union in
     * them ask about it.
     *
     * @internal
     *
     * @param bool|string                $how   the ways to check that give violations of their own are told apart by it
     * @param Closure(): list<Violation> $check
     *
     * @return list<Violation>
     */
    public function once(Context $node, bool $negated, bool|string $how, Closure $check): array
    {
        return $node->findings->of(serialize([$this->class, $how, $negated]), $node, $check, fn(): bool => Inward::is($this->class));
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

        return $negated ? $rule->check($node, true) : Hot::check($rule, $node);
    }
}

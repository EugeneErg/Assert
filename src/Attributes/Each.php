<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

use Attribute;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Expressions\Expression;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rule;
use LogicException;
use Override;

/**
 * Rules about each element of an array: a class whose attributes check it, #[Each(Line::class)], an enum or a date,
 * or attributes, #[Each(new Email(), new Length(max: 255))], checked in order.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Each extends Constraint
{
    /** @var non-empty-list<class-string|Constraint> */
    public array $rules;

    /**
     * @param class-string|Constraint $rule
     * @param class-string|Constraint ...$rules
     */
    public function __construct(string|Constraint $rule, string|Constraint ...$rules)
    {
        $this->rules = [$rule, ...array_values($rules)];
    }

    /**
     * @throws LogicException about a length or a count
     */
    #[Override]
    public function rule(Expression $subject): Rule
    {
        if (!$subject instanceof Ref) {
            throw new LogicException('Each checks the elements of a value, not of its length or count.');
        }

        $element = Chain::of(Assert::value());

        foreach ($this->rules as $rule) {
            $element = $element->rule(\is_string($rule) ? TypeRules::ofElement($rule) : $rule->rule(Assert::value()));
        }

        return Assert::each($subject, $element);
    }
}

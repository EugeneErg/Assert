<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use Closure;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * Every rule must hold, checked in order: the first rule that fails is the only one reported,
 * so "is a string, then matches a pattern" says nothing about the pattern when the value is not a string.
 * Negated: at least one rule must not hold.
 */
final readonly class Sequence extends Rule
{
    /** @var non-empty-list<Rule> */
    public array $rules;

    public function __construct(Rule $rule, Rule ...$rules)
    {
        $this->rules = [$rule, ...array_values($rules)];
    }

    #[Override]
    public function check(Context $context, bool $negated = false): array
    {
        if (!$negated) {
            foreach ($this->rules as $rule) {
                $violations = $rule->check($context);

                if ($violations !== []) {
                    return $violations;
                }
            }

            return [];
        }

        $alternatives = Logic::any(array_map(
            static fn(Rule $rule): Closure => static fn(): array => $rule->check($context, true),
            $this->rules,
        ));

        return $alternatives === null ? [] : [Violation::anyOf($alternatives)];
    }
}

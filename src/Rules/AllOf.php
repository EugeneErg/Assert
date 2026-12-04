<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * Every rule must hold. Negated: at least one must not hold.
 */
final readonly class AllOf extends Rule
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
            $violations = [];

            foreach ($this->rules as $rule) {
                foreach ($rule->check($context) as $violation) {
                    $violations[] = $violation;
                }
            }

            return $violations;
        }

        $alternatives = Logic::any(Logic::in($this->rules, $context), $negated);

        return $alternatives === null ? [] : [Violation::anyOf($alternatives)];
    }
}

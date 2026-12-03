<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Rules;

use EugeneErg\Assert\Context;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;
use Override;

/**
 * At least one rule must hold. Negated: none may hold.
 */
final readonly class AnyOf extends Rule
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
        $checks = Logic::in($this->rules, $context);

        if ($negated) {
            return Logic::all($checks, $negated);
        }

        $alternatives = Logic::any($checks, $negated);

        return $alternatives === null ? [] : [Violation::anyOf($alternatives)];
    }
}
